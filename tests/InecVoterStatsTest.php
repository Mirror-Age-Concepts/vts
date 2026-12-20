<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Database;
use Vts\Controllers\InecStatsController;
use Vts\Services\InecVoterStatsService;

/**
 * INEC registered-voter statistics module regression tests.
 *
 * Fixtures are created only inside vts_test (see tests/bootstrap.php guards).
 * No official figures are inserted: all values below are synthetic test data
 * used solely to verify parsing, matching, history and aggregation logic.
 */
final class InecVoterStatsTest extends TestCase
{
    private static array $fx = [];
    private const YEARS = [2027, 2028, 2029];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        $suffix = substr(bin2hex(random_bytes(4)), 0, 8);
        $stateId = (int) Database::fetchColumn('SELECT id FROM states ORDER BY id LIMIT 1');

        $lgaId = (int) Database::insert('lgas', [
            'state_id' => $stateId,
            'name' => "INEC Test LGA $suffix",
            'code' => "ITL$suffix",
        ]);
        $wardId = (int) Database::insert('wards', [
            'lga_id' => $lgaId,
            'name' => "INEC Test Ward $suffix",
            'code' => "ITW$suffix",
        ]);
        $puA = (int) Database::insert('polling_units', [
            'ward_id' => $wardId,
            'name' => "INEC Test PU A $suffix",
            'code' => "INEC-A-$suffix",
        ]);
        $puB = (int) Database::insert('polling_units', [
            'ward_id' => $wardId,
            'name' => "INEC Test PU B $suffix",
            'code' => "INEC-B-$suffix",
        ]);
        $campaignId = (int) Database::insert('campaigns', [
            'name' => "INEC Test Campaign $suffix",
            'position' => 'Test position',
            'start_date' => date('Y-m-d'),
        ]);
        $sourceId = (int) Database::insert('inec_data_sources', [
            'source_name' => "INEC Test Source $suffix",
            'source_type' => 'inec_publication',
            'election_year' => 2027,
            'verification_status' => 'verified',
        ]);

        self::$fx = [
            'state_id' => $stateId,
            'lga_id' => $lgaId,
            'ward_id' => $wardId,
            'pu_a' => $puA,
            'pu_b' => $puB,
            'pu_a_code' => "INEC-A-$suffix",
            'pu_b_code' => "INEC-B-$suffix",
            'campaign_id' => $campaignId,
            'source_id' => $sourceId,
        ];
    }

    public static function tearDownAfterClass(): void
    {
        Database::run(
            'DELETE FROM inec_voter_statistics WHERE state_id = :s OR source_id = :src',
            ['s' => self::$fx['state_id'], 'src' => self::$fx['source_id']]
        );
        Database::delete('supporters', 'polling_unit_id IN (:a, :b)', ['a' => self::$fx['pu_a'], 'b' => self::$fx['pu_b']]);
        Database::delete('inec_geo_mappings', 'polling_unit_id IN (:a, :b)', ['a' => self::$fx['pu_a'], 'b' => self::$fx['pu_b']]);
        Database::delete('polling_units', 'id IN (:a, :b)', ['a' => self::$fx['pu_a'], 'b' => self::$fx['pu_b']]);
        Database::delete('wards', 'id = :id', ['id' => self::$fx['ward_id']]);
        Database::delete('lgas', 'id = :id', ['id' => self::$fx['lga_id']]);
        Database::delete('campaigns', 'id = :id', ['id' => self::$fx['campaign_id']]);
        Database::delete('inec_data_sources', 'id = :id', ['id' => self::$fx['source_id']]);
        parent::tearDownAfterClass();
    }

    public function testSchemaStoresProvenanceHistoryAndUniqueCurrentKey(): void
    {
        foreach (['inec_data_sources', 'inec_voter_statistics', 'inec_geo_mappings'] as $table) {
            $count = (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t',
                ['t' => $table]
            );
            $this->assertSame(1, $count, "$table must exist");
        }
        foreach (['geo_key', 'current_key', 'verification_status', 'superseded_by_id'] as $column) {
            $count = (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = \'inec_voter_statistics\' AND column_name = :c',
                ['c' => $column]
            );
            $this->assertSame(1, $count, "inec_voter_statistics.$column must exist");
        }
        $unique = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM information_schema.statistics
              WHERE table_schema = DATABASE() AND table_name = \'inec_voter_statistics\'
                AND index_name = \'uq_ivs_current_geo\''
        );
        $this->assertSame(1, $unique, 'unique current-record constraint must exist');
    }

    public function testBlankZeroAndFormattedNumbersStayDistinct(): void
    {
        $this->assertNull(InecVoterStatsService::parseRegisteredVoters('')['value']);
        $this->assertNull(InecVoterStatsService::parseRegisteredVoters(null)['value']);
        $this->assertSame(0, InecVoterStatsService::parseRegisteredVoters('0')['value']);
        $this->assertSame(1234, InecVoterStatsService::parseRegisteredVoters('1,234')['value']);
        $this->assertFalse(InecVoterStatsService::parseRegisteredVoters('-1')['ok']);
        $this->assertFalse(InecVoterStatsService::parseRegisteredVoters('12.5')['ok']);
    }

    public function testOfficialPollingUnitCodeMatchesAndHierarchyMismatchIsRejected(): void
    {
        $geo = InecVoterStatsService::resolveGeo(['polling_unit_code' => self::$fx['pu_a_code']], 'polling_unit');
        $this->assertNull($geo['error']);
        $this->assertSame(self::$fx['pu_a'], $geo['polling_unit_id']);
        $this->assertSame('polling_unit_code', $geo['matched_by']);

        $bad = InecVoterStatsService::resolveGeo([
            'polling_unit_code' => self::$fx['pu_a_code'],
            'lga_name' => 'Definitely Not This LGA',
        ], 'polling_unit');
        $this->assertNotNull($bad['error']);
        $this->assertStringContainsString('LGA mismatch', (string) $bad['error']);
    }

    public function testOfficialCodeMappingResolvesRenamedPollingUnit(): void
    {
        InecVoterStatsService::recordMapping([
            'geo_level' => 'polling_unit',
            'source_identifier' => 'INEC-OFFICIAL-X',
            'polling_unit_id' => self::$fx['pu_b'],
            'state_id' => self::$fx['state_id'],
            'lga_id' => self::$fx['lga_id'],
            'ward_id' => self::$fx['ward_id'],
            'election_year' => 2027,
            'mapping_status' => 'renamed',
            'confidence_note' => 'Synthetic test mapping',
            'created_by' => null,
        ]);
        $geo = InecVoterStatsService::resolveGeo(['source_identifier' => 'INEC-OFFICIAL-X'], 'polling_unit');
        $this->assertNull($geo['error']);
        $this->assertSame(self::$fx['pu_b'], $geo['polling_unit_id']);
        $this->assertSame('inec_mapping', $geo['matched_by']);

        // The standard polling_unit_code column must also fall back to mappings
        // when the official code differs from the local PU code.
        $geo2 = InecVoterStatsService::resolveGeo(['polling_unit_code' => 'INEC-OFFICIAL-X'], 'polling_unit');
        $this->assertNull($geo2['error']);
        $this->assertSame(self::$fx['pu_b'], $geo2['polling_unit_id']);
        $this->assertSame('inec_mapping', $geo2['matched_by']);
    }

    public function testHistorySupersedesWithoutSilentOverwriteAndAggregateUsesVerifiedOnly(): void
    {
        $base = [
            'state_id' => self::$fx['state_id'],
            'lga_id' => self::$fx['lga_id'],
            'ward_id' => self::$fx['ward_id'],
            'election_year' => 2027,
            'source_id' => self::$fx['source_id'],
            'is_official' => 1,
            'is_current' => 1,
        ];
        $oldId = InecVoterStatsService::recordStat($base + [
            'geo_level' => 'polling_unit',
            'polling_unit_id' => self::$fx['pu_a'],
            'registered_voters' => 1000,
            'verification_status' => 'verified',
        ]);
        InecVoterStatsService::recordStat($base + [
            'geo_level' => 'polling_unit',
            'polling_unit_id' => self::$fx['pu_b'],
            'registered_voters' => 2000,
            'verification_status' => 'pending',
        ]);
        $newId = InecVoterStatsService::recordStat($base + [
            'geo_level' => 'polling_unit',
            'polling_unit_id' => self::$fx['pu_a'],
            'registered_voters' => 1200,
            'verification_status' => 'verified',
        ]);

        $old = Database::fetch('SELECT * FROM inec_voter_statistics WHERE id = :id', ['id' => $oldId]);
        $this->assertSame(0, (int) $old['is_current']);
        $this->assertNull($old['current_key']);
        $this->assertSame($newId, (int) $old['superseded_by_id']);

        $agg = InecVoterStatsService::aggregateForScope('lga', self::$fx['lga_id'], 2027);
        $this->assertSame('verified', $agg['status']);
        $this->assertSame(1200, (int) $agg['registered_voters']);
        $this->assertSame(1, (int) $agg['verified_records']);
        $this->assertSame(1, (int) $agg['pending_records']);
        $this->assertSame(2, (int) $agg['total_polling_units']);
    }

    public function testOfficialZeroIsNotTreatedAsMissing(): void
    {
        $base = [
            'state_id' => self::$fx['state_id'],
            'lga_id' => self::$fx['lga_id'],
            'ward_id' => self::$fx['ward_id'],
            'election_year' => 2028,
            'source_id' => self::$fx['source_id'],
            'verification_status' => 'verified',
            'is_official' => 1,
            'is_current' => 1,
        ];
        InecVoterStatsService::recordStat($base + [
            'geo_level' => 'polling_unit',
            'polling_unit_id' => self::$fx['pu_a'],
            'registered_voters' => 0,
        ]);
        InecVoterStatsService::recordStat($base + [
            'geo_level' => 'polling_unit',
            'polling_unit_id' => self::$fx['pu_b'],
            'registered_voters' => null,
        ]);

        $agg = InecVoterStatsService::aggregateForScope('ward', self::$fx['ward_id'], 2028);
        $this->assertSame(0, (int) $agg['registered_voters']);
        $this->assertSame(1, (int) $agg['missing_records']);
        $this->assertSame('verified', $agg['status']);
    }

    public function testCoverageUsesVerifiedDenominatorAndRecordCoverageLabel(): void
    {
        Database::insert('supporters', [
            'campaign_id' => self::$fx['campaign_id'],
            'supporter_no' => 'TEST-INEC-' . substr(bin2hex(random_bytes(4)), 0, 8),
            'full_name' => 'INEC Coverage Test',
            'state_id' => self::$fx['state_id'],
            'lga_id' => self::$fx['lga_id'],
            'ward_id' => self::$fx['ward_id'],
            'polling_unit_id' => self::$fx['pu_a'],
            'registration_date' => date('Y-m-d'),
            'consent_given' => 0,
        ]);

        $coverage = InecVoterStatsService::coverageForScope('state', self::$fx['state_id'], 2027);
        $this->assertSame(1, (int) $coverage['vts_record_count']);
        $this->assertSame(0.08, (float) $coverage['coverage_percent']);
        $this->assertSame(InecVoterStatsService::COVERAGE_LABEL, $coverage['label']);
        $coverageText = strtolower($coverage['label'] . ' ' . $coverage['notes']);
        $this->assertStringContainsString('record coverage', $coverageText);
        $this->assertStringContainsString('not turnout', $coverageText);
        $this->assertStringNotContainsString('turnout rate', $coverageText);
    }

    public function testImportPreviewClassifiesMatchedMissingDuplicateInvalidAndUnmatchedRows(): void
    {
        $meta = [
            'source_id' => self::$fx['source_id'],
            'source_name' => 'INEC Test Source',
            'source_url' => null,
            'publication_date' => null,
            'election_year' => 2029,
            'geo_level' => 'polling_unit',
            'verification_status' => 'verified',
        ];
        $rows = [
            ['polling_unit_code' => self::$fx['pu_a_code'], 'registered_voters' => '1,500'],
            ['polling_unit_code' => self::$fx['pu_b_code'], 'registered_voters' => ''],
            ['polling_unit_code' => self::$fx['pu_a_code'], 'registered_voters' => '1,500'],
            ['polling_unit_code' => self::$fx['pu_a_code'], 'registered_voters' => '-4'],
            ['polling_unit_code' => 'NOT-A-REAL-CODE', 'registered_voters' => '10'],
        ];
        $preview = InecStatsController::buildPreview($rows, $meta);
        $s = $preview['summary'];

        $this->assertSame(5, (int) $s['received']);
        $this->assertSame(1, (int) $s['missing']);
        $this->assertSame(1, (int) $s['duplicates']);
        $this->assertSame(1, (int) $s['invalid']);
        $this->assertSame(1, (int) $s['unmatched']);
        $this->assertSame(1500, (int) $preview['rows'][0]['registered_voters']);
        $this->assertNull($preview['rows'][1]['registered_voters']);
    }

    public function testApiRoutesAndReadonlyRoleContractAreRegistered(): void
    {
        $routes = (string) file_get_contents(dirname(__DIR__) . '/app/routes.php');
        foreach ([
            'api/geography/stats/state/{id}',
            'api/geography/coverage/state/{id}',
            'api/geography/inec/imports/{id}',
            'api/mobile/geography/bootstrap',
        ] as $route) {
            $this->assertStringContainsString($route, $routes);
        }

        $controller = (string) file_get_contents(dirname(__DIR__) . '/app/controllers/InecStatsController.php');
        $this->assertStringContainsString("'field_agent'", $controller);
        $this->assertStringContainsString('successCachedJson', $controller);
    }
}

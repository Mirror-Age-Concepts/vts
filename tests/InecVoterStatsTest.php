<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Database;
use Vts\Controllers\InecStatsController;
use Vts\Services\CsvService;
use Vts\Services\InecSourceArchive;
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
    private const YEARS = [2027, 2028, 2029, 2030, 2031, 2032, 2034, 2035];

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

    public function testXlsxExportRoundTripsThroughParserAndJsonRowsParse(): void
    {
        $headers = ['state_name', 'code', 'registered_voters'];
        $rows = [
            ['state_name' => 'Kogi & Nasarawa', 'code' => 'KO', 'registered_voters' => 1234],
            ['state_name' => 'FCT Abuja', 'code' => 'FC', 'registered_voters' => 0],
        ];
        $xlsx = CsvService::toXlsx($rows, $headers);
        [$parsedHeaders, $parsedRows] = CsvService::parseXlsx($xlsx);

        $this->assertSame($headers, $parsedHeaders);
        $this->assertSame('Kogi & Nasarawa', $parsedRows[0]['state_name']);
        $this->assertSame('1234', $parsedRows[0]['registered_voters']);
        $this->assertSame('0', $parsedRows[1]['registered_voters']);

        $json = CsvService::parseJson('{"rows":[{"polling_unit_code":"X","registered_voters":0}]}');
        $this->assertCount(1, $json);
        $this->assertSame(0, $json[0]['registered_voters']);
    }

    public function testSourceArchiveIsChecksumKeyedAndNeverOverwritten(): void
    {
        $content = 'INEC archive test ' . bin2hex(random_bytes(8));
        $first = InecSourceArchive::store($content, 'INEC-Test.csv', ['format' => 'csv']);
        try {
            $this->assertSame(hash('sha256', $content), $first['sha256']);
            $this->assertTrue(is_file($first['stored_path']));
            $this->assertSame($content, file_get_contents($first['stored_path']));

            $second = InecSourceArchive::store($content, 'renamed.csv', ['format' => 'csv', 'note' => 'second']);
            $this->assertSame($first['stored_path'], $second['stored_path']);
            $this->assertFalse($second['new_file']);
            $this->assertSame($content, file_get_contents($second['stored_path']));
        } finally {
            @unlink($first['stored_path']);
            @unlink($first['sidecar_path']);
        }
    }

    public function testSourceVerificationRequiresTraceableUrlOrReference(): void
    {
        $none = InecVoterStatsService::canVerifySource([]);
        $this->assertFalse($none['ok']);
        $this->assertStringContainsString('URL or reference', (string) $none['error']);

        $this->assertTrue(InecVoterStatsService::canVerifySource(['source_ref' => 'INEC/2023/01'])['ok']);
        $this->assertFalse(InecVoterStatsService::canVerifySource(['source_url' => 'ftp://example.org/file'])['ok']);
        $this->assertTrue(InecVoterStatsService::canVerifySource(['source_url' => 'https://www.inecnigeria.org/'])['ok']);
    }

    public function testNationalTotalsFallBackToStateRecordsAndReconcileFct(): void
    {
        $year = 2030;
        $fctId = (int) Database::fetchColumn("SELECT id FROM states WHERE code = 'FC' LIMIT 1");
        $this->assertGreaterThan(0, $fctId);

        $base = [
            'election_year' => $year,
            'source_id' => self::$fx['source_id'],
            'verification_status' => 'verified',
            'is_official' => 1,
            'is_current' => 1,
        ];
        InecVoterStatsService::recordStat($base + ['geo_level' => 'state', 'state_id' => self::$fx['state_id'], 'registered_voters' => 5000]);
        InecVoterStatsService::recordStat($base + ['geo_level' => 'state', 'state_id' => $fctId, 'registered_voters' => 7000]);

        $national = InecVoterStatsService::aggregateForScope('national', 0, $year);
        $this->assertSame(12000, (int) $national['registered_voters']);
        $this->assertSame('state_level_records', $national['basis']);
        $this->assertSame('pending_verification', $national['status']);

        $state = InecVoterStatsService::aggregateForScope('state', self::$fx['state_id'], $year);
        $this->assertSame(5000, (int) $state['registered_voters']);
        $this->assertSame('state_level_record', $state['basis']);

        $rec = InecVoterStatsService::reconciliation($year, 12000);
        $this->assertSame(2, $rec['national_state_records']);
        $this->assertSame(12000, $rec['national_state_record_total']);
        $this->assertTrue($rec['benchmark_matches']);
        $this->assertSame('partial', $rec['status']);
        $this->assertNotNull($rec['fct']);
        $this->assertSame(7000, $rec['fct']['state_level_total']);

        $dashboard = InecVoterStatsService::dashboardSummary($year);
        $this->assertTrue($dashboard['fct']['covered']);
        $this->assertSame(7000, (int) $dashboard['fct']['registered_voters']);
        $this->assertSame(2, $dashboard['states_covered']);
        $this->assertSame(2, $dashboard['verified_records']);
        $this->assertSame(0.0, (float) $dashboard['data_coverage_percent']);

        $mismatch = InecVoterStatsService::reconciliation($year, 11000);
        $this->assertFalse($mismatch['benchmark_matches']);
        $this->assertSame('mismatch', $mismatch['status']);
    }

    public function testReconciliationReportsConflictWithoutChangingSourceFigures(): void
    {
        $year = 2031;
        $base = [
            'election_year' => $year,
            'source_id' => self::$fx['source_id'],
            'verification_status' => 'verified',
            'is_official' => 1,
            'is_current' => 1,
            'state_id' => self::$fx['state_id'],
        ];
        InecVoterStatsService::recordStat($base + ['geo_level' => 'state', 'registered_voters' => 5000]);
        InecVoterStatsService::recordStat($base + [
            'geo_level' => 'polling_unit',
            'lga_id' => self::$fx['lga_id'],
            'ward_id' => self::$fx['ward_id'],
            'polling_unit_id' => self::$fx['pu_a'],
            'registered_voters' => 1000,
        ]);

        $rec = InecVoterStatsService::reconciliation($year);
        $this->assertSame('mismatch', $rec['status']);
        $this->assertCount(1, $rec['conflicts']);
        $this->assertSame(4000, $rec['conflicts'][0]['difference']);

        // Figures are reported, never silently adjusted.
        $this->assertSame(5000, (int) Database::fetchColumn(
            "SELECT registered_voters FROM inec_voter_statistics WHERE election_year=:y AND geo_level='state' AND is_current=1",
            ['y' => $year]
        ));
        $this->assertSame(1000, (int) Database::fetchColumn(
            "SELECT registered_voters FROM inec_voter_statistics WHERE election_year=:y AND geo_level='polling_unit' AND is_current=1",
            ['y' => $year]
        ));

        $preview = InecStatsController::previewReconciliation(
            [['_status' => 'matched', 'state_id' => self::$fx['state_id'], 'registered_voters' => 1200]],
            ['election_year' => $year]
        );
        $this->assertSame('conflict', $preview['status']);
        $this->assertSame(3800, $preview['conflicts'][0]['difference']);
    }

    public function testImportRollbackRestoresSupersededRecordAndPollingUnitMirror(): void
    {
        $year = 2032;
        $userId = (int) Database::fetchColumn('SELECT id FROM users ORDER BY id LIMIT 1');
        $this->assertGreaterThan(0, $userId);

        $base = [
            'geo_level' => 'polling_unit',
            'state_id' => self::$fx['state_id'],
            'lga_id' => self::$fx['lga_id'],
            'ward_id' => self::$fx['ward_id'],
            'polling_unit_id' => self::$fx['pu_a'],
            'election_year' => $year,
            'source_id' => self::$fx['source_id'],
            'verification_status' => 'verified',
            'is_official' => 1,
            'is_current' => 1,
        ];
        $oldId = InecVoterStatsService::recordStat($base + ['registered_voters' => 4000]);

        $importId = (int) Database::insert('imports', [
            'campaign_id' => self::$fx['campaign_id'],
            'type' => 'inec_voter_stats',
            'source_file' => 'rollback-test.csv',
            'total_records' => 1,
            'imported_by' => $userId,
            'status' => 'completed',
        ]);
        $newId = InecVoterStatsService::recordStat($base + [
            'registered_voters' => 4500,
            'import_id' => $importId,
        ]);
        $this->assertSame(4500, (int) Database::fetchColumn(
            'SELECT registered_voters FROM polling_units WHERE id=:id',
            ['id' => self::$fx['pu_a']]
        ));

        try {
            $result = InecVoterStatsService::rollbackImport($importId, $userId);
            $this->assertSame(1, $result['removed']);

            $old = Database::fetch('SELECT * FROM inec_voter_statistics WHERE id=:id', ['id' => $oldId]);
            $this->assertSame(1, (int) $old['is_current']);
            $this->assertNotNull($old['current_key']);
            $this->assertNull($old['superseded_by_id']);
            $this->assertSame(0, (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM inec_voter_statistics WHERE id=:id',
                ['id' => $newId]
            ));
            $this->assertSame(4000, (int) Database::fetchColumn(
                'SELECT registered_voters FROM polling_units WHERE id=:id',
                ['id' => self::$fx['pu_a']]
            ));
            $this->assertSame('rolled_back', (string) Database::fetchColumn(
                'SELECT status FROM imports WHERE id=:id',
                ['id' => $importId]
            ));
        } finally {
            Database::delete('inec_voter_statistics', 'id = :id', ['id' => $oldId]);
            Database::delete('imports', 'id = :id', ['id' => $importId]);
            Database::run("DELETE FROM audit_logs WHERE action = 'inec_import_rollback' AND entity_id = :id", ['id' => $importId]);
        }
    }

    public function testPendingSupersedeClearsCompatibilityMirror(): void
    {
        $year = 2033;
        $row = [
            'geo_level' => 'polling_unit',
            'state_id' => self::$fx['state_id'],
            'lga_id' => self::$fx['lga_id'],
            'ward_id' => self::$fx['ward_id'],
            'polling_unit_id' => self::$fx['pu_b'],
            'election_year' => $year,
            'source_id' => self::$fx['source_id'],
            'is_official' => 1,
            'is_current' => 1,
        ];
        InecVoterStatsService::recordStat($row + ['registered_voters' => 900, 'verification_status' => 'verified']);
        $this->assertSame(900, (int) Database::fetchColumn(
            'SELECT registered_voters FROM polling_units WHERE id=:id',
            ['id' => self::$fx['pu_b']]
        ));

        InecVoterStatsService::recordStat($row + ['registered_voters' => 950, 'verification_status' => 'pending']);
        $this->assertNull(Database::fetchColumn(
            'SELECT registered_voters FROM polling_units WHERE id=:id',
            ['id' => self::$fx['pu_b']]
        ));
    }

    public function testNationalRecordIsOfficialAggregateAndValidatesGenderBreakdown(): void
    {
        $year = 2034;
        InecVoterStatsService::recordStat([
            'geo_level' => 'national',
            'election_year' => $year,
            'registered_voters' => 1000,
            'registered_voters_male' => 510,
            'registered_voters_female' => 490,
            'average_registered_voters_per_polling_unit' => 100,
            'published_polling_units' => 10,
            'source_id' => self::$fx['source_id'],
            'verification_status' => 'verified',
            'is_official' => 1,
            'is_current' => 1,
        ]);

        $geo = InecVoterStatsService::resolveGeo([], 'national');
        $this->assertNull($geo['error']);
        $this->assertSame('national', $geo['matched_by']);

        $agg = InecVoterStatsService::aggregateForScope('national', 0, $year);
        $this->assertSame(1000, (int) $agg['registered_voters']);
        $this->assertSame('national_level_record', $agg['basis']);
        $this->assertSame(10, $agg['level_record']['published_polling_units']);
        $this->assertSame(510, $agg['level_record']['registered_voters_male']);

        $rec = InecVoterStatsService::reconciliation($year, 1000);
        $this->assertSame(1000, $rec['national_record']['registered_voters']);
        $this->assertSame(1000, $rec['national_gender_total']);
        $this->assertTrue($rec['national_gender_matches']);
        $this->assertSame(10, $rec['published_polling_units']);
        $this->assertSame(
            10 - (int) Database::fetchColumn('SELECT COUNT(*) FROM polling_units'),
            $rec['polling_unit_coverage_difference']
        );
        $this->assertTrue($rec['benchmark_matches']);
        $this->assertSame('partial', $rec['status']);

        $dashboard = InecVoterStatsService::dashboardSummary($year);
        $this->assertSame(1000, (int) $dashboard['national_registered_voters']);
        $this->assertSame(10, $dashboard['published_polling_units']);
        $this->assertTrue($dashboard['national_gender_matches']);
    }

    public function testNationalGenderMismatchIsReportedNotCorrected(): void
    {
        $year = 2035;
        InecVoterStatsService::recordStat([
            'geo_level' => 'national',
            'election_year' => $year,
            'registered_voters' => 1000,
            'registered_voters_male' => 600,
            'registered_voters_female' => 500,
            'source_id' => self::$fx['source_id'],
            'verification_status' => 'verified',
            'is_official' => 1,
            'is_current' => 1,
        ]);

        $rec = InecVoterStatsService::reconciliation($year);
        $this->assertSame(1100, $rec['national_gender_total']);
        $this->assertSame(-100, $rec['national_gender_difference']);
        $this->assertFalse($rec['national_gender_matches']);
        $this->assertSame('mismatch', $rec['status']);
        $this->assertSame(1000, (int) Database::fetchColumn(
            "SELECT registered_voters FROM inec_voter_statistics WHERE election_year=:y AND geo_level='national' AND is_current=1",
            ['y' => $year]
        ));
    }

    public function testNationalAndAllStateRecordsReconcileWithGenderAndFct(): void
    {
        $year = 2036;
        $states = Database::fetchAll('SELECT id, name, code FROM states ORDER BY id') ?: [];
        $this->assertSame(37, count($states));
        $base = [
            'election_year' => $year,
            'source_id' => self::$fx['source_id'],
            'verification_status' => 'verified',
            'is_official' => 1,
            'is_current' => 1,
        ];
        try {
            InecVoterStatsService::recordStat($base + [
                'geo_level' => 'national',
                'registered_voters' => 37000,
                'registered_voters_male' => 18500,
                'registered_voters_female' => 18500,
            ]);
            foreach ($states as $state) {
                InecVoterStatsService::recordStat($base + [
                    'geo_level' => 'state',
                    'state_id' => (int)$state['id'],
                    'registered_voters' => 1000,
                    'registered_voters_male' => 500,
                    'registered_voters_female' => 500,
                ]);
            }

            $rec = InecVoterStatsService::reconciliation($year, 37000);
            $this->assertSame('reconciled', $rec['status']);
            $this->assertSame(37000, $rec['national_total']);
            $this->assertSame(37000, $rec['sum_of_states_and_fct']);
            $this->assertSame(0, $rec['difference_from_national']);
            $this->assertSame([], $rec['missing_states']);
            $this->assertSame([], $rec['duplicated_states']);
            $this->assertTrue($rec['national_state_total_matches']);
            $this->assertTrue($rec['national_gender_matches']);
            $this->assertSame(18500, $rec['state_gender_male_total']);
            $this->assertSame(18500, $rec['state_gender_female_total']);
            $this->assertTrue($rec['state_gender_totals_match_national']);
            $this->assertSame([], $rec['gender_reconciliation']['state_mismatches']);
            $this->assertNotNull($rec['fct']);
            $this->assertSame(1000, $rec['fct']['state_level_total']);
            $this->assertTrue($rec['benchmark_matches']);

            $dashboard = InecVoterStatsService::dashboardSummary($year);
            $this->assertSame('reconciled', $dashboard['reconciliation_status']);
            $this->assertSame(37, $dashboard['states_covered']);
            $this->assertSame(0, $dashboard['lgas_covered']);
            $this->assertTrue($dashboard['fct']['covered']);

            $national = InecVoterStatsService::aggregateForScope('national', 0, $year);
            $this->assertSame(37, $national['states_with_records']);
            $this->assertSame(37, $national['states_expected']);

            $this->assertSame('mismatch', InecVoterStatsService::reconciliation($year, 36000)['status']);
        } finally {
            Database::run('DELETE FROM inec_voter_statistics WHERE election_year = :y', ['y' => $year]);
        }
    }

    public function testPreviewPreservesRowNotesAndFlagsNationalStateDiscrepancy(): void
    {
        $meta = [
            'source_id' => self::$fx['source_id'],
            'source_name' => 'INEC Test Source',
            'source_url' => null,
            'publication_date' => null,
            'election_year' => 2037,
            'geo_level' => 'national',
            'verification_status' => 'pending',
        ];
        $preview = InecStatsController::buildPreview([
            ['geo_level' => 'national', 'registered_voters' => 3000, 'registered_voters_male' => 1500, 'registered_voters_female' => 1500, 'notes' => 'Table 8.8 pp. 112-113'],
            ['geo_level' => 'state', 'state' => 'Abia', 'registered_voters' => 2900, 'registered_voters_male' => 1450, 'registered_voters_female' => 1450],
        ], $meta);
        $this->assertSame('Table 8.8 pp. 112-113', $preview['rows'][0]['_notes']);
        $rec = InecStatsController::previewReconciliation($preview['rows'], $meta);
        $this->assertSame('conflict', $rec['status']);
        $this->assertSame(100, $rec['state_sum_difference_from_national']);
        $this->assertTrue($rec['national_preview_gender_matches']);
    }

    public function testApiRoutesAndReadonlyRoleContractAreRegistered(): void
    {
        $routes = (string) file_get_contents(dirname(__DIR__) . '/app/routes.php');
        foreach ([
            'api/geography/stats/national',
            'api/geography/stats/state/{id}',
            'api/geography/coverage/state/{id}',
            'api/geography/inec/reconciliation',
            'api/geography/inec/export',
            'api/geography/inec/imports/{id}',
            'geography/inec/import/{id}/rollback',
            'api/mobile/geography/bootstrap',
        ] as $route) {
            $this->assertStringContainsString($route, $routes);
        }

        $controller = (string) file_get_contents(dirname(__DIR__) . '/app/controllers/InecStatsController.php');
        $this->assertStringContainsString("'field_agent'", $controller);
        $this->assertStringContainsString('successCachedJson', $controller);
    }
}

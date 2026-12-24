<?php

declare(strict_types=1);

namespace VtsTest;

/**
 * Module 03 — migration runner + constituency repair regression tests.
 *
 * These spawn the real runner (scripts/migrate.php) against vts_test, which
 * the bootstrap has just rebuilt with REPRESENTATIVE data (states 37,
 * constituencies 1459 incl. the three mis-parented clusters from
 * 15_constituencies_inec.sql). Assertions:
 *  - migration 0001 re-parents the 9 corrupted constituency rows;
 *  - the migrations ledger records applied files with a batch number;
 *  - the runner is idempotent (second run applies nothing).
 */
final class MigrationTest extends TestCase
{
    private const REPAIRED_CODES = [
        'SD/004/AD' => 'Adamawa',
        'SD/005/AD' => 'Adamawa',
        'SD/006/AD' => 'Adamawa',
        'SD/019/BN' => 'Benue',
        'SD/020/BN' => 'Benue',
        'SD/021/BN' => 'Benue',
        'SD/073/NW' => 'Nasarawa',
        'SD/074/NW' => 'Nasarawa',
        'SD/075/NW' => 'Nasarawa',
    ];

    public function testRunnerRepairsCorruptedConstituencyStates(): void
    {
        $output = self::runMigrator();

        $this->assertStringContainsString('Done.', $output, "migrate output: $output");

        $rows = \Vts\Core\Database::fetchAll(
            'SELECT s.name AS state FROM constituencies c
               JOIN states s ON s.id = c.state_id
              WHERE c.code = :code',
            ['code' => 'SD/006/AD']
        );
        $this->assertSame('Adamawa', $rows[0]['state'] ?? null);

        foreach (self::REPAIRED_CODES as $code => $state) {
            $got = \Vts\Core\Database::fetchColumn(
                'SELECT s.name FROM constituencies c JOIN states s ON s.id = c.state_id WHERE c.code = :c',
                ['c' => $code]
            );
            $this->assertSame($state, $got, "constituency $code must belong to $state");
        }

        // Cluster counts back to official totals after repair.
        $this->assertSame(36, (int) \Vts\Core\Database::fetchColumn(
            'SELECT COUNT(*) FROM constituencies c JOIN states s ON s.id = c.state_id WHERE s.name = :n',
            ['n' => 'Adamawa']
        ));
    }

    public function testMigrationLedgerRecordsAppliedFiles(): void
    {
        self::runMigrator();

        $names = array_column(
            \Vts\Core\Database::fetchAll('SELECT name FROM migrations ORDER BY name'),
            'name'
        );
        $this->assertContains('0001_repair_constituencies_state_mapping', $names);
        $this->assertContains('0002_fk_and_index_completion', $names);
        $this->assertContains('0003_polling_unit_registered_voters', $names);
        $this->assertContains('0004_inec_voter_statistics', $names);
        $this->assertContains('0005_inec_national_metadata', $names);
        $this->assertContains('0006_inec_historical_geography', $names);
        $this->assertContains('0007_inec_2027_datasets_sync', $names);

        $batches = \Vts\Core\Database::fetchAll('SELECT DISTINCT batch FROM migrations');
        $this->assertNotEmpty($batches);
        $this->assertSame([1], array_map(static fn (array $r): int => (int) $r['batch'], $batches));

        // fk + index from migration 0002 must exist.
        $fk = (int) \Vts\Core\Database::fetchColumn(
            "SELECT COUNT(*) FROM information_schema.referential_constraints
              WHERE constraint_schema = DATABASE() AND constraint_name = 'fk_com_template'"
        );
        $this->assertSame(1, $fk);
    }

    public function testRegisteredVoterCountColumnIsNullable(): void
    {
        self::runMigrator();

        $column = \Vts\Core\Database::fetch(
            "SELECT column_type, is_nullable
               FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name = 'polling_units'
                AND column_name = 'registered_voters'"
        );

        $this->assertNotNull($column);
        $this->assertStringContainsString('unsigned', strtolower($column['column_type']));
        $this->assertSame('YES', $column['is_nullable']);
    }

    public function testNationalMetadataColumnsExist(): void
    {
        self::runMigrator();

        foreach ([
            'registered_voters_male',
            'registered_voters_female',
            'average_registered_voters_per_polling_unit',
            'published_polling_units',
        ] as $column) {
            $count = (int) \Vts\Core\Database::fetchColumn(
                "SELECT COUNT(*) FROM information_schema.columns
                  WHERE table_schema = DATABASE()
                    AND table_name = 'inec_voter_statistics'
                    AND column_name = :c",
                ['c' => $column]
            );
            $this->assertSame(1, $count, "inec_voter_statistics.$column must exist");
        }
    }

    public function testHistoricalGeographyTablesExist(): void
    {
        self::runMigrator();

        foreach (['inec_geo_versions', 'inec_geo_units', 'inec_geo_unit_mappings'] as $table) {
            $count = (int) \Vts\Core\Database::fetchColumn(
                "SELECT COUNT(*) FROM information_schema.tables
                  WHERE table_schema = DATABASE() AND table_name = :t",
                ['t' => $table]
            );
            $this->assertSame(1, $count, "table $table must exist");
        }
    }

    public function testInec2027DatasetSyncTablesAndAgeColumnsExist(): void
    {
        self::runMigrator();

        foreach (['inec_election_datasets', 'inec_source_registry', 'inec_sync_runs'] as $table) {
            $count = (int) \Vts\Core\Database::fetchColumn(
                "SELECT COUNT(*) FROM information_schema.tables
                  WHERE table_schema = DATABASE() AND table_name = :t",
                ['t' => $table]
            );
            $this->assertSame(1, $count, "table $table must exist");
        }

        foreach (['age_18_34', 'age_35_49', 'age_50_69', 'age_70_plus', 'dataset_id'] as $column) {
            $count = (int) \Vts\Core\Database::fetchColumn(
                "SELECT COUNT(*) FROM information_schema.columns
                  WHERE table_schema = DATABASE() AND table_name = 'inec_voter_statistics' AND column_name = :c",
                ['c' => $column]
            );
            $this->assertSame(1, $count, "inec_voter_statistics.$column must exist");
        }
    }

    public function testRunnerIsIdempotent(): void
    {
        self::runMigrator();
        $second = self::runMigrator();
        $this->assertStringContainsString('Nothing to migrate.', $second, "second run output: $second");
    }

    private static function runMigrator(): string
    {
        $php = PHP_BINARY;
        $script = dirname(__DIR__) . '/scripts/migrate.php';
        $cmd = sprintf('%s %s --database=vts_test 2>&1', escapeshellarg($php), escapeshellarg($script));
        exec($cmd, $out, $code);
        return implode("\n", $out) . ($code === 0 ? '' : "\n[exit $code]");
    }
}

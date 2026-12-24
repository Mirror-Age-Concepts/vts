<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Database;
use Vts\Services\InecHistoricalGeographyService;

final class InecHistoricalGeographyTest extends TestCase
{
    protected function setUp(): void
    {
        // Schema is loaded by test bootstrap via canonical load-order (includes 18_inec_historical_geography.sql).
        // Keep test isolated.
        Database::run('DELETE FROM inec_geo_unit_mappings');
        Database::run('DELETE FROM inec_geo_units');
        Database::run('DELETE FROM inec_geo_versions');
        Database::run("DELETE FROM inec_data_sources WHERE source_name LIKE 'TEST GEO %'");
    }

    public function testPreviewCommitApprovalAndRollback(): void
    {
        $fx = $this->fixture();
        $csv = $this->writeCsv($fx['rows']);

        $preview = InecHistoricalGeographyService::preview($csv, ['election_year' => 2023]);
        $summary = $preview['summary'];

        $this->assertSame(4, $summary['total_rows']);
        $this->assertSame(4, $summary['valid_rows']);
        $this->assertSame(0, $summary['invalid_rows']);
        $this->assertSame(1, $summary['counts']['national']);
        $this->assertSame(1, $summary['counts']['state']);
        $this->assertSame(1, $summary['counts']['lga']);
        $this->assertSame(2, $summary['counts']['ward']); // two official ward codes (collision) preserved
        $this->assertSame(4, $summary['counts']['polling_unit']);
        $this->assertSame(2, $summary['mapping_counts']['polling_unit']['exact']);
        $this->assertSame(2, $summary['mapping_counts']['polling_unit']['unresolved']);
        $this->assertSame(1, $summary['mapping_counts']['state']['exact']);
        $this->assertSame(1, $summary['mapping_counts']['lga']['exact']);
        $this->assertSame(2, $summary['mapping_counts']['ward']['merged']); // same-name official ward codes
        $this->assertTrue($summary['requires_approval_total'] > 0);

        $sourceId = $this->createSource();
        $meta = [
            'election_year' => 2023,
            'version_label' => 'test-2023-register',
            'source_id' => $sourceId,
            'source_filename' => basename($csv),
            'election_reference' => '2023 Nigerian General Election',
            'notes' => 'test fixture',
        ];

        $userId = $this->ensureUserId();
        $commit = InecHistoricalGeographyService::commit($csv, $meta, $userId);
        $this->assertFalse($commit['idempotent']);
        $this->assertSame(1, (int) Database::fetchColumn('SELECT COUNT(*) FROM inec_geo_versions'));
        $this->assertSame(1 + 1 + 1 + 2 + 4, (int) Database::fetchColumn('SELECT COUNT(*) FROM inec_geo_units')); // national+state+lga+2 wards+4 PUs
        $this->assertSame(8, (int) Database::fetchColumn('SELECT COUNT(*) FROM inec_geo_unit_mappings')); // state+lga+2 wards+4 PUs (national root has no mapping)

        // Idempotent re-commit: same checksum+label returns existing version.
        $commit2 = InecHistoricalGeographyService::commit($csv, $meta, 1);
        $this->assertTrue($commit2['idempotent']);
        $this->assertSame($commit['version_id'], $commit2['version_id']);
        $this->assertSame(1, (int) Database::fetchColumn('SELECT COUNT(*) FROM inec_geo_versions'));

        $versionId = (int) $commit['version_id'];
        $versionRow = Database::fetch('SELECT created_by FROM inec_geo_versions WHERE id=:id', ['id' => $versionId]);
        $userId = (int) ($versionRow['created_by'] ?? $userId);
        $exists = (int) Database::fetchColumn('SELECT COUNT(*) FROM users WHERE id=:id', ['id' => $userId]);
        if ($userId <= 0 || $exists === 0) { $userId = $this->ensureUserId(); }
        $summaryDb = InecHistoricalGeographyService::summary($versionId, 2023);
        $this->assertTrue($summaryDb['available']);
        $this->assertSame(4, $summaryDb['counts']['polling_unit']);
        $this->assertSame(2, $summaryDb['counts']['ward']);
        $this->assertSame('pending', $summaryDb['status']);

        // Verify is blocked while mappings are pending.
        $blocked = null;
        try {
            InecHistoricalGeographyService::verifyVersion($versionId, $userId);
        } catch (\Throwable $e) {
            $blocked = $e->getMessage();
        }
        $this->assertNotNull($blocked);
        $this->assertStringContainsString('manual approval', strtolower($blocked));

        // Approve merged ward mappings and unresolved PU mapping explicitly.
        $pending = Database::fetchAll("SELECT id, mapping_type, geo_level FROM inec_geo_unit_mappings WHERE version_id=:v AND approval_status='pending'", ['v' => $versionId]);
        $this->assertTrue(count($pending) > 0);
        foreach ($pending as $m) {
            $confirm = $m['mapping_type'] === 'unresolved';
            InecHistoricalGeographyService::approveMapping((int) $m['id'], $userId, null, null, 'test approval', $confirm);
        }
        $this->assertSame(0, (int) Database::fetchColumn("SELECT COUNT(*) FROM inec_geo_unit_mappings WHERE version_id=:v AND approval_status='pending'", ['v' => $versionId]));

        $verified = InecHistoricalGeographyService::verifyVersion($versionId, $userId, 'approved in test');
        $this->assertSame('verified', $verified['status']);
        $this->assertSame('verified', (string) Database::fetchColumn('SELECT status FROM inec_geo_versions WHERE id=:id', ['id' => $versionId]));

        $rec = InecHistoricalGeographyService::reconciliation($versionId, 2023);
        $this->assertSame(4, $rec['register_counts']['polling_unit']);
        $this->assertSame(2, $rec['missing_pu_total']);
        $this->assertSame('not_available', $rec['status']); // no published state PU indicators in test

        // Rollback removes units/mappings but keeps version row.
        $rb = InecHistoricalGeographyService::rollbackVersion($versionId, $userId);
        $this->assertSame('rolled_back', $rb['status']);
        $this->assertSame(9, $rb['removed_units']);
        $this->assertSame(0, (int) Database::fetchColumn('SELECT COUNT(*) FROM inec_geo_units WHERE version_id=:v', ['v' => $versionId]));
        $this->assertSame(0, (int) Database::fetchColumn('SELECT COUNT(*) FROM inec_geo_unit_mappings WHERE version_id=:v', ['v' => $versionId]));
        $this->assertSame('rolled_back', (string) Database::fetchColumn('SELECT status FROM inec_geo_versions WHERE id=:id', ['id' => $versionId]));
    }

    public function testDuplicateRowsAreDetectedAndDoNotInflateCounts(): void
    {
        $fx = $this->fixture();
        $rows = $fx['rows'];
        $rows[] = $rows[0]; // exact duplicate row
        $csv = $this->writeCsv($rows);

        $preview = InecHistoricalGeographyService::preview($csv, ['election_year' => 2023]);
        $this->assertSame(1, $preview['summary']['duplicates']);
        $this->assertSame(4, $preview['summary']['valid_rows']);
        $this->assertSame(4, $preview['summary']['counts']['polling_unit']);
    }

    private function fixture(): array
    {
        $row = Database::fetch(
            "SELECT s.id AS state_id, s.name AS state_name, l.id AS lga_id, l.name AS lga_name
               FROM states s JOIN lgas l ON l.state_id = s.id
              ORDER BY s.id, l.id LIMIT 1"
        );
        $this->assertNotNull($row, 'Need at least one state/LGA in test DB');
        $state = ['id' => (int) $row['state_id'], 'name' => $row['state_name']];
        $lga = ['id' => (int) $row['lga_id'], 'name' => $row['lga_name']];

        $wardCode = '01';
        $wardName = 'Test Ward ' . bin2hex(random_bytes(3));
        $wardId = Database::insert('wards', [
            'lga_id' => $lga['id'],
            'name' => $wardName,
            'code' => $wardCode,
        ]);
        $ward = ['id' => (int) $wardId, 'name' => $wardName, 'code' => $wardCode];

        $pus = [];
        $suffix = random_int(100, 899);
        for ($i = 1; $i <= 3; $i++) {
            $code = sprintf('99/99/%s/%03d', $wardCode, $suffix + $i);
            $puId = Database::insert('polling_units', [
                'ward_id' => $wardId,
                'name' => 'Test PU ' . $i . ' ' . $suffix,
                'code' => $code,
            ]);
            $pus[] = ['id' => (int) $puId, 'code' => $code, 'name' => 'Test PU ' . $i];
        }
        $this->assertTrue(count($pus) >= 3, 'Need at least 3 polling units for fixture');

        $stateName = strtolower((string) $state['name']); // official CSV uses lowercase
        $lgaName = strtolower((string) $lga['name']);
        $wardName = (string) $ward['name']; // keep name as-is for exact match

        $p0 = explode('/', (string) $pus[0]['code']);
        $p1 = explode('/', (string) $pus[1]['code']);
        $p2 = explode('/', (string) $pus[2]['code']);
        // Use components from real PU codes so code validation passes and PU mapping is exact.
        $stateCode = $p0[0];
        $lgaCode = $p0[1];
        $wardCodeA = $p0[2];
        // Force a second official ward code with same name to test merged classification.
        $wardCodeB = $wardCodeA === '99' ? '98' : str_pad((string) (((int) $wardCodeA) + 1), 2, '0', STR_PAD_LEFT);
        if ($wardCodeB === $wardCodeA) { $wardCodeB = '98'; }

        $rows = [];
        $rows[] = $this->row($stateName, $lgaName, $wardName, $stateCode, $lgaCode, $wardCodeA, $p0[3], (string) $pus[0]['code'], (string) $pus[0]['name']);
        $rows[] = $this->row($stateName, $lgaName, $wardName, $stateCode, $lgaCode, $wardCodeA, $p1[3], (string) $pus[1]['code'], (string) $pus[1]['name']);
        // Synthetic PU under duplicate ward code B (same ward name) => ward mapping merged, PU unresolved.
        $rows[] = $this->row($stateName, $lgaName, $wardName, $stateCode, $lgaCode, $wardCodeB, '998', $stateCode . '/' . $lgaCode . '/' . $wardCodeB . '/998', 'TEST UNMAPPED PU B');
        // One unresolved PU (official code not in VTS).
        $rows[] = $this->row($stateName, $lgaName, $wardName, $stateCode, $lgaCode, $wardCodeA, '999', $stateCode . '/' . $lgaCode . '/' . $wardCodeA . '/999', 'TEST UNMAPPED PU A');

        return ['rows' => $rows, 'state' => $state, 'lga' => $lga, 'ward' => $ward];
    }

    private function row(string $state, string $lg, string $ward, string $sc, string $lc, string $wc, string $pc, string $code, string $location): array
    {
        return [
            'state' => $state,
            'lg' => $lg,
            'ward' => $ward,
            'state_code' => $sc,
            'lg_code' => $lc,
            'ward_code' => $wc,
            'pu_code' => $pc,
            'code' => $code,
            'location' => $location,
            'ward_des' => '',
            'lg_des' => '',
            'senatorial' => '',
            'house_of_rep' => '',
        ];
    }

    private function writeCsv(array $rows): string
    {
        $path = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'vts_inec_geo_' . bin2hex(random_bytes(4)) . '.csv';
        $fh = fopen($path, 'wb');
        $headers = ['state','lg','ward','state_code','lg_code','ward_code','pu_code','code','location','ward_des','lg_des','senatorial','house_of_rep'];
        fputcsv($fh, $headers);
        foreach ($rows as $row) {
            $line = [];
            foreach ($headers as $h) {
                $line[] = $row[$h] ?? '';
            }
            fputcsv($fh, $line);
        }
        fclose($fh);
        return $path;
    }

    private function ensureUserId(): int
    {
        $id = (int) (Database::fetchColumn('SELECT id FROM users ORDER BY id LIMIT 1') ?: 0);
        if ($id > 0) {
            return $id;
        }
        $email = 'test-admin+' . bin2hex(random_bytes(3)) . '@example.test';
        Database::run(
            "INSERT INTO users (first_name,last_name,email,phone,password_hash,status,must_change_password)
             VALUES ('Test','Admin',:email,'08000000000',:ph,1,0)",
            ['ph' => password_hash('secret', PASSWORD_BCRYPT), 'email' => $email]
        );
        $id = (int) Database::fetchColumn('SELECT id FROM users WHERE email = :e LIMIT 1', ['e' => $email]);
        if ($id <= 0) {
            throw new \RuntimeException('Could not create test user.');
        }
        return $id;
    }

    private function createSource(): int
    {
        return Database::insert('inec_data_sources', [
            'source_name' => 'TEST GEO Official Register',
            'source_type' => 'inec_publication',
            'source_url' => 'https://example.test/inec-register',
            'publisher' => 'INEC',
            'election_year' => 2023,
            'publication_date' => '2023-02-25',
            'verification_status' => 'verified',
            'created_by' => $this->ensureUserId(),
        ]);
    }

}

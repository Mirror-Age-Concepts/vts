<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Database;

/**
 * Verifies the PDO wrapper round-trips correctly against the rebuilt vts_test
 * schema — including type behavior with native prepares.
 */
final class DatabaseTest extends TestCase
{
    public function testInsertFetchUpdateDeleteRoundtripOnParties(): void
    {
        $acr = 'T' . substr(bin2hex(random_bytes(3)), 0, 6);

        Database::delete('parties', 'acronym = :a', ['a' => $acr]); // start clean
        $id = Database::insert('parties', [
            'name' => 'Integration Test Party',
            'acronym' => $acr,
            'color' => '#123456',
        ]);
        $this->assertNotNull($id, 'insert must return the new row id');
        $this->assertGreaterThan(0, (int) $id);

        $row = Database::fetch('SELECT * FROM parties WHERE acronym = :a', ['a' => $acr]);
        $this->assertNotNull($row);
        $this->assertSame('Integration Test Party', $row['name']);

        Database::update('parties', ['name' => 'Renamed Test Party'], 'acronym = :a', ['a' => $acr]);
        $row = Database::fetch('SELECT name FROM parties WHERE acronym = :a', ['a' => $acr]);
        $this->assertSame('Renamed Test Party', $row['name']);

        Database::delete('parties', 'acronym = :a', ['a' => $acr]);
        $this->assertNull(Database::fetch('SELECT * FROM parties WHERE acronym = :a', ['a' => $acr]));
    }

    public function testFetchColumnReturnsScalar(): void
    {
        $this->assertSame(VTS_TEST_DB, Database::fetchColumn('SELECT DATABASE()'));
        $count = Database::fetchColumn('SELECT COUNT(*) FROM roles');
        $this->assertEquals(10, (int) $count, 'seeded role count must match seed data');
    }

    public function testNativePreparesReturnTypedIntsNotStrings(): void
    {
        $row = Database::fetch('SELECT id FROM roles ORDER BY id LIMIT 1');
        $this->assertTrue(is_int($row['id']), 'ATTR_EMULATE_PREPARES=false must yield native int columns');
    }

    public function testFetchAllReturnsEveryRowOfASeedTable(): void
    {
        $states = Database::fetchAll('SELECT * FROM states ORDER BY name');
        $this->assertCount(37, $states);
    }

    public function testWriteToATableForcedByInvalidForeignKeyFails(): void
    {
        // campaign_team references campaigns/users; inserting unknown ids must
        // be rejected when the FK constraints are present.
        try {
            Database::insert('campaign_team', [
                'campaign_id' => 999999,
                'user_id' => 999999,
                'designation' => 'coordinator',
            ]);
            $this->assertTrue(false, 'invalid FK insert should have thrown');
        } catch (\PDOException $e) {
            $this->assertTrue(true);
        }
    }

    public function testTransactionsCommit(): void
    {
        $acr = 'T' . substr(bin2hex(random_bytes(3)), 0, 6);
        Database::delete('parties', 'acronym = :a', ['a' => $acr]);
        $pdo = Database::connection();
        if ($pdo->inTransaction()) { $pdo->rollBack(); } // leave tests isolated
        $pdo->beginTransaction();
        Database::insert('parties', ['name' => 'Txn Commit Party', 'acronym' => $acr]);
        $pdo->commit();
        $this->assertNotNull(Database::fetch('SELECT id FROM parties WHERE acronym = :a', ['a' => $acr]));
        Database::delete('parties', 'acronym = :a', ['a' => $acr]);
    }

    public function testTransactionsRollback(): void
    {
        $acr = 'T' . substr(bin2hex(random_bytes(3)), 0, 6);
        Database::delete('parties', 'acronym = :a', ['a' => $acr]);
        $pdo = Database::connection();
        if ($pdo->inTransaction()) { $pdo->rollBack(); } // leave tests isolated
        $pdo->beginTransaction();
        Database::insert('parties', ['name' => 'Txn Rollback Party', 'acronym' => $acr]);
        $pdo->rollBack();
        $this->assertNull(Database::fetch('SELECT id FROM parties WHERE acronym = :a', ['a' => $acr]), 'rolled-back row must not exist');
    }
}

<?php

declare(strict_types=1);

namespace Vts\Core;

use PDO;
use PDOException;
use Vts\Core\Audit;

/**
 * PDO database access layer with prepared-statement helpers.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $db = config('db');
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['database'],
            $db['charset']
        );

        try {
            self::$pdo = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $e) {
            Audit::record('system', 'db_connect_failed', 'system', 'database', null, 'ERROR: ' . $e->getMessage());
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
        }

        return self::$pdo;
    }

    /**
     * Run a prepared statement and return the statement.
     */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        [$sql, $params] = self::expandRepeatedParams($sql, $params);
        $stmt = self::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $type = PDO::PARAM_STR;
            if (is_int($value)) {
                $type = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $type = PDO::PARAM_BOOL;
            } elseif ($value === null) {
                $type = PDO::PARAM_NULL;
            }
            $stmt->bindValue(is_int($key) ? $key + 1 : $key, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    /**
     * Native MySQL prepares reject reusing the same named placeholder
     * multiple times (HY093). Rewrite repeated placeholders to unique names
     * so queries like `LIKE :q OR ... LIKE :q` bind correctly.
     *
     * @return array{0: string, 1: array} [sql, params]
     */
    private static function expandRepeatedParams(string $sql, array $params): array
    {
        $counts = [];
        if (preg_match_all('/:([A-Za-z_][A-Za-z0-9_]*)/', $sql, $m)) {
            $counts = array_count_values($m[1]);
        }
        $seen = [];
        $sql = preg_replace_callback('/:([A-Za-z_][A-Za-z0-9_]*)/', function (array $match) use ($counts, &$seen, &$params): string {
            $name = $match[1];
            if (($counts[$name] ?? 1) <= 1 || !array_key_exists($name, $params)) {
                return $match[0];
            }
            $seen[$name] = ($seen[$name] ?? 0) + 1;
            if ($seen[$name] === 1) {
                return $match[0];
            }
            $newKey = $name . '_' . $seen[$name];
            $params[$newKey] = $params[$name];
            return ':' . $newKey;
        }, $sql);
        return [$sql, $params];
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchColumn(string $sql, array $params = [], $default = null)
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? $default : $value;
    }

    /**
     * Quote and validate a column identifier (Module 02, D-01 fix).
     * Identifiers are author-owned strings, never user input; this guard
     * exists to catch typos AND to make reserved-word columns legal.
     * Strict allowlist: word characters only, must start with letter/underscore.
     */
    private static function quoteIdentifier(string $ident): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $ident)) {
            throw new \RuntimeException("Invalid SQL identifier [{$ident}].");
        }
        return '`' . $ident . '`';
    }

    /** Schema allowlist cache (per connection) for writable tables. */
    private static ?array $tableAllowlist = null;

    /**
     * Quote a table name after confirming it exists on the current schema.
     */
    private static function quoteTable(string $table): string
    {
        $quoted = self::quoteIdentifier($table);
        if (self::$tableAllowlist === null) {
            self::$tableAllowlist = self::connection()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        if (!in_array($table, self::$tableAllowlist, true)) {
            throw new \RuntimeException("Unknown table [{$table}] on schema [" . config('db.database') . '].');
        }
        return $quoted;
    }

    public static function insert(string $table, array $data): int
    {
        if ($data === []) {
            throw new \RuntimeException('insert() requires at least one column.');
        }
        $fields  = array_map(self::quoteIdentifier(...), array_keys($data));
        $placeholders = array_map(fn($f) => ':' . $f, array_keys($data));
        $sql = 'INSERT INTO ' . self::quoteTable($table) . ' (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        self::run($sql, $data);
        return (int) self::connection()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        if ($data === []) {
            throw new \RuntimeException('update() requires at least one column.');
        }
        $sets = array_map(fn($f) => self::quoteIdentifier($f) . ' = :' . $f, array_keys($data));
        $sql = 'UPDATE ' . self::quoteTable($table) . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
        return self::run($sql, array_merge($data, $whereParams))->rowCount();
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::run('DELETE FROM ' . self::quoteTable($table) . ' WHERE ' . $where, $params)->rowCount();
    }

    public static function transaction(callable $callback)
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

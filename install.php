<?php

declare(strict_types=1);

/**
 * VTS Installer
 * Creates the database, tables, seed data and the initial super-admin account.
 *
 * Usage:  php install.php   (then delete or restrict this file in production)
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

// CLI-only guard — must never be executable from the web once the app is live.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This installer may only be run from the command line (php install.php).');
}

require __DIR__ . '/app/bootstrap.php';

use Vts\Core\Auth;
use Vts\Core\Database;

$sqlDir = __DIR__ . '/database';
$results = [];

// ---------------------------------------------------------------------------
// 1. Create the database if missing
// ---------------------------------------------------------------------------
$db = config('db');
try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $db['host'], $db['port']),
        $db['username'],
        $db['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $results[] = "Database `{$db['database']}` ready.";
} catch (PDOException $e) {
    die('[ERROR] Could not connect to MySQL: ' . $e->getMessage() . PHP_EOL);
}

// ---------------------------------------------------------------------------
// 2. Run schema files in the canonical order (database/load-order.php)
// ---------------------------------------------------------------------------
$manifest = require $sqlDir . '/load-order.php';
$files = [];
foreach ($manifest as $name) {
    $file = $sqlDir . '/' . $name;
    if (!is_file($file)) {
        die("[ERROR] Manifest lists missing file: $name" . PHP_EOL);
    }
    $files[] = $file;
}

foreach ($files as $file) {
    $sql = file_get_contents($file);
    if ($sql === false) {
        die("[ERROR] Cannot read $file" . PHP_EOL);
    }
    try {
        Database::connection()->exec($sql);
        $results[] = 'Applied: ' . basename($file);
    } catch (PDOException $e) {
        // Ignore "duplicate" style errors so installs can be re-run safely.
        if (stripos($e->getMessage(), 'already exists') === false) {
            die('[ERROR] Failed on ' . basename($file) . ': ' . $e->getMessage() . PHP_EOL);
        }
    }
}

// ---------------------------------------------------------------------------
// 3. Create the initial Super Administrator (idempotent)
// ---------------------------------------------------------------------------
$email = 'admin@vts.local';
$existing = Database::fetch('SELECT id FROM users WHERE email = :e', ['e' => $email]);
if (!$existing) {
    $password = 'VTS@Admin#' . bin2hex(random_bytes(3));
    $adminId = Database::insert('users', [
        'first_name' => 'System',
        'last_name' => 'Administrator',
        'email' => $email,
        'phone' => null,
        'password_hash' => Auth::hashPassword($password),
        'status' => 1,
        'must_change_password' => 1,
        'two_factor_enabled' => 0,
    ]);
    $superAdminRole = Database::fetch('SELECT id FROM roles WHERE `key` = :k', ['k' => 'super_admin']);
    if ($superAdminRole) {
        Database::insert('user_roles', ['user_id' => $adminId, 'role_id' => $superAdminRole['id']]);
    }
    $results[] = "Super Administrator created: {$email} / {$password}";
    file_put_contents(__DIR__ . '/storage/logs/install-admin.txt',
        "Admin email: {$email}\nAdmin password: {$password}\nGenerated: " . date('Y-m-d H:i:s') . "\n");
} else {
    $results[] = "Super Administrator already exists: {$email}";
}

// ---------------------------------------------------------------------------
// 4. Default settings
// ---------------------------------------------------------------------------
$defaults = [
    'privacy_notice' => 'Personal and political-support information held in this system is processed for lawful campaign purposes. Access is restricted to authorized personnel.',
    'data_retention_days' => '365',
    'default_campaign_id' => '',
    'sms_provider' => '',
    'map_provider' => 'openstreetmap',
    'organization_name' => 'Mirror Age Concepts',
];
foreach ($defaults as $key => $value) {
    Database::run('INSERT IGNORE INTO settings (`key`, value) VALUES (:k, :v)', ['k' => $key, 'v' => $value]);
}
$results[] = 'Default settings applied.';

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------
echo PHP_EOL . '=== VTS INSTALL COMPLETE ===' . PHP_EOL;
foreach ($results as $line) {
    echo ' - ' . $line . PHP_EOL;
}
echo PHP_EOL . 'Next steps:' . PHP_EOL;
echo ' 1. Point your web server document root to: ' . __DIR__ . '/public' . PHP_EOL;
echo ' 2. Log in at /login with the admin credentials above.' . PHP_EOL;
echo ' 3. For production, delete or protect this installer.' . PHP_EOL . PHP_EOL;

<?php

declare(strict_types=1);

/**
 * VTS — VOTER/SUPPORTER TRACKING & CAMPAIGN FIELD MANAGEMENT SYSTEM
 * Application configuration.
 */

return [

    'app' => [
        'name' => 'VTS — Campaign Field Management System',
        'short_name' => 'VTS',
        'env' => env('APP_ENV', 'development'),   // development | production
        'debug' => env('APP_DEBUG', true),
        'url' => env('APP_URL', 'http://localhost/vts/public'),
        'base_path' => env('APP_BASE_PATH', '/vts/public'),
        'timezone' => 'Africa/Lagos',
        'key' => env('APP_KEY', 'CHANGE-ME'),       // used for signing
    ],

    'db' => [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '3306'),
        'database' => env('DB_DATABASE', 'vts_app'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],

    'auth' => [
        'session_name' => 'vts_session',
        'session_lifetime' => 60 * 60 * 8,           // 8 hours
        'remember_lifetime' => 60 * 60 * 24 * 14,    // 14 days
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
        'token_lifetime' => 60 * 60 * 24,             // API tokens: 24h
        'password_min_length' => 10,
        'require_2fa_roles' => ['super_admin', 'campaign_director'],
    ],

    'security' => [
        'csrf_token_name' => '_token',
        'rate_limit' => [
            'login' => ['max' => 5, 'window' => 300],       // 5 per 5 min
            'api' => ['max' => 300, 'window' => 60],        // 300 per min
            'import' => ['max' => 10, 'window' => 3600],
        ],
        'password_pepper' => env('PEPPER', 'CHANGE-ME-PEPPER'),
    ],

    'upload' => [
        'dir' => __DIR__ . '/../public/uploads',
        'max_size' => 5 * 1024 * 1024,   // 5MB
        'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'import' => [
        'max_rows' => 50000,
        'max_size' => 10 * 1024 * 1024,
    ],

    'storage' => [
        'log_dir' => __DIR__ . '/../storage/logs',
        'log_file' => 'app.log',
        'rotate_bytes' => 5 * 1024 * 1024,
        'keep' => 5,
    ],

];

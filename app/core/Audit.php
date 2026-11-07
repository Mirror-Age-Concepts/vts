<?php

declare(strict_types=1);

namespace Vts\Core;

use Vts\Core\Database;

/**
 * Audit logging — every important action is traceable.
 */
class Audit
{
    public static function record(
        ?int $userId,
        string $action,
        string $module,
        string $entityType,
        ?int $entityId,
        ?string $details = null,
        string $result = 'SUCCESS',
        ?string $ip = null,
        ?string $device = null
    ): void {
        try {
            Database::insert('audit_logs', [
                'user_id' => $userId,
                'action' => substr($action, 0, 50),
                'module' => substr($module, 0, 50),
                'entity_type' => substr($entityType, 0, 50),
                'entity_id' => $entityId,
                'details' => $details,
                'result' => $result,
                'ip_address' => $ip ?? Request::ip(),
                'device' => $device ?? substr(Request::userAgent(), 0, 255),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            @file_put_contents(config('storage.log_dir') . '/audit.log',
                '[' . date('Y-m-d H:i:s') . "] audit failure: {$e->getMessage()}" . PHP_EOL, FILE_APPEND);
        }
    }

    public static function page(string $module, string $action): void
    {
        // Only record explicit events (not every page view) to keep volume sane.
        $quiet = ['dashboard', 'list', 'view', 'search'];
        if (in_array($action, $quiet, true)) {
            return;
        }
        self::record(Auth::id(), $action, $module, $module, null);
    }
}

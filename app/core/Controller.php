<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * Base controller with shared conveniences.
 */
abstract class Controller
{
    protected function render(string $template, array $data = [], ?string $layout = 'layouts/app'): void
    {
        View::render($template, $data, $layout);
    }

    protected function renderJson($data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    protected function redirect(string $path): void
    {
        Response::redirect($path);
    }

    protected function errorJson(string $message, int $status = 400, array $errors = []): void
    {
        Response::error($message, $status, $errors);
    }

    protected function successJson($data = [], string $message = 'OK'): void
    {
        Response::success($data, $message);
    }

    /** Read-only JSON with private caching + ETag revalidation. */
    protected function successCachedJson($data = [], int $ttl = 60, string $message = 'OK'): void
    {
        Response::jsonCached(['success' => true, 'message' => $message, 'data' => $data], $ttl);
    }

    /** Audit helper shorthand. */
    protected function audit(string $action, string $module, string $entityType, ?int $entityId, ?string $details = null): void
    {
        Audit::record(Auth::id(), $action, $module, $entityType, $entityId, $details);
    }

    /** Flash message for next request (web). */
    protected function flash(string $type, string $message): void
    {
        flash_set($type, $message);
    }

    protected function old(string $key, $default = '')
    {
        Auth::startSession();
        $old = $_SESSION['vts_old'] ?? [];
        return $old[$key] ?? $default;
    }

    protected function withOld(array $data): void
    {
        Auth::startSession();
        $_SESSION['vts_old'] = $data;
    }

    /** The campaign context (primary campaign or first available). */
    protected function primaryCampaign(): ?array
    {
        $campaign = Database::fetch('SELECT * FROM campaigns WHERE is_primary = 1 AND deleted_at IS NULL LIMIT 1');
        if (!$campaign) {
            $campaign = Database::fetch('SELECT * FROM campaigns WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1');
        }
        return $campaign;
    }

    /** Pagination helper. */
    protected function paginate(string $sql, array $params = [], string $countSql = '', array $countParams = [], int $perPage = 25): array
    {
        $page = max(1, (int) Request::input('page', 1));
        $total = Database::fetchColumn($countSql ?: str_replace('SELECT *', 'SELECT COUNT(*)', $sql), $countParams ?: $params);
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll($sql . " LIMIT $perPage OFFSET $offset", $params);
        return [
            'rows' => $rows,
            'total' => (int) $total,
            'page' => $page,
            'perPage' => $perPage,
            'pages' => (int) ceil($total / $perPage),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Services\CsvService;

class AuditController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor', 'election_officer');
        $q = trim((string) Request::input('q'));
        $module = (string) Request::input('module');
        $userId = (int) Request::input('user', 0);
        $result = (string) Request::input('result');
        $from = (string) Request::input('from');
        $to = (string) Request::input('to');

        $where = ['1=1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(al.action LIKE :q OR al.details LIKE :q OR al.entity_type LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($module !== '') {
            $where[] = 'al.module = :module';
            $params['module'] = $module;
        }
        if ($userId) {
            $where[] = 'al.user_id = :userId';
            $params['userId'] = $userId;
        }
        if (in_array($result, ['SUCCESS', 'FAILURE', 'DENIED'], true)) {
            $where[] = 'al.result = :result';
            $params['result'] = $result;
        }
        if ($from) {
            $where[] = 'al.created_at >= :from';
            $params['from'] = $from . ' 00:00:00';
        }
        if ($to) {
            $where[] = 'al.created_at <= :to';
            $params['to'] = $to . ' 23:59:59';
        }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT al.*, u.first_name, u.last_name, u.email
                  FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
                 WHERE $whereSql ORDER BY al.created_at DESC";
        $count = "SELECT COUNT(*) FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $users = Database::fetchAll('SELECT id, first_name, last_name, email FROM users WHERE deleted_at IS NULL ORDER BY first_name');
        $modules = Database::fetchAll('SELECT DISTINCT module FROM audit_logs ORDER BY module');

        $this->render('audit/index', [
            'pageTitle' => 'Audit Trail',
            'pagination' => $pagination,
            'users' => $users,
            'modules' => $modules,
            'q' => $q,
            'module' => $module,
            'userId' => $userId,
            'result' => $result,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function export(): void
    {
        Auth::requireRole('super_admin', 'auditor');
        $rows = Database::fetchAll(
            'SELECT al.created_at, al.action, al.module, al.entity_type, al.entity_id, al.details, al.result,
                    al.ip_address, al.device, u.email AS user_email
               FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
              ORDER BY al.created_at DESC LIMIT 5000');
        $headers = ['created_at', 'user_email', 'action', 'module', 'entity_type', 'entity_id', 'details', 'result', 'ip_address', 'device'];
        $csv = CsvService::toCsv($rows, $headers);
        $this->audit('audit_export', 'audit', 'audit', null, 'Exported audit trail');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="vts_audit_' . date('Ymd_His') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
        exit;
    }
}

<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;

/**
 * Module 15 — Data import history & audit.
 * Lists import batches and exposes per-row results stored in import_records.
 */
class ImportController extends Controller
{
    private const TYPES = ['supporters', 'geography_lga', 'geography_ward', 'geography_pu', 'agents', 'inec_voter_stats'];

    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $type = (string) Request::input('type');
        $status = (string) Request::input('status');

        $where = ['i.campaign_id = :campaignId'];
        $params = ['campaignId' => $campaignId];
        if ($type !== '') {
            $where[] = 'i.type = :type';
            $params['type'] = $type;
        }
        if ($status !== '') {
            $where[] = 'i.status = :status';
            $params['status'] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT i.*, u.first_name AS user_first, u.last_name AS user_last
                  FROM imports i
                  LEFT JOIN users u ON u.id = i.imported_by
                 WHERE $whereSql ORDER BY i.created_at DESC";
        $count = "SELECT COUNT(*) FROM imports i WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $totals = [
            'all' => (int) Database::fetchColumn('SELECT COUNT(*) FROM imports WHERE campaign_id = :c', ['c' => $campaignId]),
            'successful' => (int) Database::fetchColumn('SELECT COALESCE(SUM(successful),0) FROM imports WHERE campaign_id = :c', ['c' => $campaignId]),
            'failed' => (int) Database::fetchColumn('SELECT COALESCE(SUM(failed),0) FROM imports WHERE campaign_id = :c', ['c' => $campaignId]),
            'duplicates' => (int) Database::fetchColumn('SELECT COALESCE(SUM(duplicates),0) FROM imports WHERE campaign_id = :c', ['c' => $campaignId]),
        ];

        $this->render('imports/index', [
            'pageTitle' => 'Data Imports',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'pagination' => $pagination,
            'totals' => $totals,
            'types' => self::TYPES,
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $import = Database::fetch(
            'SELECT i.*, u.first_name AS user_first, u.last_name AS user_last
               FROM imports i
               LEFT JOIN users u ON u.id = i.imported_by
              WHERE i.id = :id LIMIT 1',
            ['id' => (int)$id]);
        if (!$import) {
            $this->errorJson('Import not found.', 404);
        }

        $resultFilter = (string) Request::input('result');
        $where = ['ir.import_id = :id'];
        $params = ['id' => (int)$import['id']];
        if ($resultFilter !== '') {
            $where[] = 'ir.status = :status';
            $params['status'] = $resultFilter;
        }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT ir.* FROM import_records ir WHERE $whereSql ORDER BY ir.row_number ASC";
        $count = "SELECT COUNT(*) FROM import_records ir WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 50);

        $resultCounts = Database::fetchAll(
            'SELECT status, COUNT(*) AS total FROM import_records WHERE import_id = :id GROUP BY status',
            ['id' => (int)$import['id']]);

        $campaign = Database::fetch('SELECT id, name FROM campaigns WHERE id = :c', ['c' => (int)$import['campaign_id']]);

        $this->render('imports/show', [
            'pageTitle' => 'Import #' . $id,
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'import' => $import,
            'pagination' => $pagination,
            'resultCounts' => $resultCounts,
            'resultFilter' => $resultFilter,
        ]);
    }

    /** Wire import_records rows into an in-flight import batch. */
    public static function recordRow(int $importId, int $rowNumber, string $status, ?string $reason, array $snapshot = []): void
    {
        Database::insert('import_records', [
            'import_id' => $importId,
            'row_number' => $rowNumber,
            'status' => $status,
            'reason' => $reason,
            'data_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}

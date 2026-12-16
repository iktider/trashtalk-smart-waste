<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/report_helper.php';
require_once __DIR__ . '/notification_helper.php';

function find_best_collector(PDO $pdo, int $areaId, int $wasteTypeId): ?int
{
    $sql = "
        SELECT c.collector_id,
               COUNT(cd.dispatch_id) AS open_tasks
        FROM collectors c
        INNER JOIN collector_waste_types cwt
            ON c.collector_id = cwt.collector_id
        LEFT JOIN collector_dispatch cd
            ON c.collector_id = cd.collector_id
            AND cd.dispatch_status IN ('Assigned', 'In Progress')
        WHERE c.status = 'active'
          AND c.availability = 'available'
          AND c.area_id = ?
          AND cwt.type_id = ?
        GROUP BY c.collector_id
        ORDER BY open_tasks ASC, c.collector_id ASC
        LIMIT 1
    ";

    $st = $pdo->prepare($sql);
    $st->execute([$areaId, $wasteTypeId]);
    $colId = $st->fetchColumn();

    return $colId !== false ? (int)$colId : null;
}

function dispatch_report(
    int $reportId,
    string $mode = 'auto',
    ?int $manualCollectorId = null,
    ?int $adminId = null
): bool {
    $pdo = db_main();

    $st = $pdo->prepare("
        SELECT report_id, user_id, area_id, type_id, collector_id, status
        FROM waste_reports
        WHERE report_id = ?
        LIMIT 1
    ");
    $st->execute([$reportId]);
    $report = $st->fetch();

    if (!$report) {
        return false;
    }

    $collectorId = ($mode === 'manual' && $manualCollectorId)
        ? $manualCollectorId
        : find_best_collector($pdo, (int)$report['area_id'], (int)$report['type_id']);

    if (!$collectorId) {
        return false;
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            UPDATE collector_dispatch
            SET dispatch_status = 'Reassigned'
            WHERE report_id = ? AND dispatch_status IN ('Assigned', 'In Progress')
        ")->execute([$reportId]);

        $dispatchMode = ($mode === 'manual') ? 'manual' : 'auto';
        $pdo->prepare("
            INSERT INTO collector_dispatch
                (report_id, collector_id, dispatch_mode, dispatch_status)
            VALUES (?, ?, ?, 'Assigned')
        ")->execute([$reportId, $collectorId, $dispatchMode]);

        $pdo->prepare("
            UPDATE waste_reports
            SET collector_id = ?
            WHERE report_id = ?
        ")->execute([$collectorId, $reportId]);

        $role = ($mode === 'manual') ? 'admin' : 'system';
        $actorId = ($mode === 'manual' && $adminId) ? $adminId : null;
        $remark = ($mode === 'manual')
            ? "Manually assigned to collector #{$collectorId}"
            : "Auto-dispatched to collector #{$collectorId}";

        change_report_status($reportId, 'Assigned', $role, $actorId, $remark);

        $pdo->commit();

        if (function_exists('notify')) {
            notify($collectorId, 'collector', "New waste task (#{$reportId}) has been assigned to you.");
            notify((int)$report['user_id'], 'user', "Your waste report (#{$reportId}) has been assigned to a collector.");
        }

        return true;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

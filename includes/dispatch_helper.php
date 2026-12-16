<?php
/**
 * includes/dispatch_helper.php  -  WASTE-TYPE-BASED COLLECTOR DISPATCH (owner: Member 3)
 * STATUS : DONE (Member 3)
 *
 * Called by Member 2 right after a citizen submits a report:
 *      dispatch_report($reportId, 'auto');
 *
 * One report can have several collector_dispatch rows (one per collector it was given to), but at most ONE of
 * them is open ('Assigned' or 'In Progress'). When the admin gives the job to somebody else, the old row
 * becomes 'Reassigned'.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/report_helper.php';
require_once __DIR__ . '/notification_helper.php';

/**
 * Find the best collector for a report:
 *   1. active and available   2. handles the waste type   3. covers the area   4. fewest open dispatches.
 * @return int|null collector_id, or null when nobody matches
 */
function find_best_collector(int $reportId): ?int
{
    $st = db_main()->prepare(
        "SELECT c.collector_id
         FROM waste_reports r
         JOIN collectors c              ON c.area_id = r.area_id AND c.status = 'active' AND c.availability = 'available'
         JOIN collector_waste_types w   ON w.collector_id = c.collector_id AND w.type_id = r.type_id
         LEFT JOIN collector_dispatch d ON d.collector_id = c.collector_id AND d.dispatch_status IN ('Assigned', 'In Progress')
         WHERE r.report_id = ?
         GROUP BY c.collector_id
         ORDER BY COUNT(d.dispatch_id), c.collector_id
         LIMIT 1"
    );
    $st->execute([$reportId]);
    $id = $st->fetchColumn();
    return $id === false ? null : (int)$id;
}

/** How many tasks a collector still has to finish. */
function open_dispatch_count(int $collectorId): int
{
    $st = db_main()->prepare("SELECT COUNT(*) FROM collector_dispatch WHERE collector_id = ? AND dispatch_status IN ('Assigned', 'In Progress')");
    $st->execute([$collectorId]);
    return (int)$st->fetchColumn();
}

/** A 'busy' collector becomes 'available' again when no task is in progress any more ('off_duty' is never changed). */
function release_collector(int $collectorId): void
{
    db_main()->prepare(
        "UPDATE collectors SET availability = 'available'
         WHERE collector_id = ? AND availability = 'busy'
           AND NOT EXISTS (SELECT 1 FROM collector_dispatch d WHERE d.collector_id = collectors.collector_id AND d.dispatch_status = 'In Progress')"
    )->execute([$collectorId]);
}

/**
 * Send a collector to a report.
 *  - $mode 'auto'   : pick with find_best_collector(); returns false when nobody matches (the report stays Pending)
 *  - $mode 'manual' : use $collectorId chosen by the admin ($adminId is written in the timeline)
 * Returns false when the report is closed, the collector is not active, or the collector already has this report.
 */
function dispatch_report(int $reportId, string $mode = 'auto', ?int $collectorId = null, ?int $adminId = null): bool
{
    $pdo = db_main();
    if ($mode === 'auto') $collectorId = find_best_collector($reportId);
    if (!$collectorId) return false;

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT user_id, status FROM waste_reports WHERE report_id = ? FOR UPDATE');
        $st->execute([$reportId]);
        $report = $st->fetch();
        $st = $pdo->prepare("SELECT name FROM collectors WHERE collector_id = ? AND status = 'active'");
        $st->execute([$collectorId]);
        $name = $st->fetchColumn();
        $st = $pdo->prepare("SELECT collector_id FROM collector_dispatch WHERE report_id = ? AND dispatch_status IN ('Assigned', 'In Progress')");
        $st->execute([$reportId]);
        $previous = (int)$st->fetchColumn();

        if (!$report || $name === false || $previous === $collectorId || in_array($report['status'], ['Completed', 'Rejected'], true)) {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare("UPDATE collector_dispatch SET dispatch_status = 'Reassigned' WHERE report_id = ? AND dispatch_status IN ('Assigned', 'In Progress')")
            ->execute([$reportId]);
        $pdo->prepare('INSERT INTO collector_dispatch (report_id, collector_id, dispatch_mode) VALUES (?, ?, ?)')
            ->execute([$reportId, $collectorId, $mode]);
        $pdo->prepare('UPDATE waste_reports SET collector_id = ? WHERE report_id = ?')->execute([$collectorId, $reportId]);
        if ($mode === 'auto') change_report_status($reportId, 'Assigned', 'system', null, 'Auto-dispatched to ' . $name);
        else                  change_report_status($reportId, 'Assigned', 'admin', $adminId, ($previous ? 'Reassigned to ' : 'Assigned to ') . $name);
        if ($previous) release_collector($previous);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    notify($collectorId, ROLE_COLLECTOR, "New task: report #$reportId was assigned to you.");
    notify((int)$report['user_id'], ROLE_USER, "Report #$reportId was assigned to collector $name.");
    if ($previous) notify($previous, ROLE_COLLECTOR, "Report #$reportId was given to another collector.");
    return true;
}

/**
 * Keep the newest dispatch row in step when the ADMIN changes a report status by hand (admin/report_action.php).
 * Pending or Rejected closes the open task; the other statuses are copied to it.
 */
function sync_dispatch_status(int $reportId): void
{
    $pdo = db_main();
    $st  = $pdo->prepare('SELECT d.dispatch_id, d.collector_id, d.dispatch_status, r.status, r.collector_id AS current_collector
                          FROM collector_dispatch d JOIN waste_reports r ON r.report_id = d.report_id
                          WHERE d.report_id = ? ORDER BY d.dispatch_id DESC LIMIT 1');
    $st->execute([$reportId]);
    $d = $st->fetch();
    if (!$d || !$d['current_collector']) return;

    $wasOpen = in_array($d['dispatch_status'], ['Assigned', 'In Progress'], true);
    $closing = in_array($d['status'], ['Pending', 'Rejected'], true);
    if (!$closing || $wasOpen) {
        $pdo->prepare('UPDATE collector_dispatch SET dispatch_status = ? WHERE dispatch_id = ?')
            ->execute([$closing ? 'Reassigned' : $d['status'], $d['dispatch_id']]);
    }
    if ($d['status'] === 'Pending') {
        $pdo->prepare('UPDATE waste_reports SET collector_id = NULL WHERE report_id = ?')->execute([$reportId]);
    }
    release_collector((int)$d['collector_id']);
    if ($closing && $wasOpen) notify((int)$d['collector_id'], ROLE_COLLECTOR, "Report #$reportId is no longer on your task list.");
}

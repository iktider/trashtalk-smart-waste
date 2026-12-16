<?php
/**
 * includes/report_helper.php  -  REPORT STATUS HELPERS (owner: Member 2)
 * Used by: Member 2 (citizen + admin reports), Member 3 (collector updates).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Change the status of a report AND write a row in report_status_log.
 * ALWAYS use this function to change a status. Never UPDATE waste_reports.status directly.
 *
 * @param string $role   'user' | 'admin' | 'collector' | 'system'  (written at the start of remark)
 * @param int|null $actorId id of the person doing it (null for 'system')
 */
function change_report_status(int $reportId, string $newStatus, string $role, ?int $actorId, string $remark = ''): bool
{
    if (!in_array($newStatus, REPORT_STATUSES, true)) {
        throw new InvalidArgumentException("Unknown status: $newStatus");
    }
    $pdo = db_main();
    $own = !$pdo->inTransaction();        // inside dispatch_report() and task_update.php the caller's transaction is used
    if ($own) $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT status FROM waste_reports WHERE report_id = ? FOR UPDATE');
        $st->execute([$reportId]);
        $old = $st->fetchColumn();
        if ($old === false) { if ($own) $pdo->rollBack(); return false; }

        $pdo->prepare('UPDATE waste_reports SET status = ? WHERE report_id = ?')->execute([$newStatus, $reportId]);
        $pdo->prepare('INSERT INTO report_status_log (report_id, old_status, new_status, changed_by, remark)
                       VALUES (?, ?, ?, ?, ?)')
            ->execute([$reportId, $old, $newStatus, $actorId, '[' . $role . '] ' . $remark]);
        if ($own) $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        if ($own) $pdo->rollBack();
        throw $ex;
    }
}

/** Write the very first log row when a citizen submits a report. */
function log_new_report(int $reportId, int $userId): void
{
    db_main()->prepare('INSERT INTO report_status_log (report_id, old_status, new_status, changed_by, remark)
                        VALUES (?, NULL, ?, ?, ?)')
             ->execute([$reportId, 'Pending', $userId, '[user] Report submitted']);
}

/** Timeline rows for one report (oldest first). */
function get_report_timeline(int $reportId): array
{
    $st = db_main()->prepare('SELECT * FROM report_status_log WHERE report_id = ? ORDER BY changed_at, log_id');
    $st->execute([$reportId]);
    return $st->fetchAll();
}

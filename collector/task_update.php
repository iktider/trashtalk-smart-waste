<?php
/**
 * FILE    : collector/task_update.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : action (POST only)
 * PURPOSE : Collector reports progress: Assigned -> In Progress -> Completed (with a proof photo).
 * TABLES  : collector_dispatch, waste_reports, report_status_log, collectors
 * USES    : report_helper.php, notification_helper.php, dispatch_helper.php
 * STATUS  : DONE (Member 3)
 * Starting a task makes the collector 'busy'; finishing the last started task makes them 'available' again.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);
require_once __DIR__ . '/../includes/report_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';
require_once __DIR__ . '/../includes/dispatch_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST only'); }
csrf_verify();

$me       = current_id();
$reportId = (int)post('report_id');
$new      = post('new_status');
$note     = mb_substr(post('note'), 0, 200);
$from     = ['In Progress' => 'Assigned', 'Completed' => 'In Progress'][$new] ?? null;
$back     = 'collector/task_view.php?id=' . $reportId;
if ($from === null) { flash_set('error', 'Choose a valid status.'); redirect($back); }

$pdo   = db_main();
$proof = null;
try {
    if ($new === 'Completed') {
        $proof = upload_image($_FILES['proof'] ?? [], UPLOAD_PROOF_DIR, 'proof');
        if ($proof === null) throw new RuntimeException('Add a proof photo to complete the task.');
    }

    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT d.dispatch_id, r.user_id
                         FROM collector_dispatch d JOIN waste_reports r ON r.report_id = d.report_id
                         WHERE d.report_id = ? AND d.collector_id = ? AND d.dispatch_status = ? FOR UPDATE');
    $st->execute([$reportId, $me, $from]);
    $task = $st->fetch();
    if (!$task) throw new RuntimeException('This task cannot be changed to ' . $new . '.');

    $pdo->prepare('UPDATE collector_dispatch SET dispatch_status = ?, proof_photo = COALESCE(?, proof_photo) WHERE dispatch_id = ?')
        ->execute([$new, $proof, $task['dispatch_id']]);
    change_report_status($reportId, $new, 'collector', $me, $note !== '' ? $note : ($new === 'Completed' ? 'Cleanup finished, proof photo added' : 'Collector started the task'));
    if ($new === 'In Progress') {
        $pdo->prepare("UPDATE collectors SET availability = 'busy' WHERE collector_id = ?")->execute([$me]);
    } else {
        release_collector($me);
    }
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($proof !== null && is_file(UPLOAD_PROOF_DIR . $proof)) unlink(UPLOAD_PROOF_DIR . $proof);
    if ($ex instanceof PDOException) error_log('Task update: ' . $ex->getMessage());
    // Messages of upload_image() and of the checks above are written for the collector; database errors are not.
    flash_set('error', $ex instanceof RuntimeException && !$ex instanceof PDOException ? $ex->getMessage() : 'Could not save the update. Please try again.');
    redirect($back);
}

notify((int)$task['user_id'], ROLE_USER, "Report #$reportId is now $new.");
foreach ($pdo->query('SELECT admin_id FROM admins')->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
    notify((int)$adminId, ROLE_ADMIN, "Report #$reportId is now $new (collector " . current_name() . ').');
}
flash_set('success', "Report #$reportId is now $new.");
redirect($back);

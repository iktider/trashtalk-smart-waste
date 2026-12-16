<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/report_helper.php';
require_once __DIR__ . '/../includes/notification_helper.php';

require_login(ROLE_COLLECTOR);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

csrf_verify();
$cid = (int)current_id();
$reportId = (int)($_POST['report_id'] ?? 0);
$dispatchId = (int)($_POST['dispatch_id'] ?? 0);
$newStatus = $_POST['new_status'] ?? '';
$remark = trim($_POST['remark'] ?? '');

if ($reportId <= 0 || $dispatchId <= 0 || !in_array($newStatus, ['In Progress', 'Completed'], true) || $remark === '') {
    flash_set('error', 'Please select a valid status and write a progress note.');
    header("Location: task_view.php?id={$reportId}");
    exit;
}

$pdo = db_main();

$chk = $pdo->prepare("
    SELECT r.user_id, r.status
    FROM waste_reports r
    INNER JOIN collector_dispatch cd ON r.report_id = cd.report_id
    WHERE r.report_id = ?
      AND cd.dispatch_id = ?
      AND cd.collector_id = ?
      AND cd.dispatch_status != 'Reassigned'
    LIMIT 1
");
$chk->execute([$reportId, $dispatchId, $cid]);
$rep = $chk->fetch();

if (!$rep) {
    flash_set('error', 'Unauthorized task update.');
    header('Location: dashboard.php');
    exit;
}

$proofFilename = null;
if ($newStatus === 'Completed') {
    if (empty($_FILES['proof_photo']['name'])) {
        flash_set('error', 'Proof-of-cleanup photo is required when marking a task Completed.');
        header("Location: task_view.php?id={$reportId}");
        exit;
    }

    $rf = new ReflectionFunction('upload_image');
    $proofFilename = ($rf->getNumberOfParameters() >= 2)
        ? upload_image($_FILES['proof_photo'], 'proof')
        : upload_image($_FILES['proof_photo']);

    if (!$proofFilename) {
        flash_set('error', 'Invalid image. Please upload a JPG, PNG, or WEBP under 2 MB.');
        header("Location: task_view.php?id={$reportId}");
        exit;
    }
}

$pdo->beginTransaction();
try {
    if ($proofFilename !== null) {
        $pdo->prepare("
            UPDATE collector_dispatch
            SET dispatch_status = ?, proof_photo = ?
            WHERE dispatch_id = ? AND collector_id = ?
        ")->execute([$newStatus, $proofFilename, $dispatchId, $cid]);
    } else {
        $pdo->prepare("
            UPDATE collector_dispatch
            SET dispatch_status = ?
            WHERE dispatch_id = ? AND collector_id = ?
        ")->execute([$newStatus, $dispatchId, $cid]);
    }

    change_report_status($reportId, $newStatus, 'collector', $cid, $remark);
    $pdo->commit();

    if (function_exists('notify')) {
        notify((int)$rep['user_id'], 'user', "Your waste report (#{$reportId}) is now {$newStatus}.");
    }

    flash_set('success', "Task updated to {$newStatus}.");
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('error', 'Failed to update task. Please try again.');
}

header("Location: task_view.php?id={$reportId}");
exit;

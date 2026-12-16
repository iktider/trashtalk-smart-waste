<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $cid = (int)($_POST['collector_id'] ?? 0);
    if ($cid > 0) {
        $pdo = db_main();
        $st = $pdo->prepare("
            UPDATE collectors
            SET status = IF(status = 'active', 'inactive', 'active')
            WHERE collector_id = ?
        ");
        $st->execute([$cid]);
        flash_set('success', 'Collector status updated.');
    }
}

header('Location: collectors.php');
exit;

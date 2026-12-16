<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_COLLECTOR);
$extraCss = ['dispatch.css'];
$cid = (int)current_id();
$pdo = db_main();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name = trim($_POST['name'] ?? '');
    $availability = $_POST['availability'] ?? 'available';
    $newPassword = $_POST['new_password'] ?? '';

    if (!in_array($availability, ['available', 'busy', 'off_duty'], true)) {
        $availability = 'available';
    }

    if ($name === '') {
        $errors[] = "Name cannot be empty.";
    }
    if ($newPassword !== '' && strlen($newPassword) < 6) {
        $errors[] = "New password must be at least 6 characters.";
    }

    if (empty($errors)) {
        if ($newPassword !== '') {
            $hash = hash_password($newPassword);
            $st = $pdo->prepare("
                UPDATE collectors
                SET name = ?, availability = ?, password_hash = ?
                WHERE collector_id = ?
            ");
            $st->execute([$name, $availability, $hash, $cid]);
        } else {
            $st = $pdo->prepare("
                UPDATE collectors
                SET name = ?, availability = ?
                WHERE collector_id = ?
            ");
            $st->execute([$name, $availability, $cid]);
        }
        flash_set('success', 'Collector profile updated.');
        header('Location: profile.php');
        exit;
    }
}

$st = $pdo->prepare("
    SELECT c.name, c.phone, c.vehicle_type, c.availability, c.status, a.area_name
    FROM collectors c
    LEFT JOIN areas a ON c.area_id = a.area_id
    WHERE c.collector_id = ?
    LIMIT 1
");
$st->execute([$cid]);
$me = $st->fetch();

if (!$me) {
    die("Collector account not found.");
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <div class="page-head">
        <h2>Collector Profile</h2>
        <a href="dashboard.php" class="btn">Back to Tasks</a>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e((string)$err) ?></div>
    <?php endforeach; ?>

    <div class="card">
        <p><strong>Phone (Login ID):</strong> <?= e((string)$me['phone']) ?></p>
        <p><strong>Assigned Area:</strong> <?= e((string)($me['area_name'] ?? 'Unassigned')) ?></p>
        <p><strong>Vehicle Type:</strong> <?= e((string)($me['vehicle_type'] ?? '—')) ?></p>
        <p><strong>Account Status:</strong> <?= e(ucfirst((string)$me['status'])) ?></p>
    </div>

    <form method="POST" class="card-form">
        <?= csrf_field() ?>

        <label>Full Name</label>
        <input type="text" name="name" value="<?= e((string)$me['name']) ?>" required>

        <label>Availability</label>
        <select name="availability" required>
            <?php foreach (['available' => 'Available', 'busy' => 'Busy', 'off_duty' => 'Off Duty'] as $val => $lbl): ?>
                <option value="<?= e($val) ?>" <?= (string)$me['availability'] === $val ? 'selected' : '' ?>>
                    <?= e($lbl) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>New Password (Leave blank to keep current)</label>
        <input type="password" name="new_password" minlength="6">

        <button type="submit" class="btn btn-primary">Save Profile</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

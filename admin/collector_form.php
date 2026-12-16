<?php
// OWNER: Member 3
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(ROLE_ADMIN);
$extraCss = ['dispatch.css'];

$pdo = db_main();
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$collector = [
    'name' => '',
    'phone' => '',
    'area_id' => 0,
    'vehicle_type' => '',
    'availability' => 'available',
    'status' => 'active'
];
$selectedTypes = [];

if ($editId > 0) {
    $st = $pdo->prepare("SELECT * FROM collectors WHERE collector_id = ? LIMIT 1");
    $st->execute([$editId]);
    $found = $st->fetch();
    if ($found) {
        $collector = $found;
        $tSt = $pdo->prepare("SELECT type_id FROM collector_waste_types WHERE collector_id = ?");
        $tSt->execute([$editId]);
        $selectedTypes = array_map('intval', $tSt->fetchAll(PDO::FETCH_COLUMN));
    } else {
        $editId = 0;
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $areaId = (int)($_POST['area_id'] ?? 0);
    $vehicleType = trim($_POST['vehicle_type'] ?? '');
    $availability = $_POST['availability'] ?? 'available';
    $password = $_POST['password'] ?? '';
    $wasteTypes = array_values(array_unique(array_map('intval', $_POST['waste_types'] ?? [])));

    if (!in_array($availability, ['available', 'busy', 'off_duty'], true)) {
        $availability = 'available';
    }

    if ($name === '' || $phone === '' || $areaId <= 0) {
        $errors[] = "Name, phone, and area are required.";
    }
    if ($editId === 0 && strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters for a new collector.";
    }
    if ($password !== '' && strlen($password) < 6) {
        $errors[] = "New password must be at least 6 characters.";
    }
    if (empty($wasteTypes)) {
        $errors[] = "Please select at least one waste type.";
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $vehicleVal = $vehicleType !== '' ? $vehicleType : null;

            if ($editId > 0) {
                if ($password !== '') {
                    $hash = hash_password($password);
                    $pdo->prepare("
                        UPDATE collectors
                        SET name = ?, phone = ?, area_id = ?, vehicle_type = ?, availability = ?, password_hash = ?
                        WHERE collector_id = ?
                    ")->execute([$name, $phone, $areaId, $vehicleVal, $availability, $hash, $editId]);
                } else {
                    $pdo->prepare("
                        UPDATE collectors
                        SET name = ?, phone = ?, area_id = ?, vehicle_type = ?, availability = ?
                        WHERE collector_id = ?
                    ")->execute([$name, $phone, $areaId, $vehicleVal, $availability, $editId]);
                }
                $cid = $editId;
            } else {
                $hash = hash_password($password);
                $pdo->prepare("
                    INSERT INTO collectors (name, phone, area_id, vehicle_type, availability, password_hash, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'active')
                ")->execute([$name, $phone, $areaId, $vehicleVal, $availability, $hash]);
                $cid = (int)$pdo->lastInsertId();
            }

            $pdo->prepare("DELETE FROM collector_waste_types WHERE collector_id = ?")->execute([$cid]);
            $insType = $pdo->prepare("INSERT INTO collector_waste_types (collector_id, type_id) VALUES (?, ?)");
            foreach ($wasteTypes as $tid) {
                $insType->execute([$cid, $tid]);
            }

            $pdo->commit();
            flash_set('success', $editId > 0 ? 'Collector updated successfully.' : 'Collector added successfully.');
            header('Location: collectors.php');
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Could not save collector. Phone number may already be in use.";
        }
    }

    $collector['name'] = $name;
    $collector['phone'] = $phone;
    $collector['area_id'] = $areaId;
    $collector['vehicle_type'] = $vehicleType;
    $collector['availability'] = $availability;
    $selectedTypes = $wasteTypes;
}

$areas = $pdo->query("SELECT area_id, area_name FROM areas ORDER BY area_name ASC")->fetchAll();
$types = $pdo->query("SELECT type_id, type_name FROM waste_types ORDER BY type_name ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container dispatch-wrap">
    <h2><?= $editId > 0 ? 'Edit Collector #' . e((string)$editId) : 'Add New Collector' ?></h2>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><?= e((string)$err) ?></div>
    <?php endforeach; ?>

    <form method="POST" class="card-form">
        <?= csrf_field() ?>

        <label>Full Name</label>
        <input type="text" name="name" value="<?= e((string)$collector['name']) ?>" required>

        <label>Phone Number (Unique Login ID)</label>
        <input type="text" name="phone" value="<?= e((string)$collector['phone']) ?>" required>

        <label>Assigned Area</label>
        <select name="area_id" required>
            <option value="">-- Select Area --</option>
            <?php foreach ($areas as $a): ?>
                <option value="<?= (int)$a['area_id'] ?>" <?= (int)$collector['area_id'] === (int)$a['area_id'] ? 'selected' : '' ?>>
                    <?= e((string)$a['area_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Vehicle Type (Optional)</label>
        <input type="text" name="vehicle_type" value="<?= e((string)($collector['vehicle_type'] ?? '')) ?>" placeholder="e.g., Van, Rickshaw, Truck">

        <label>Availability</label>
        <select name="availability" required>
            <?php foreach (['available' => 'Available', 'busy' => 'Busy', 'off_duty' => 'Off Duty'] as $val => $lbl): ?>
                <option value="<?= e($val) ?>" <?= (string)$collector['availability'] === $val ? 'selected' : '' ?>>
                    <?= e($lbl) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Password <?= $editId > 0 ? '(Leave blank to keep current)' : '' ?></label>
        <input type="password" name="password" <?= $editId === 0 ? 'required' : '' ?> minlength="6">

        <label>Handled Waste Types</label>
        <div class="checkbox-grid">
            <?php foreach ($types as $t): ?>
                <label class="chk-item">
                    <input type="checkbox" name="waste_types[]" value="<?= (int)$t['type_id'] ?>"
                        <?= in_array((int)$t['type_id'], $selectedTypes, true) ? 'checked' : '' ?>>
                    <?= e((string)$t['type_name']) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn-primary">Save Collector</button>
        <a href="collectors.php" class="btn">Cancel</a>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * FILE    : collector/profile.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : page
 * PURPOSE : Collector edits own vehicle type, availability and password.
 * TABLES  : collectors (+ read-only: areas, collector_waste_types, waste_types)
 * USES    : auth.php check_password() / hash_password(), functions.php validate_new_password()
 * STATUS  : DONE (Member 3)
 * Name, phone, area and waste types are changed by the admin (admin/collector_form.php).
 * 5 wrong current passwords lock the password form for 60 seconds (same rule as citizen/profile.php).
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);

const PW_MAX_TRIES    = 5;
const PW_LOCK_SECONDS = 60;

$pdo = db_main();
$me  = current_id();
$availabilities = ['available' => 'Available', 'busy' => 'Busy', 'off_duty' => 'Off duty'];

$st = $pdo->prepare('SELECT c.name, c.phone, c.vehicle_type, c.availability, c.password_hash, a.area_name
                     FROM collectors c JOIN areas a ON a.area_id = c.area_id WHERE c.collector_id = ?');
$st->execute([$me]);
$collector = $st->fetch();
$st = $pdo->prepare('SELECT t.type_name FROM collector_waste_types w JOIN waste_types t ON t.type_id = w.type_id
                     WHERE w.collector_id = ? ORDER BY t.type_name');
$st->execute([$me]);
$types = $st->fetchAll(PDO::FETCH_COLUMN);

$detailErrors = [];
$passErrors   = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (post('action') === 'details') {
        $collector['vehicle_type'] = post('vehicle_type');
        $collector['availability'] = post('availability');
        if (mb_strlen($collector['vehicle_type']) > 50)            $detailErrors[] = 'Vehicle type can have at most 50 characters.';
        if (!isset($availabilities[$collector['availability']]))   $detailErrors[] = 'Choose a valid availability.';
        if (!$detailErrors) {
            $pdo->prepare('UPDATE collectors SET vehicle_type = ?, availability = ? WHERE collector_id = ?')
                ->execute([$collector['vehicle_type'] ?: null, $collector['availability'], $me]);
            flash_set('success', 'Your details were saved.');
            redirect('collector/profile.php');
        }
    }
    if (post('action') === 'password') {
        $current  = (string)($_POST['current'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $waitLeft = (int)($_SESSION['pw_lock_until'] ?? 0) - time();
        if ($waitLeft > 0) {
            $passErrors[] = "Too many wrong attempts. Please wait $waitLeft seconds.";
        } elseif (!check_password($current, $collector['password_hash'])) {
            $passErrors[] = 'Your current password is wrong.';
            $_SESSION['pw_fail'] = (int)($_SESSION['pw_fail'] ?? 0) + 1;
            if ($_SESSION['pw_fail'] >= PW_MAX_TRIES) {
                $_SESSION['pw_fail']       = 0;
                $_SESSION['pw_lock_until'] = time() + PW_LOCK_SECONDS;
            }
        } else {
            $passErrors = validate_new_password($password, (string)($_POST['confirm'] ?? ''));
            if (!$passErrors && $password === $current) $passErrors[] = 'The new password must be different from the current one.';
            if (!$passErrors) {
                $pdo->prepare('UPDATE collectors SET password_hash = ? WHERE collector_id = ?')->execute([hash_password($password), $me]);
                unset($_SESSION['pw_fail'], $_SESSION['pw_lock_until']);
                session_regenerate_id(true);
                flash_set('success', 'Your password was changed.');
                redirect('collector/profile.php');
            }
        }
    }
}

$pageTitle = 'Collector Profile';
$extraCss  = ['dispatch.css'];
$extraJs   = ['validation.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>My profile</h1></div>

<div class="kv">
  <div><small>Name</small><?= e($collector['name']) ?></div>
  <div><small>Phone (login)</small><?= e($collector['phone']) ?></div>
  <div><small>Area</small><?= e($collector['area_name']) ?></div>
  <div><small>Waste types</small><span class="waste-list"><?php foreach ($types as $type): ?><?= waste_mark($type) ?><?php endforeach; ?></span></div>
</div>

<div class="grid">
  <form method="post" class="card" action="<?= e(url('collector/profile.php')) ?>">
    <h2>Vehicle and availability</h2>
    <?php foreach ($detailErrors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="details">
    <label for="vehicle_type">Vehicle type</label>
    <input id="vehicle_type" name="vehicle_type" type="text" maxlength="50" value="<?= e($collector['vehicle_type']) ?>">
    <label for="availability">Availability</label>
    <select id="availability" name="availability">
      <?php foreach ($availabilities as $value => $label): ?><option value="<?= e($value) ?>"<?= $collector['availability'] === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <div class="form-foot"><button class="btn" type="submit">Save details</button></div>
  </form>

  <form method="post" class="card needs-validation" novalidate action="<?= e(url('collector/profile.php')) ?>">
    <h2>Change password</h2>
    <?php foreach ($passErrors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="password">
    <label for="current">Current password</label>
    <input id="current" name="current" type="password" autocomplete="current-password" required>
    <label for="password">New password</label>
    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
    <span class="hint">At least 8 characters, with a letter and a number.</span>
    <label for="confirm">Confirm new password</label>
    <input id="confirm" name="confirm" type="password" data-match="#password" autocomplete="new-password" required>
    <div class="form-foot"><button class="btn" type="submit">Change password</button></div>
  </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

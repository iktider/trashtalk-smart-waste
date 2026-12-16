<?php
/**
 * FILE    : admin/collector_form.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Create or edit a collector account.   ?id=... edits, no id creates.
 * TABLES  : collectors, collector_waste_types (+ read-only: areas, waste_types)
 * USES    : auth.php hash_password(), functions.php validate_new_password()
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/dispatch_helper.php';

$pdo   = db_main();
$id    = (int)get('id');
$areas = $pdo->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$types = $pdo->query('SELECT type_id, type_name FROM waste_types ORDER BY type_name')->fetchAll(PDO::FETCH_KEY_PAIR);

$form   = ['name' => '', 'phone' => '', 'area_id' => 0, 'vehicle_type' => '', 'status' => 'active'];
$chosen = [];
if ($id > 0) {
    $st = $pdo->prepare('SELECT name, phone, area_id, vehicle_type, status FROM collectors WHERE collector_id = ?');
    $st->execute([$id]);
    $form = $st->fetch();
    if (!$form) { flash_set('error', 'That collector does not exist.'); redirect('admin/collectors.php'); }
    $st = $pdo->prepare('SELECT type_id FROM collector_waste_types WHERE collector_id = ?');
    $st->execute([$id]);
    $chosen = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $wasActive = $id > 0 && $form['status'] === 'active';
    $form = ['name' => post('name'), 'phone' => post('phone'), 'area_id' => (int)post('area_id'), 'vehicle_type' => post('vehicle_type'),
             'status' => post('status') === 'inactive' ? 'inactive' : 'active'];
    $chosen   = array_values(array_intersect(array_map('intval', (array)($_POST['types'] ?? [])), array_keys($types)));
    $password = (string)($_POST['password'] ?? '');

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) $errors[] = 'Name must be between 2 and 100 characters.';
    if (!preg_match('/^\+?[0-9]{7,15}$/', $form['phone']))              $errors[] = 'Enter the phone number with digits only, for example 01712345678.';
    if (!isset($areas[$form['area_id']]))                               $errors[] = 'Choose an area.';
    if (mb_strlen($form['vehicle_type']) > 50)                          $errors[] = 'Vehicle type can have at most 50 characters.';
    if (!$chosen)                                                       $errors[] = 'Choose at least one waste type.';
    if ($id === 0 || $password !== '')                                  $errors = array_merge($errors, validate_new_password($password, $password));
    if ($wasActive && $form['status'] === 'inactive' && open_dispatch_count($id) > 0) {
        $errors[] = 'This collector still has open tasks. Assign them to another collector first.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE collectors SET name = ?, phone = ?, area_id = ?, vehicle_type = ?, status = ? WHERE collector_id = ?')
                    ->execute([$form['name'], $form['phone'], $form['area_id'], $form['vehicle_type'] ?: null, $form['status'], $id]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE collectors SET password_hash = ? WHERE collector_id = ?')->execute([hash_password($password), $id]);
                }
                $collectorId = $id;
            } else {
                $pdo->prepare('INSERT INTO collectors (name, phone, area_id, vehicle_type, status, password_hash) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$form['name'], $form['phone'], $form['area_id'], $form['vehicle_type'] ?: null, $form['status'], hash_password($password)]);
                $collectorId = (int)$pdo->lastInsertId();
            }
            $pdo->prepare('DELETE FROM collector_waste_types WHERE collector_id = ?')->execute([$collectorId]);
            $add = $pdo->prepare('INSERT INTO collector_waste_types (collector_id, type_id) VALUES (?, ?)');
            foreach ($chosen as $typeId) $add->execute([$collectorId, $typeId]);
            $pdo->commit();
            flash_set('success', 'Collector "' . $form['name'] . '" saved.');
            redirect('admin/collectors.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getCode() === '23000' ? 'Another collector already uses this phone number.' : 'Could not save the collector. Please try again.';
        }
    }
}

$pageTitle = $id > 0 ? 'Edit Collector' : 'Add Collector';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= $id > 0 ? 'Edit collector' : 'Add collector' ?></h1></div>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card form-narrow" action="<?= e(url('admin/collector_form.php' . ($id > 0 ? '?id=' . $id : ''))) ?>">
  <?= csrf_field() ?>
  <div class="form-cols">
    <div><label for="name">Full name</label><input id="name" name="name" type="text" maxlength="100" required value="<?= e($form['name']) ?>"></div>
    <div><label for="phone">Phone (used to log in)</label><input id="phone" name="phone" type="tel" maxlength="16" required value="<?= e($form['phone']) ?>" placeholder="01712345678"></div>
    <div><label for="area_id">Area</label>
      <select id="area_id" name="area_id" required><option value="">Choose an area</option>
        <?php foreach ($areas as $aid => $aname): ?><option value="<?= (int)$aid ?>"<?= (int)$form['area_id'] === (int)$aid ? ' selected' : '' ?>><?= e($aname) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="vehicle_type">Vehicle type</label><input id="vehicle_type" name="vehicle_type" type="text" maxlength="50" value="<?= e($form['vehicle_type']) ?>" placeholder="Pickup van"></div>
    <div><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password"<?= $id > 0 ? '' : ' required' ?>>
      <span class="hint"><?= $id > 0 ? 'Leave empty to keep the current password.' : 'At least 8 characters, with a letter and a number.' ?></span></div>
    <div><label for="status">Account</label>
      <select id="status" name="status">
        <option value="active">Active</option>
        <option value="inactive"<?= $form['status'] === 'inactive' ? ' selected' : '' ?>>Inactive</option>
      </select></div>
  </div>
  <fieldset class="type-picker">
    <legend>Waste types this collector handles</legend>
    <?php foreach ($types as $tid => $tname): ?>
      <label><input type="checkbox" name="types[]" value="<?= (int)$tid ?>"<?= in_array((int)$tid, $chosen, true) ? ' checked' : '' ?>><?= waste_mark($tname) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <div class="form-foot">
    <button class="btn" type="submit">Save collector</button>
    <a class="btn btn-secondary" href="<?= e(url('admin/collectors.php')) ?>">Cancel</a>
  </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

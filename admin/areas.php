<?php
/**
 * FILE    : admin/areas.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Add, rename and delete city areas (the list used by report forms, collectors, events, schedules).
 * TABLES  : areas (+ read-only usage counts from waste_reports, collectors,
 *           trashtalk_engage.cleanup_events, trashtalk_engage.collection_schedules)
 * USES    : includes/auth.php, includes/functions.php
 * STATUS  : DONE (Member 1)
 *
 * An area that is already used anywhere cannot be deleted (it would break old reports, events or schedules).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login(ROLE_ADMIN);

$pdo = db_main();

/** Returns an error text, or '' when the name is fine. */
function area_name_error(string $name): string
{
    $len = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
    return ($len < 2 || $len > 100) ? 'Area name must be between 2 and 100 characters.' : '';
}

/** How many rows use this area, per table. */
function area_usage(PDO $pdo, int $id): array
{
    $count = function (string $sql) use ($pdo, $id): int {
        $st = $pdo->prepare($sql);
        $st->execute([$id]);
        return (int)$st->fetchColumn();
    };
    return [
        'reports'    => $count('SELECT COUNT(*) FROM waste_reports WHERE area_id = ?'),
        'collectors' => $count('SELECT COUNT(*) FROM collectors WHERE area_id = ?'),
        'events'     => $count('SELECT COUNT(*) FROM trashtalk_engage.cleanup_events WHERE area_id = ?'),
        'schedules'  => $count('SELECT COUNT(*) FROM trashtalk_engage.collection_schedules WHERE area_id = ?'),
    ];
}

/* ---------------- handle the three actions: add, update, delete ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    $id     = (int)post('area_id');
    $name   = post('area_name');

    try {
        if ($action === 'add') {
            if ($err = area_name_error($name)) {
                flash_set('error', $err);
            } else {
                $pdo->prepare('INSERT INTO areas (area_name) VALUES (?)')->execute([$name]);
                flash_set('success', 'Area "' . $name . '" added.');
            }
        } elseif ($action === 'update') {
            if ($err = area_name_error($name)) {
                flash_set('error', $err);
                redirect('admin/areas.php?edit=' . $id);
            }
            $pdo->prepare('UPDATE areas SET area_name = ? WHERE area_id = ?')->execute([$name, $id]);
            flash_set('success', 'Area renamed to "' . $name . '".');
        } elseif ($action === 'delete') {
            $st = $pdo->prepare('SELECT area_name FROM areas WHERE area_id = ?');
            $st->execute([$id]);
            $existing = $st->fetchColumn();
            if ($existing === false) {
                flash_set('error', 'That area no longer exists.');
            } elseif (array_sum(area_usage($pdo, $id)) > 0) {
                flash_set('error', 'Cannot delete "' . $existing . '" because it is already used by reports, collectors, events or schedules.');
            } else {
                $pdo->prepare('DELETE FROM areas WHERE area_id = ?')->execute([$id]);
                flash_set('success', 'Area "' . $existing . '" deleted.');
            }
        }
    } catch (PDOException $ex) {
        flash_set('error', $ex->getCode() === '23000'
            ? 'An area with this name already exists (or it is still in use).'
            : 'Something went wrong. Please try again.');
    }
    redirect('admin/areas.php');
}

/* ---------------- list ---------------- */
$areas = $pdo->query(
    'SELECT a.area_id, a.area_name,
            (SELECT COUNT(*) FROM waste_reports r WHERE r.area_id = a.area_id) AS reports,
            (SELECT COUNT(*) FROM collectors c WHERE c.area_id = a.area_id) AS collectors,
            (SELECT COUNT(*) FROM trashtalk_engage.cleanup_events e WHERE e.area_id = a.area_id) AS events,
            (SELECT COUNT(*) FROM trashtalk_engage.collection_schedules s WHERE s.area_id = a.area_id) AS schedules
     FROM areas a ORDER BY a.area_name'
)->fetchAll();
$editId = (int)get('edit');

$pageTitle = 'Manage Areas';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <h1>Areas</h1>
  <span class="muted"><?= count($areas) ?> area<?= count($areas) === 1 ? '' : 's' ?></span>
</div>

<div class="card">
  <h3>Add a new area</h3>
  <form method="post" action="<?= e(url('admin/areas.php')) ?>" class="form-inline needs-validation" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div>
      <label for="area_name">Area name</label>
      <input id="area_name" name="area_name" type="text" maxlength="100" placeholder="e.g. Banani" required>
    </div>
    <button class="btn" type="submit">Add area</button>
  </form>
</div>

<div class="card table-wrap">
  <?php if (!$areas): ?>
    <p class="muted">No areas yet. Add the first one above.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>#</th><th>Area</th><th>Used by</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($areas as $a): $used = $a['reports'] + $a['collectors'] + $a['events'] + $a['schedules']; ?>
      <tr>
        <td><?= (int)$a['area_id'] ?></td>
        <?php if ($editId === (int)$a['area_id']): ?>
          <td colspan="2">
            <form method="post" action="<?= e(url('admin/areas.php')) ?>" class="form-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="area_id" value="<?= (int)$a['area_id'] ?>">
              <div><input name="area_name" type="text" maxlength="100" value="<?= e($a['area_name']) ?>" required autofocus></div>
              <button class="btn btn-sm" type="submit">Save</button>
              <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/areas.php')) ?>">Cancel</a>
            </form>
          </td>
          <td></td>
        <?php else: ?>
          <td><strong><?= e($a['area_name']) ?></strong></td>
          <td>
            <span class="count-pill<?= $a['reports'] ? '' : ' zero' ?>"><?= (int)$a['reports'] ?> reports</span>
            <span class="count-pill<?= $a['collectors'] ? '' : ' zero' ?>"><?= (int)$a['collectors'] ?> collectors</span>
            <span class="count-pill<?= $a['events'] ? '' : ' zero' ?>"><?= (int)$a['events'] ?> events</span>
            <span class="count-pill<?= $a['schedules'] ? '' : ' zero' ?>"><?= (int)$a['schedules'] ?> schedules</span>
          </td>
          <td>
            <div class="row-actions">
              <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/areas.php?edit=' . (int)$a['area_id'])) ?>">Rename</a>
              <?php if ($used === 0): ?>
                <form method="post" action="<?= e(url('admin/areas.php')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="area_id" value="<?= (int)$a['area_id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete the area &quot;<?= e($a['area_name']) ?>&quot;?">Delete</button>
                </form>
              <?php else: ?>
                <span class="muted" title="Used by other data, so it cannot be deleted">In use</span>
              <?php endif; ?>
            </div>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php
$extraJs = ['validation.js'];
require_once __DIR__ . '/../includes/footer.php';

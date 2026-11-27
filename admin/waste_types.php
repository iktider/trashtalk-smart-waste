<?php
/**
 * FILE    : admin/waste_types.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Add, edit and delete waste types (Plastic, Degradable, Recyclable ...).
 *           Report forms, collector dispatch and schedules all read this list.
 * TABLES  : waste_types (+ read-only usage counts from waste_reports, collector_waste_types,
 *           trashtalk_engage.collection_schedules)
 * USES    : includes/auth.php, includes/functions.php
 * STATUS  : DONE (Member 1)
 *
 * A waste type that is already used anywhere cannot be deleted.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login(ROLE_ADMIN);

$pdo = db_main();

function str_length(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
}
/** Returns an error text, or '' when the values are fine. */
function waste_type_error(string $name, string $note): string
{
    if (str_length($name) < 2 || str_length($name) > 50) return 'Waste type name must be between 2 and 50 characters.';
    if (str_length($note) > 255)                         return 'The handling note can have at most 255 characters.';
    return '';
}

/** How many rows use this waste type, per table. */
function type_usage(PDO $pdo, int $id): array
{
    $count = function (string $sql) use ($pdo, $id): int {
        $st = $pdo->prepare($sql);
        $st->execute([$id]);
        return (int)$st->fetchColumn();
    };
    return [
        'reports'    => $count('SELECT COUNT(*) FROM waste_reports WHERE type_id = ?'),
        'collectors' => $count('SELECT COUNT(*) FROM collector_waste_types WHERE type_id = ?'),
        'schedules'  => $count('SELECT COUNT(*) FROM trashtalk_engage.collection_schedules WHERE waste_type_id = ?'),
    ];
}

/* ---------------- handle the three actions: add, update, delete ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    $id     = (int)post('type_id');
    $name   = post('type_name');
    $note   = post('handling_note');

    try {
        if ($action === 'add') {
            if ($err = waste_type_error($name, $note)) {
                flash_set('error', $err);
            } else {
                $pdo->prepare('INSERT INTO waste_types (type_name, handling_note) VALUES (?, ?)')
                    ->execute([$name, $note === '' ? null : $note]);
                flash_set('success', 'Waste type "' . $name . '" added.');
            }
        } elseif ($action === 'update') {
            if ($err = waste_type_error($name, $note)) {
                flash_set('error', $err);
                redirect('admin/waste_types.php?edit=' . $id);
            }
            $pdo->prepare('UPDATE waste_types SET type_name = ?, handling_note = ? WHERE type_id = ?')
                ->execute([$name, $note === '' ? null : $note, $id]);
            flash_set('success', 'Waste type "' . $name . '" saved.');
        } elseif ($action === 'delete') {
            $st = $pdo->prepare('SELECT type_name FROM waste_types WHERE type_id = ?');
            $st->execute([$id]);
            $existing = $st->fetchColumn();
            if ($existing === false) {
                flash_set('error', 'That waste type no longer exists.');
            } elseif (array_sum(type_usage($pdo, $id)) > 0) {
                flash_set('error', 'Cannot delete "' . $existing . '" because it is already used by reports, collectors or schedules.');
            } else {
                $pdo->prepare('DELETE FROM waste_types WHERE type_id = ?')->execute([$id]);
                flash_set('success', 'Waste type "' . $existing . '" deleted.');
            }
        }
    } catch (PDOException $ex) {
        flash_set('error', $ex->getCode() === '23000'
            ? 'A waste type with this name already exists (or it is still in use).'
            : 'Something went wrong. Please try again.');
    }
    redirect('admin/waste_types.php');
}

/* ---------------- list ---------------- */
$types = $pdo->query(
    'SELECT t.type_id, t.type_name, t.handling_note,
            (SELECT COUNT(*) FROM waste_reports r WHERE r.type_id = t.type_id) AS reports,
            (SELECT COUNT(*) FROM collector_waste_types c WHERE c.type_id = t.type_id) AS collectors,
            (SELECT COUNT(*) FROM trashtalk_engage.collection_schedules s WHERE s.waste_type_id = t.type_id) AS schedules
     FROM waste_types t ORDER BY t.type_name'
)->fetchAll();
$editId = (int)get('edit');

$pageTitle = 'Manage Waste Types';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <h1>Waste types</h1>
  <span class="muted"><?= count($types) ?> type<?= count($types) === 1 ? '' : 's' ?></span>
</div>

<div class="card">
  <h3>Add a new waste type</h3>
  <form method="post" action="<?= e(url('admin/waste_types.php')) ?>" class="form-inline needs-validation" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div>
      <label for="type_name">Name</label>
      <input id="type_name" name="type_name" type="text" maxlength="50" placeholder="e.g. Metal" required>
    </div>
    <div>
      <label for="handling_note">Handling note (optional)</label>
      <input id="handling_note" name="handling_note" type="text" maxlength="255" placeholder="How the collector should handle it">
    </div>
    <button class="btn" type="submit">Add waste type</button>
  </form>
</div>

<div class="card table-wrap">
  <?php if (!$types): ?>
    <p class="muted">No waste types yet. Add the first one above.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>#</th><th>Waste type</th><th>Handling note</th><th>Used by</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($types as $t): $used = $t['reports'] + $t['collectors'] + $t['schedules']; ?>
      <tr>
        <td><?= (int)$t['type_id'] ?></td>
        <?php if ($editId === (int)$t['type_id']): ?>
          <td colspan="4">
            <form method="post" action="<?= e(url('admin/waste_types.php')) ?>" class="form-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="type_id" value="<?= (int)$t['type_id'] ?>">
              <div><input name="type_name" type="text" maxlength="50" value="<?= e($t['type_name']) ?>" required autofocus></div>
              <div><input name="handling_note" type="text" maxlength="255" value="<?= e($t['handling_note']) ?>" placeholder="Handling note"></div>
              <button class="btn btn-sm" type="submit">Save</button>
              <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/waste_types.php')) ?>">Cancel</a>
            </form>
          </td>
        <?php else: ?>
          <td><strong><?= e($t['type_name']) ?></strong></td>
          <td class="muted"><?= e($t['handling_note'] ?? '-') ?></td>
          <td>
            <span class="count-pill<?= $t['reports'] ? '' : ' zero' ?>"><?= (int)$t['reports'] ?> reports</span>
            <span class="count-pill<?= $t['collectors'] ? '' : ' zero' ?>"><?= (int)$t['collectors'] ?> collectors</span>
            <span class="count-pill<?= $t['schedules'] ? '' : ' zero' ?>"><?= (int)$t['schedules'] ?> schedules</span>
          </td>
          <td>
            <div class="row-actions">
              <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/waste_types.php?edit=' . (int)$t['type_id'])) ?>">Edit</a>
              <?php if ($used === 0): ?>
                <form method="post" action="<?= e(url('admin/waste_types.php')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="type_id" value="<?= (int)$t['type_id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete the waste type &quot;<?= e($t['type_name']) ?>&quot;?">Delete</button>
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

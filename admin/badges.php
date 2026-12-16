<?php
/**
 * FILE    : admin/badges.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manages badge definitions.   ?edit=ID loads one badge into the form.
 * TABLES  : badges (+ read-only: user_badges)
 * USES    : rewards_helper.php EVENT_BADGE
 * STATUS  : DONE (Member 4)
 * The "Event Volunteer" badge is given by its name after a clean-up event, so it keeps its name and stays.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/rewards_helper.php';

$pdo    = db_engage();
$editId = (int)get('edit');
$form   = ['badge_name' => '', 'criteria' => '', 'points_required' => ''];
if ($editId > 0) {
    $st = $pdo->prepare('SELECT badge_name, criteria, points_required FROM badges WHERE badge_id = ?');
    $st->execute([$editId]);
    $row = $st->fetch();
    if (!$row) { flash_set('error', 'That badge does not exist.'); redirect('admin/badges.php'); }
    $form = $row;
}
$isEventBadge = $editId > 0 && $form['badge_name'] === EVENT_BADGE;

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (post('action') === 'delete') {
        $st = $pdo->prepare('DELETE FROM badges WHERE badge_id = ? AND badge_name <> ?');
        $st->execute([(int)post('badge_id'), EVENT_BADGE]);
        flash_set($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Badge deleted.' : 'This badge cannot be deleted.');
        redirect('admin/badges.php');
    }

    $form = ['badge_name' => $isEventBadge ? EVENT_BADGE : post('badge_name'), 'criteria' => post('criteria'), 'points_required' => $isEventBadge ? '0' : post('points_required')];
    if (mb_strlen($form['badge_name']) < 2 || mb_strlen($form['badge_name']) > 50) $errors[] = 'Badge name must be between 2 and 50 characters.';
    if (mb_strlen($form['criteria']) > 255)                                        $errors[] = 'Criteria can have at most 255 characters.';
    if (!$isEventBadge && (!ctype_digit($form['points_required']) || (int)$form['points_required'] < 1 || (int)$form['points_required'] > 1000000)) {
        $errors[] = 'Points required must be a whole number of 1 or more.';
    }
    if (!$errors) {
        $values = [$form['badge_name'], $form['criteria'] ?: null, (int)$form['points_required']];
        try {
            if ($editId > 0) {
                $values[] = $editId;
                $pdo->prepare('UPDATE badges SET badge_name = ?, criteria = ?, points_required = ? WHERE badge_id = ?')->execute($values);
            } else {
                $pdo->prepare('INSERT INTO badges (badge_name, criteria, points_required) VALUES (?, ?, ?)')->execute($values);
            }
            flash_set('success', 'Badge "' . $form['badge_name'] . '" saved.');
            redirect('admin/badges.php');
        } catch (PDOException $ex) {
            $errors[] = $ex->getCode() === '23000' ? 'A badge with this name already exists.' : 'Could not save the badge. Please try again.';
        }
    }
}

$badges = $pdo->query('SELECT b.*, (SELECT COUNT(*) FROM user_badges ub WHERE ub.badge_id = b.badge_id) AS earned
                       FROM badges b ORDER BY b.points_required = 0, b.points_required, b.badge_name')->fetchAll();

$pageTitle = 'Manage Badges';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Badges</h1><p>Citizens get a badge the next time they earn points and reach its number.</p></div></div>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card" action="<?= e(url('admin/badges.php' . ($editId > 0 ? '?edit=' . $editId : ''))) ?>">
  <h2><?= $editId > 0 ? 'Edit badge' : 'Add a badge' ?></h2>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <div class="form-inline">
    <div><label for="badge_name">Name</label><input id="badge_name" name="badge_name" type="text" maxlength="50" required value="<?= e($form['badge_name']) ?>"<?= $isEventBadge ? ' disabled' : '' ?>></div>
    <div class="grow"><label for="criteria">Criteria</label><input id="criteria" name="criteria" type="text" maxlength="255" value="<?= e($form['criteria']) ?>" placeholder="Reach 250 points"></div>
    <div><label for="points_required">Points required</label><input id="points_required" name="points_required" type="number" min="1" max="1000000" required value="<?= e($form['points_required']) ?>"<?= $isEventBadge ? ' disabled' : '' ?>></div>
    <button class="btn" type="submit"><?= $editId > 0 ? 'Save changes' : 'Add badge' ?></button>
    <?php if ($editId > 0): ?><a class="btn btn-secondary" href="<?= e(url('admin/badges.php')) ?>">Cancel</a><?php endif; ?>
  </div>
</form>

<div class="card table-wrap">
<?php if (!$badges): ?>
  <div class="empty-state"><strong>No badges yet</strong>Add the first one above.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Badge</th><th>Criteria</th><th class="num-col">Points required</th><th class="num-col">Earned by</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($badges as $b): $byEvent = $b['badge_name'] === EVENT_BADGE; ?>
      <tr>
        <td><strong><?= e($b['badge_name']) ?></strong></td>
        <td><?= e($b['criteria'] ?: '-') ?></td>
        <td class="num-col"><?= $byEvent ? 'By event' : (int)$b['points_required'] ?></td>
        <td class="num-col"><?= (int)$b['earned'] ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/badges.php?edit=' . (int)$b['badge_id'])) ?>">Edit</a>
          <?php if (!$byEvent): ?>
          <form method="post" action="<?= e(url('admin/badges.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="badge_id" value="<?= (int)$b['badge_id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete the badge <?= e($b['badge_name']) ?>? <?= (int)$b['earned'] ?> citizen(s) will lose it.">Delete</button>
          </form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * FILE    : admin/reward_items.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manages the reward catalog.   ?edit=ID loads one item into the form.
 * TABLES  : reward_items (+ read-only: reward_redemptions)
 * STATUS  : DONE (Member 4)
 * An item that citizens already redeemed cannot be deleted (their history needs it): set it to inactive.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo    = db_engage();
$editId = (int)get('edit');
$form   = ['title' => '', 'description' => '', 'points_cost' => '', 'stock' => '', 'status' => 'active'];
if ($editId > 0) {
    $st = $pdo->prepare('SELECT title, description, points_cost, stock, status FROM reward_items WHERE item_id = ?');
    $st->execute([$editId]);
    $row = $st->fetch();
    if (!$row) { flash_set('error', 'That item does not exist.'); redirect('admin/reward_items.php'); }
    $form = $row;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (post('action') === 'delete') {
        try {
            $st = $pdo->prepare('DELETE FROM reward_items WHERE item_id = ?');
            $st->execute([(int)post('item_id')]);
            flash_set($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Reward item deleted.' : 'That item does not exist.');
        } catch (PDOException $ex) {
            flash_set('error', 'This item was already redeemed, so it cannot be deleted. Set it to inactive instead.');
        }
        redirect('admin/reward_items.php');
    }

    $form = ['title' => post('title'), 'description' => post('description'), 'points_cost' => post('points_cost'), 'stock' => post('stock'),
             'status' => post('status') === 'inactive' ? 'inactive' : 'active'];
    $whole = fn(string $v, int $min): bool => ctype_digit($v) && (int)$v >= $min && (int)$v <= 1000000;
    if (mb_strlen($form['title']) < 2 || mb_strlen($form['title']) > 100) $errors[] = 'Title must be between 2 and 100 characters.';
    if (mb_strlen($form['description']) > 1000)                           $errors[] = 'Description can have at most 1000 characters.';
    if (!$whole($form['points_cost'], 1))                                 $errors[] = 'Points cost must be a whole number of 1 or more.';
    if (!$whole($form['stock'], 0))                                       $errors[] = 'Stock must be a whole number of 0 or more.';
    if (!$errors) {
        $values = [$form['title'], $form['description'] ?: null, (int)$form['points_cost'], (int)$form['stock'], $form['status']];
        if ($editId > 0) {
            $values[] = $editId;
            $pdo->prepare('UPDATE reward_items SET title = ?, description = ?, points_cost = ?, stock = ?, status = ? WHERE item_id = ?')->execute($values);
        } else {
            $pdo->prepare('INSERT INTO reward_items (title, description, points_cost, stock, status) VALUES (?, ?, ?, ?, ?)')->execute($values);
        }
        flash_set('success', 'Reward item "' . $form['title'] . '" saved.');
        redirect('admin/reward_items.php');
    }
}

$items = $pdo->query('SELECT i.*, (SELECT COUNT(*) FROM reward_redemptions d WHERE d.item_id = i.item_id) AS redeemed
                      FROM reward_items i ORDER BY i.status, i.points_cost, i.title')->fetchAll();

$pageTitle = 'Manage Reward Items';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Reward items</h1><p>Citizens see active items that are in stock.</p></div></div>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card" action="<?= e(url('admin/reward_items.php' . ($editId > 0 ? '?edit=' . $editId : ''))) ?>">
  <h2><?= $editId > 0 ? 'Edit reward item' : 'Add a reward item' ?></h2>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <div class="form-cols">
    <div><label for="title">Title</label><input id="title" name="title" type="text" maxlength="100" required value="<?= e($form['title']) ?>"></div>
    <div><label for="status">Status</label>
      <select id="status" name="status">
        <option value="active">Active</option>
        <option value="inactive"<?= $form['status'] === 'inactive' ? ' selected' : '' ?>>Inactive</option>
      </select></div>
    <div><label for="points_cost">Points cost</label><input id="points_cost" name="points_cost" type="number" min="1" max="1000000" required value="<?= e($form['points_cost']) ?>"></div>
    <div><label for="stock">Stock</label><input id="stock" name="stock" type="number" min="0" max="1000000" required value="<?= e($form['stock']) ?>"></div>
    <div class="full"><label for="description">Description</label><textarea id="description" name="description" maxlength="1000"><?= e($form['description']) ?></textarea></div>
  </div>
  <div class="form-foot">
    <button class="btn" type="submit"><?= $editId > 0 ? 'Save changes' : 'Add item' ?></button>
    <?php if ($editId > 0): ?><a class="btn btn-secondary" href="<?= e(url('admin/reward_items.php')) ?>">Cancel</a><?php endif; ?>
  </div>
</form>

<div class="card table-wrap">
<?php if (!$items): ?>
  <div class="empty-state"><strong>No reward items yet</strong>Add the first one above.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Reward</th><th class="num-col">Points</th><th class="num-col">Stock</th><th class="num-col">Redeemed</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
      <tr>
        <td><strong><?= e($i['title']) ?></strong><small><?= e($i['description']) ?></small></td>
        <td class="num-col"><?= (int)$i['points_cost'] ?></td>
        <td class="num-col"><?= (int)$i['stock'] ?></td>
        <td class="num-col"><?= (int)$i['redeemed'] ?></td>
        <td><?= status_badge($i['status']) ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/reward_items.php?edit=' . (int)$i['item_id'])) ?>">Edit</a>
          <form method="post" action="<?= e(url('admin/reward_items.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="item_id" value="<?= (int)$i['item_id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete <?= e($i['title']) ?>?">Delete</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

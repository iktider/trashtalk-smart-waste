<?php
/**
 * FILE    : admin/reward_items.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page and POST action
 * PURPOSE : Manage the reward catalogue shown to citizens.
 * TABLES  : trashtalk_engage.reward_items, reward_redemptions
 * USES    : auth.php, database.php, functions.php
 * TODO    :
 *   1. List reward items and their cost, stock and active status.
 *   2. Add and edit reward items.
 *   3. Delete only items with no redemption history; otherwise deactivate them.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo = db_engage();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    $itemId = (int) post('item_id');

    try {
        if ($action === 'save') {
            $title = post('title');
            $description = post('description');
            $pointsCost = (int) post('points_cost');
            $stock = (int) post('stock');
            $status = post('status');
            $titleLength = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);

            if ($title === '' || $titleLength > 100 || $pointsCost < 1 || $stock < 0
                || !in_array($status, ['active', 'inactive'], true)) {
                throw new RuntimeException('Enter a title (up to 100 characters), positive points cost, valid stock and status.');
            }

            if ($itemId > 0) {
                $pdo->prepare(
                    'UPDATE reward_items
                        SET title = ?, description = ?, points_cost = ?, stock = ?, status = ?
                      WHERE item_id = ?'
                )->execute([$title, $description, $pointsCost, $stock, $status, $itemId]);
            } else {
                $pdo->prepare(
                    'INSERT INTO reward_items (title, description, points_cost, stock, status)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$title, $description, $pointsCost, $stock, $status]);
            }

            flash_set('success', 'Reward item saved.');
        } elseif ($action === 'delete') {
            if ($itemId <= 0) {
                throw new RuntimeException('Choose a valid reward item.');
            }

            $historyStatement = $pdo->prepare(
                'SELECT COUNT(*) FROM reward_redemptions WHERE item_id = ?'
            );
            $historyStatement->execute([$itemId]);

            if ((int) $historyStatement->fetchColumn() > 0) {
                throw new RuntimeException('This item has redemption history. Set it inactive instead of deleting it.');
            }

            $pdo->prepare('DELETE FROM reward_items WHERE item_id = ?')->execute([$itemId]);
            flash_set('success', 'Reward item deleted.');
        } else {
            throw new RuntimeException('Invalid reward item action.');
        }
    } catch (Throwable $exception) {
        flash_set(
            'error',
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Could not save the reward item. Please check the information and try again.'
        );
    }

    redirect('admin/reward_items.php');
}

$editItem = null;
if (isset($_GET['edit'])) {
    $editStatement = $pdo->prepare('SELECT * FROM reward_items WHERE item_id = ?');
    $editStatement->execute([(int) $_GET['edit']]);
    $editItem = $editStatement->fetch();
}

$items = $pdo->query('SELECT * FROM reward_items ORDER BY item_id DESC')->fetchAll();
$pageTitle = 'Manage Reward Items';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Reward catalogue management</h1>
<section class="engage-card">
  <h2><?= $editItem ? 'Edit reward' : 'Add reward' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="item_id" value="<?= e($editItem['item_id'] ?? 0) ?>">
    <label>
      Title
      <input name="title" maxlength="100" required value="<?= e($editItem['title'] ?? '') ?>">
    </label>
    <label>
      Description
      <textarea name="description" rows="3"><?= e($editItem['description'] ?? '') ?></textarea>
    </label>
    <div class="form-row">
      <label>
        Points cost
        <input type="number" name="points_cost" min="1" required value="<?= e($editItem['points_cost'] ?? 50) ?>">
      </label>
      <label>
        Stock
        <input type="number" name="stock" min="0" required value="<?= e($editItem['stock'] ?? 0) ?>">
      </label>
      <label>
        Status
        <select name="status">
          <option value="active" <?= ($editItem['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= ($editItem['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </label>
    </div>
    <button class="btn" type="submit">Save reward</button>
    <?php if ($editItem): ?>
      <a class="btn btn-secondary" href="<?= e(url('admin/reward_items.php')) ?>">Cancel</a>
    <?php endif; ?>
  </form>
</section>

<h2>All reward items</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Item</th><th>Cost</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['title']) ?></td>
          <td><?= e($item['points_cost']) ?></td>
          <td><?= e($item['stock']) ?></td>
          <td><?= e($item['status']) ?></td>
          <td>
            <a href="<?= e(url('admin/reward_items.php?edit=' . $item['item_id'])) ?>">Edit</a>
            <form class="inline-form" method="post" onsubmit="return confirm('Delete this reward item?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="item_id" value="<?= e($item['item_id']) ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?>
        <tr><td colspan="5">No reward items have been added.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

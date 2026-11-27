<?php
/**
 * FILE    : admin/recycling_tips.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Add, edit and delete the recycling tips that citizens read (citizen/recycling_tips.php, landing page).
 * TABLES  : trashtalk_engage.recycling_tips
 * USES    : includes/auth.php, includes/functions.php (paginate, pagination_links)
 * STATUS  : DONE (Member 1)
 *
 * ?q=text  ?category=name  search and filter    ?edit=ID  edit one tip
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login(ROLE_ADMIN);

$pdo = db_engage();

function text_length(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
}
/** Returns an error text, or '' when the tip is fine. */
function tip_error(string $category, string $title, string $content): string
{
    if (text_length($category) < 2 || text_length($category) > 50)  return 'Category must be between 2 and 50 characters.';
    if (text_length($title) < 2 || text_length($title) > 150)       return 'Title must be between 2 and 150 characters.';
    if (text_length($content) < 5 || text_length($content) > 5000)  return 'Content must be between 5 and 5000 characters.';
    return '';
}

/* ---------------- actions: add, update, delete ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action   = post('action');
    $id       = (int)post('tip_id');
    $category = post('category');
    $title    = post('title');
    $content  = post('content');

    if ($action === 'add') {
        if ($err = tip_error($category, $title, $content)) {
            flash_set('error', $err);
        } else {
            $pdo->prepare('INSERT INTO recycling_tips (category, title, content, created_by) VALUES (?, ?, ?, ?)')
                ->execute([$category, $title, $content, current_id()]);
            flash_set('success', 'Tip "' . $title . '" added.');
        }
    } elseif ($action === 'update') {
        if ($err = tip_error($category, $title, $content)) {
            flash_set('error', $err);
            redirect('admin/recycling_tips.php?edit=' . $id);
        }
        $pdo->prepare('UPDATE recycling_tips SET category = ?, title = ?, content = ? WHERE tip_id = ?')
            ->execute([$category, $title, $content, $id]);
        flash_set('success', 'Tip "' . $title . '" saved.');
    } elseif ($action === 'delete') {
        $st = $pdo->prepare('SELECT title FROM recycling_tips WHERE tip_id = ?');
        $st->execute([$id]);
        $existing = $st->fetchColumn();
        if ($existing === false) {
            flash_set('error', 'That tip no longer exists.');
        } else {
            $pdo->prepare('DELETE FROM recycling_tips WHERE tip_id = ?')->execute([$id]);
            flash_set('success', 'Tip "' . $existing . '" deleted.');
        }
    }
    redirect('admin/recycling_tips.php');
}

/* ---------------- list with search + category filter ---------------- */
$q        = get('q');
$category = get('category');
$where    = [];
$params   = [];
if ($q !== '') {
    $like    = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(title LIKE ? OR content LIKE ?)';
    array_push($params, $like, $like);
}
if ($category !== '') {
    $where[]  = 'category = ?';
    $params[] = $category;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM recycling_tips $whereSql");
$st->execute($params);
$p = paginate((int)$st->fetchColumn());

$st = $pdo->prepare("SELECT tip_id, category, title, content, created_by FROM recycling_tips $whereSql
                     ORDER BY category, tip_id DESC LIMIT {$p['limit']} OFFSET {$p['offset']}");
$st->execute($params);
$tips = $st->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM recycling_tips ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$edit   = null;
$editId = (int)get('edit');
if ($editId > 0) {
    $st = $pdo->prepare('SELECT tip_id, category, title, content FROM recycling_tips WHERE tip_id = ?');
    $st->execute([$editId]);
    $edit = $st->fetch() ?: null;
}

$pageTitle = 'Manage Recycling Tips';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <h1>Recycling tips</h1>
  <span class="muted"><?= (int)$p['total'] ?> tip<?= $p['total'] === 1 ? '' : 's' ?></span>
</div>

<div class="card">
  <h3><?= $edit ? 'Edit tip #' . (int)$edit['tip_id'] : 'Add a new tip' ?></h3>
  <form method="post" action="<?= e(url('admin/recycling_tips.php')) ?>" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
    <?php if ($edit): ?><input type="hidden" name="tip_id" value="<?= (int)$edit['tip_id'] ?>"><?php endif; ?>

    <label for="category">Category</label>
    <input id="category" name="category" type="text" list="category-list" maxlength="50"
           value="<?= e($edit['category'] ?? '') ?>" placeholder="e.g. Composting" required>
    <datalist id="category-list">
      <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
    </datalist>

    <label for="title">Title</label>
    <input id="title" name="title" type="text" maxlength="150" value="<?= e($edit['title'] ?? '') ?>" required>

    <label for="content">Content</label>
    <textarea id="content" name="content" maxlength="5000" required><?= e($edit['content'] ?? '') ?></textarea>

    <p>
      <button class="btn" type="submit"><?= $edit ? 'Save tip' : 'Add tip' ?></button>
      <?php if ($edit): ?><a class="btn btn-secondary" href="<?= e(url('admin/recycling_tips.php')) ?>">Cancel</a><?php endif; ?>
    </p>
  </form>
</div>

<div class="card">
  <form method="get" action="<?= e(url('admin/recycling_tips.php')) ?>" class="filter-bar">
    <div>
      <label for="q">Search</label>
      <input id="q" name="q" type="text" value="<?= e($q) ?>" placeholder="title or content">
    </div>
    <div>
      <label for="fcat">Category</label>
      <select id="fcat" name="category">
        <option value="">All</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c) ?>"<?= $c === $category ? ' selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-secondary" href="<?= e(url('admin/recycling_tips.php')) ?>">Reset</a>
  </form>
</div>

<div class="card table-wrap">
  <?php if (!$tips): ?>
    <p class="muted">No tips found.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>#</th><th>Category</th><th>Title</th><th>Content</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($tips as $t): ?>
      <tr>
        <td><?= (int)$t['tip_id'] ?></td>
        <td><span class="tag"><?= e($t['category']) ?></span></td>
        <td><strong><?= e($t['title']) ?></strong></td>
        <td class="muted"><?= e(function_exists('mb_strimwidth') ? mb_strimwidth($t['content'], 0, 110, '...') : substr($t['content'], 0, 110)) ?></td>
        <td>
          <div class="row-actions">
            <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/recycling_tips.php?edit=' . (int)$t['tip_id'])) ?>">Edit</a>
            <form method="post" action="<?= e(url('admin/recycling_tips.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="tip_id" value="<?= (int)$t['tip_id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit" data-confirm="Delete the tip &quot;<?= e($t['title']) ?>&quot;?">Delete</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= pagination_links($p) ?>
  <?php endif; ?>
</div>
<?php
$extraJs = ['validation.js'];
require_once __DIR__ . '/../includes/footer.php';

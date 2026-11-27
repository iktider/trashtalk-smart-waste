<?php
/**
 * FILE    : citizen/recycling_tips.php
 * OWNER   : Member 1
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : Read the recycling tips written by the admin, with search and category buttons.
 * TABLES  : trashtalk_engage.recycling_tips (read only)
 * STATUS  : DONE (Member 1)
 *
 * ?q=text  search title / content      ?category=name  show one category
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login(ROLE_USER);

$pdo      = db_engage();
$q        = get('q');
$category = get('category');

$where  = [];
$params = [];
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

$st = $pdo->prepare("SELECT tip_id, category, title, content FROM recycling_tips $whereSql ORDER BY category, tip_id DESC");
$st->execute($params);
$tips = $st->fetchAll();

// category buttons (with how many tips each one has)
$cats = $pdo->query('SELECT category, COUNT(*) AS n FROM recycling_tips GROUP BY category ORDER BY category')->fetchAll();

$grouped = [];
foreach ($tips as $t) { $grouped[$t['category']][] = $t; }

$pageTitle = 'Recycling Tips';
require_once __DIR__ . '/../includes/header.php';

$chipUrl = fn(string $cat): string => url('citizen/recycling_tips.php' . ($cat !== '' || $q !== '' ? '?' . http_build_query(array_filter(['q' => $q, 'category' => $cat])) : ''));
?>
<div class="page-head">
  <h1>Recycling tips and ideas</h1>
</div>

<div class="card">
  <form method="get" action="<?= e(url('citizen/recycling_tips.php')) ?>" class="filter-bar">
    <div>
      <label for="q">Search the tips</label>
      <input id="q" name="q" type="text" value="<?= e($q) ?>" placeholder="e.g. compost, plastic, glass">
    </div>
    <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
    <button class="btn" type="submit">Search</button>
    <?php if ($q !== '' || $category !== ''): ?><a class="btn btn-secondary" href="<?= e(url('citizen/recycling_tips.php')) ?>">Clear</a><?php endif; ?>
  </form>
</div>

<div class="chips">
  <a class="chip<?= $category === '' ? ' active' : '' ?>" href="<?= e($chipUrl('')) ?>">All</a>
  <?php foreach ($cats as $c): ?>
    <a class="chip<?= $category === $c['category'] ? ' active' : '' ?>" href="<?= e($chipUrl($c['category'])) ?>"><?= e($c['category']) ?> (<?= (int)$c['n'] ?>)</a>
  <?php endforeach; ?>
</div>

<?php if (!$tips): ?>
  <div class="card"><p class="muted">No tips found. Try a different word or category.</p></div>
<?php else: foreach ($grouped as $cat => $list): ?>
  <h2><?= e($cat) ?></h2>
  <div class="grid">
    <?php foreach ($list as $t): ?>
      <article class="card">
        <span class="tag"><?= e($cat) ?></span>
        <h3><?= e($t['title']) ?></h3>
        <p class="tip-text"><?= nl2br(e($t['content'])) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
<?php endforeach; endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

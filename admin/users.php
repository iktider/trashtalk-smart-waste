<?php
/**
 * FILE    : admin/users.php
 * OWNER   : Member 1
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : List, search, filter and view citizens. Activate / deactivate through user_toggle.php.
 * TABLES  : users, rewards, waste_reports, report_feedback (trashtalk_main);
 *           points_ledger, event_participants, user_badges, badges (trashtalk_engage, read only)
 * USES    : includes/auth.php, includes/functions.php (paginate, pagination_links)
 * STATUS  : DONE (Member 1)
 *
 * ?q=text        search name or email
 * ?status=...    active | inactive
 * ?view=ID       show the activity summary of one citizen above the list
 * Users are never deleted: deactivate them instead.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login(ROLE_ADMIN);

$pdo = db_main();

/* ---------------- filters ---------------- */
$q      = get('q');
$status = in_array(get('status'), ['active', 'inactive'], true) ? get('status') : '';
$where  = [];
$params = [];
if ($q !== '') {
    $like     = '%' . addcslashes($q, '%_\\') . '%';
    $where[]  = '(u.name LIKE ? OR u.email LIKE ?)';
    array_push($params, $like, $like);
}
if ($status !== '') {
    $where[]  = 'u.status = ?';
    $params[] = $status;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM users u $whereSql");
$st->execute($params);
$p = paginate((int)$st->fetchColumn());

$st = $pdo->prepare(
    "SELECT u.user_id, u.name, u.email, u.status, u.created_at,
            (SELECT COUNT(*) FROM waste_reports r WHERE r.user_id = u.user_id) AS reports,
            COALESCE(w.reward_points, 0) AS points
     FROM users u LEFT JOIN rewards w ON w.user_id = u.user_id
     $whereSql
     ORDER BY u.created_at DESC, u.user_id DESC
     LIMIT {$p['limit']} OFFSET {$p['offset']}"
);
$st->execute($params);
$users = $st->fetchAll();

/* ---------------- activity summary of one citizen ---------------- */
$summary = null;
$viewId  = (int)get('view');
if ($viewId > 0) {
    $st = $pdo->prepare('SELECT user_id, name, email, status, created_at FROM users WHERE user_id = ?');
    $st->execute([$viewId]);
    $u = $st->fetch();
    if ($u) {
        $one = function (string $sql) use ($pdo, $viewId) {
            $s = $pdo->prepare($sql); $s->execute([$viewId]); return $s->fetchColumn();
        };
        $all = function (string $sql) use ($pdo, $viewId) {
            $s = $pdo->prepare($sql); $s->execute([$viewId]); return $s->fetchAll();
        };
        $byStatus = [];
        foreach ($all('SELECT status, COUNT(*) AS n FROM waste_reports WHERE user_id = ? GROUP BY status') as $r) {
            $byStatus[$r['status']] = (int)$r['n'];
        }
        $summary = [
            'user'      => $u,
            'byStatus'  => $byStatus,
            'reports'   => array_sum($byStatus),
            'balance'   => (int)$one('SELECT COALESCE(reward_points, 0) FROM rewards WHERE user_id = ?'),
            'earned'    => (int)$one('SELECT COALESCE(SUM(points), 0) FROM trashtalk_engage.points_ledger WHERE user_id = ? AND points > 0 AND source_type <> \'redemption\''),
            'spent'     => (int)$one('SELECT COALESCE(-SUM(points), 0) FROM trashtalk_engage.points_ledger WHERE user_id = ? AND source_type = \'redemption\''),
            'joined'    => (int)$one('SELECT COUNT(*) FROM trashtalk_engage.event_participants WHERE user_id = ?'),
            'attended'  => (int)$one('SELECT COUNT(*) FROM trashtalk_engage.event_participants WHERE user_id = ? AND attended = 1'),
            'feedback'  => (int)$one('SELECT COUNT(*) FROM report_feedback WHERE user_id = ?'),
            'avgRating' => $one('SELECT AVG(rating) FROM report_feedback WHERE user_id = ?'),
            'badges'    => $all('SELECT b.badge_name FROM trashtalk_engage.user_badges ub
                                 JOIN trashtalk_engage.badges b ON b.badge_id = ub.badge_id
                                 WHERE ub.user_id = ? ORDER BY ub.earned_at'),
            'recent'    => $all('SELECT r.report_id, r.status, r.created_at, a.area_name, t.type_name
                                 FROM waste_reports r
                                 JOIN areas a ON a.area_id = r.area_id
                                 JOIN waste_types t ON t.type_id = r.type_id
                                 WHERE r.user_id = ? ORDER BY r.created_at DESC, r.report_id DESC LIMIT 5'),
        ];
    }
}

$query     = (string)($_SERVER['QUERY_STRING'] ?? '');
$returnTo  = 'admin/users.php' . ($query !== '' ? '?' . $query : '');
$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <h1>Citizens</h1>
  <span class="muted"><?= (int)$p['total'] ?> found</span>
</div>

<?php if ($summary): $u = $summary['user']; ?>
<div class="card">
  <div class="page-head">
    <h2><?= e($u['name']) ?> <span class="muted" style="font-size:.9rem"><?= e($u['email']) ?></span></h2>
    <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/users.php' . ($q !== '' || $status !== '' ? '?' . http_build_query(array_filter(['q' => $q, 'status' => $status])) : ''))) ?>">Close</a>
  </div>
  <p>
    Status: <strong><?= e($u['status']) ?></strong> &middot; Joined <?= e(fmt_date($u['created_at'])) ?>
  </p>
  <div class="kv">
    <div><small>Reports</small><strong><?= (int)$summary['reports'] ?></strong></div>
    <div><small>Points now</small><strong><?= (int)$summary['balance'] ?></strong></div>
    <div><small>Points earned</small><strong><?= (int)$summary['earned'] ?></strong></div>
    <div><small>Points spent</small><strong><?= (int)$summary['spent'] ?></strong></div>
    <div><small>Events joined / attended</small><strong><?= (int)$summary['joined'] ?> / <?= (int)$summary['attended'] ?></strong></div>
    <div><small>Feedback given</small><strong><?= (int)$summary['feedback'] ?><?= $summary['avgRating'] !== null ? ' (avg ' . e(number_format((float)$summary['avgRating'], 1)) . ')' : '' ?></strong></div>
  </div>
  <p>
    <strong>Reports by status:</strong>
    <?php if ($summary['byStatus']): foreach ($summary['byStatus'] as $s => $n): ?>
      <?= status_badge($s) ?> <?= (int)$n ?>&nbsp;
    <?php endforeach; else: ?><span class="muted">no reports yet</span><?php endif; ?>
  </p>
  <p>
    <strong>Badges:</strong>
    <?php if ($summary['badges']): foreach ($summary['badges'] as $b): ?>
      <span class="tag"><?= e($b['badge_name']) ?></span>
    <?php endforeach; else: ?><span class="muted">none yet</span><?php endif; ?>
  </p>
  <?php if ($summary['recent']): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Report</th><th>Area</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($summary['recent'] as $r): ?>
        <tr>
          <td>#<?= (int)$r['report_id'] ?></td>
          <td><?= e($r['area_name']) ?></td>
          <td><?= e($r['type_name']) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td><?= e(fmt_date($r['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php elseif ($viewId > 0): ?>
  <div class="alert alert-error">That citizen does not exist.</div>
<?php endif; ?>

<div class="card">
  <form method="get" action="<?= e(url('admin/users.php')) ?>" class="filter-bar">
    <div>
      <label for="q">Search name or email</label>
      <input id="q" name="q" type="text" value="<?= e($q) ?>" placeholder="e.g. demo">
    </div>
    <div>
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">All</option>
        <option value="active"<?= $status === 'active' ? ' selected' : '' ?>>Active</option>
        <option value="inactive"<?= $status === 'inactive' ? ' selected' : '' ?>>Inactive</option>
      </select>
    </div>
    <button class="btn" type="submit">Search</button>
    <a class="btn btn-secondary" href="<?= e(url('admin/users.php')) ?>">Reset</a>
  </form>
</div>

<div class="card table-wrap">
  <?php if (!$users): ?>
    <p class="muted">No citizens match your search.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Status</th><th>Joined</th><th>Reports</th><th>Points</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users as $row): $active = $row['status'] === 'active'; ?>
      <tr>
        <td><?= (int)$row['user_id'] ?></td>
        <td><strong><?= e($row['name']) ?></strong></td>
        <td><?= e($row['email']) ?></td>
        <td><span class="badge <?= $active ? 'badge-completed' : 'badge-rejected' ?>"><?= e($row['status']) ?></span></td>
        <td><?= e(fmt_date($row['created_at'], 'd M Y')) ?></td>
        <td><?= (int)$row['reports'] ?></td>
        <td><?= (int)$row['points'] ?></td>
        <td>
          <div class="row-actions">
            <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/users.php?' . http_build_query(array_filter(['q' => $q, 'status' => $status, 'page' => $p['page'] > 1 ? $p['page'] : null, 'view' => $row['user_id']])))) ?>">View</a>
            <form method="post" action="<?= e(url('admin/user_toggle.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="user_id" value="<?= (int)$row['user_id'] ?>">
              <input type="hidden" name="return" value="<?= e($returnTo) ?>">
              <button class="btn btn-sm <?= $active ? 'btn-danger' : '' ?>" type="submit"
                      data-confirm="<?= $active ? 'Deactivate' : 'Activate' ?> <?= e($row['name']) ?>?">
                <?= $active ? 'Deactivate' : 'Activate' ?>
              </button>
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
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

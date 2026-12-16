<?php
/**
 * FILE    : admin/dashboard.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin home with summary numbers, the newest reports and quick links.
 * TABLES  : waste_reports, users, collectors, trashtalk_engage.points_ledger
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo      = db_main();
$citizens = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$byStatus = $pdo->query('SELECT status, COUNT(*) FROM waste_reports GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$free     = (int)$pdo->query("SELECT COUNT(*) FROM collectors WHERE status = 'active' AND availability = 'available'")->fetchColumn();
$allColl  = (int)$pdo->query("SELECT COUNT(*) FROM collectors WHERE status = 'active'")->fetchColumn();
// points earned by citizens; points given back for a rejected redemption are not new points
$points   = (int)$pdo->query("SELECT COALESCE(SUM(points), 0) FROM trashtalk_engage.points_ledger WHERE points > 0 AND source_type <> 'redemption'")->fetchColumn();

$newest = $pdo->query(
    'SELECT r.report_id, r.location, r.status, r.created_at, u.name AS citizen, a.area_name, t.type_name, c.name AS collector
     FROM waste_reports r
     JOIN users u ON u.user_id = r.user_id
     JOIN areas a ON a.area_id = r.area_id
     JOIN waste_types t ON t.type_id = r.type_id
     LEFT JOIN collectors c ON c.collector_id = r.collector_id
     ORDER BY r.created_at DESC, r.report_id DESC LIMIT 10'
)->fetchAll();

$links = [
    'All reports'         => ['admin/reports.php', 'list'],
    'Collectors'          => ['admin/collectors.php', 'truck'],
    'Collection schedules' => ['admin/schedules.php', 'calendar'],
    'Analytics'           => ['admin/analytics.php', 'chart'],
    'Clean-up events'     => ['admin/events.php', 'people'],
    'Redemption requests' => ['admin/redemptions.php', 'inbox'],
];

$pageTitle = 'Admin Dashboard';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Dashboard</h1></div>

<div class="section-head first"><h2>Reports by status</h2></div>
<div class="stats">
  <?php foreach (REPORT_STATUSES as $status): ?>
    <a href="<?= e(url('admin/reports.php?' . http_build_query(['status' => $status]))) ?>"><?= status_badge($status) ?><strong><?= (int)($byStatus[$status] ?? 0) ?></strong></a>
  <?php endforeach; ?>
</div>

<div class="stats">
  <a href="<?= e(url('admin/users.php')) ?>"><small>Citizens</small><strong><?= number_format($citizens) ?></strong></a>
  <a href="<?= e(url('admin/collectors.php')) ?>"><small>Collectors available now</small><strong><?= (int)$free ?> <span>of <?= (int)$allColl ?></span></strong></a>
  <div><small>Eco points given</small><strong><?= number_format($points) ?></strong></div>
</div>

<nav class="quick-links" aria-label="Quick links">
  <?php foreach ($links as $label => [$path, $iconName]): ?><a href="<?= e(url($path)) ?>"><?= icon($iconName) ?><?= e($label) ?></a><?php endforeach; ?>
</nav>

<section>
    <div class="section-head"><h2>Newest reports</h2><a href="<?= e(url('admin/reports.php')) ?>">View all</a></div>
    <div class="card table-wrap">
    <?php if (!$newest): ?>
      <div class="empty-state"><strong>No reports yet</strong>New citizen reports appear here.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Report</th><th>Waste type</th><th>Area</th><th>Collector</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($newest as $r): ?>
          <tr>
            <td><a class="strong-link" href="<?= e(url('admin/report_view.php?id=' . (int)$r['report_id'])) ?>">#<?= (int)$r['report_id'] ?> <?= e($r['location']) ?></a><small><?= e($r['citizen']) ?></small></td>
            <td><?= waste_mark($r['type_name']) ?></td>
            <td><?= e($r['area_name']) ?></td>
            <td><?= e($r['collector'] ?? 'Unassigned') ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td class="nowrap"><?= e(fmt_date($r['created_at'], 'd M, h:i A')) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

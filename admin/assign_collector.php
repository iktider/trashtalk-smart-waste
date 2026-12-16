<?php
/**
 * FILE    : admin/assign_collector.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Admin manually assigns or reassigns a collector.   ?id=report_id
 * TABLES  : waste_reports, collectors, collector_waste_types, collector_dispatch
 * USES    : dispatch_helper.php
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);
require_once __DIR__ . '/../includes/dispatch_helper.php';

$pdo = db_main();
$id  = (int)get('id');
$st  = $pdo->prepare('SELECT r.report_id, r.location, r.status, r.type_id, r.area_id, r.collector_id, a.area_name, t.type_name, c.name AS collector_name
                      FROM waste_reports r
                      JOIN areas a ON a.area_id = r.area_id
                      JOIN waste_types t ON t.type_id = r.type_id
                      LEFT JOIN collectors c ON c.collector_id = r.collector_id
                      WHERE r.report_id = ?');
$st->execute([$id]);
$report = $st->fetch();
if (!$report) { flash_set('error', 'Report not found.'); redirect('admin/reports.php'); }
if (in_array($report['status'], ['Completed', 'Rejected'], true)) {
    flash_set('error', 'A ' . strtolower($report['status']) . ' report cannot be assigned.');
    redirect('admin/report_view.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $done = dispatch_report($id, 'manual', (int)post('collector_id'), current_id());
        flash_set($done ? 'success' : 'error', $done ? "Report #$id was assigned." : 'This collector cannot take the report. Choose another one.');
    } catch (Throwable $ex) {
        error_log('Assign: ' . $ex->getMessage());
        $done = false;
        flash_set('error', 'Could not assign the report. Please try again.');
    }
    redirect($done ? 'admin/report_view.php?id=' . $id : 'admin/assign_collector.php?id=' . $id);
}

$st = $pdo->prepare(
    "SELECT x.* FROM (
        SELECT c.collector_id, c.name, c.phone, c.vehicle_type, c.availability, a.area_name,
               (c.area_id = ?) AS area_ok,
               EXISTS (SELECT 1 FROM collector_waste_types w WHERE w.collector_id = c.collector_id AND w.type_id = ?) AS type_ok,
               (SELECT COUNT(*) FROM collector_dispatch d
                 WHERE d.collector_id = c.collector_id AND d.dispatch_status IN ('Assigned', 'In Progress')) AS open_tasks
        FROM collectors c JOIN areas a ON a.area_id = c.area_id
        WHERE c.status = 'active') x
     ORDER BY (x.area_ok AND x.type_ok) DESC, x.type_ok DESC, x.area_ok DESC, (x.availability = 'available') DESC, x.open_tasks, x.name"
);
$st->execute([$report['area_id'], $report['type_id']]);
$groups = ['Match this area and waste type' => [], 'All other collectors' => []];
foreach ($st->fetchAll() as $c) {
    $groups[$c['area_ok'] && $c['type_ok'] ? 'Match this area and waste type' : 'All other collectors'][] = $c;
}

$pageTitle = 'Assign Collector';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= $report['collector_name'] ? 'Reassign' : 'Assign' ?> report #<?= (int)$id ?></h1>
    <p><?= e($report['location']) ?></p>
  </div>
  <a class="btn btn-secondary" href="<?= e(url('admin/report_view.php?id=' . $id)) ?>">Back to the report</a>
</div>

<div class="kv">
  <div><small>Waste type</small><?= waste_mark($report['type_name']) ?></div>
  <div><small>Area</small><?= e($report['area_name']) ?></div>
  <div><small>Status</small><?= status_badge($report['status']) ?></div>
  <div><small>Collector now</small><?= e($report['collector_name'] ?? 'Nobody yet') ?></div>
</div>

<?php foreach ($groups as $title => $list): ?>
  <div class="section-head"><h2><?= e($title) ?></h2></div>
  <div class="card table-wrap">
  <?php if (!$list): ?>
    <div class="empty-state">No collector in this group.</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Collector</th><th>Area</th><th>Handles <?= e($report['type_name']) ?></th><th>Vehicle</th><th>Availability</th><th class="num-col">Open tasks</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $c): ?>
        <tr>
          <td><strong><?= e($c['name']) ?></strong><small><?= e($c['phone']) ?></small></td>
          <td><?= e($c['area_name']) ?></td>
          <td><?= $c['type_ok'] ? 'Yes' : 'No' ?></td>
          <td><?= e($c['vehicle_type'] ?: '-') ?></td>
          <td><?= status_badge(str_replace('_', ' ', $c['availability'])) ?></td>
          <td class="num-col"><?= (int)$c['open_tasks'] ?></td>
          <td class="text-right">
            <?php if ((int)$c['collector_id'] === (int)$report['collector_id']): ?>
              <span class="muted">Has it now</span>
            <?php else: ?>
              <form method="post" action="<?= e(url('admin/assign_collector.php?id=' . $id)) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="collector_id" value="<?= (int)$c['collector_id'] ?>">
                <button class="btn btn-sm" type="submit">Assign</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

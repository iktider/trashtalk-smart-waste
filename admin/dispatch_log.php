<?php
/**
 * FILE    : admin/dispatch_log.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : History of every collector dispatch.
 * TABLES  : collector_dispatch, collectors, waste_reports
 * USES    : functions.php paginate()
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo         = db_main();
$statuses    = ['Assigned', 'In Progress', 'Completed', 'Reassigned'];
$status      = in_array(get('status'), $statuses, true) ? get('status') : '';
$collectorId = (int)get('collector_id');
$where  = [];
$params = [];
if ($status !== '')   { $where[] = 'd.dispatch_status = ?'; $params[] = $status; }
if ($collectorId > 0) { $where[] = 'd.collector_id = ?';    $params[] = $collectorId; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM collector_dispatch d $whereSql");
$st->execute($params);
$p = paginate((int)$st->fetchColumn());

$st = $pdo->prepare(
    "SELECT d.report_id, d.dispatch_mode, d.dispatch_status, d.proof_photo, d.assigned_at, c.name AS collector, r.location, t.type_name
     FROM collector_dispatch d
     JOIN collectors c ON c.collector_id = d.collector_id
     JOIN waste_reports r ON r.report_id = d.report_id
     JOIN waste_types t ON t.type_id = r.type_id
     $whereSql ORDER BY d.assigned_at DESC, d.dispatch_id DESC
     LIMIT {$p['limit']} OFFSET {$p['offset']}"
);
$st->execute($params);
$rows = $st->fetchAll();
$collectors = $pdo->query('SELECT collector_id, name FROM collectors ORDER BY name')->fetchAll();

$pageTitle = 'Dispatch Log';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Dispatch log</h1><p>Every time a collector was sent to a report, by the system or by an admin.</p></div>
</div>

<form method="get" action="<?= e(url('admin/dispatch_log.php')) ?>" class="filter-bar">
  <div><label for="collector_id">Collector</label>
    <select id="collector_id" name="collector_id"><option value="">All collectors</option>
      <?php foreach ($collectors as $c): ?><option value="<?= (int)$c['collector_id'] ?>"<?= $collectorId === (int)$c['collector_id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="status">Status</label>
    <select id="status" name="status"><option value="">All</option>
      <?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn btn-secondary" type="submit">Filter</button>
  <a class="btn btn-secondary" href="<?= e(url('admin/dispatch_log.php')) ?>">Reset</a>
</form>

<div class="card table-wrap">
<?php if (!$rows): ?>
  <div class="empty-state"><strong>No dispatches found</strong>They are written when a report gets a collector.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Report</th><th>Waste type</th><th>Collector</th><th>Mode</th><th>Status</th><th>Proof photo</th><th>Assigned</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a class="strong-link" href="<?= e(url('admin/report_view.php?id=' . (int)$r['report_id'])) ?>">#<?= (int)$r['report_id'] ?> <?= e($r['location']) ?></a></td>
        <td><?= waste_mark($r['type_name']) ?></td>
        <td><?= e($r['collector']) ?></td>
        <td><?= $r['dispatch_mode'] === 'auto' ? 'Automatic' : 'Manual' ?></td>
        <td><?= status_badge($r['dispatch_status']) ?></td>
        <td>
          <?php if ($r['proof_photo']): ?>
            <a href="<?= e(UPLOAD_PROOF_URL . $r['proof_photo']) ?>" target="_blank" rel="noopener"><img class="photo-thumb" src="<?= e(UPLOAD_PROOF_URL . $r['proof_photo']) ?>" alt="Proof photo of report <?= (int)$r['report_id'] ?>" loading="lazy"></a>
          <?php else: ?><span class="muted">-</span><?php endif; ?>
        </td>
        <td class="nowrap"><?= e(fmt_date($r['assigned_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= pagination_links($p) ?>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

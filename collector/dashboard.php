<?php
/**
 * FILE    : collector/dashboard.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : page
 * PURPOSE : Tasks assigned to the logged-in collector, and the availability switch.
 * TABLES  : collector_dispatch, waste_reports, collectors, areas, waste_types
 * USES    : functions.php paginate()
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);

$pdo = db_main();
$me  = current_id();
$availabilities = ['available' => 'Available', 'busy' => 'Busy', 'off_duty' => 'Off duty'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $new = post('availability');
    if (isset($availabilities[$new])) {
        $pdo->prepare('UPDATE collectors SET availability = ? WHERE collector_id = ?')->execute([$new, $me]);
        flash_set('success', 'You are now set to ' . strtolower($availabilities[$new]) . '.');
    } else {
        flash_set('error', 'Choose a valid availability.');
    }
    redirect('collector/dashboard.php');
}

$st = $pdo->prepare('SELECT availability FROM collectors WHERE collector_id = ?');
$st->execute([$me]);
$availability = (string)$st->fetchColumn();

$st = $pdo->prepare("SELECT dispatch_status, COUNT(*) FROM collector_dispatch
                     WHERE collector_id = ? AND dispatch_status <> 'Reassigned' GROUP BY dispatch_status");
$st->execute([$me]);
$counts = $st->fetchAll(PDO::FETCH_KEY_PAIR) + ['Assigned' => 0, 'In Progress' => 0, 'Completed' => 0];
$p = paginate((int)array_sum($counts));

$st = $pdo->prepare(
    "SELECT d.dispatch_status, d.assigned_at, r.report_id, r.location, a.area_name, t.type_name
     FROM collector_dispatch d
     JOIN waste_reports r ON r.report_id = d.report_id
     JOIN areas a ON a.area_id = r.area_id
     JOIN waste_types t ON t.type_id = r.type_id
     WHERE d.collector_id = ? AND d.dispatch_status <> 'Reassigned'
     ORDER BY FIELD(d.dispatch_status, 'In Progress', 'Assigned', 'Completed'),
              CASE WHEN d.dispatch_status = 'Completed' THEN NULL ELSE d.assigned_at END, d.dispatch_id DESC
     LIMIT {$p['limit']} OFFSET {$p['offset']}"
);
$st->execute([$me]);
$tasks = $st->fetchAll();

$pageTitle = 'Collector Dashboard';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>My tasks</h1>
    <p><?= $availability === 'available' ? 'New reports in your area can be sent to you.' : 'You get no new automatic tasks while you are not available.' ?></p>
  </div>
  <form method="post" action="<?= e(url('collector/dashboard.php')) ?>" class="switch" aria-label="My availability">
    <?= csrf_field() ?>
    <?php foreach ($availabilities as $value => $label): ?>
      <button type="submit" name="availability" value="<?= e($value) ?>" class="<?= $availability === $value ? 'on' : '' ?>"<?= $availability === $value ? ' aria-pressed="true"' : ' aria-pressed="false"' ?>><?= e($label) ?></button>
    <?php endforeach; ?>
  </form>
</div>

<div class="stats">
  <div><small>Assigned</small><strong><?= (int)$counts['Assigned'] ?></strong></div>
  <div><small>In progress</small><strong><?= (int)$counts['In Progress'] ?></strong></div>
  <div><small>Completed</small><strong><?= (int)$counts['Completed'] ?></strong></div>
</div>

<div class="card table-wrap">
<?php if (!$tasks): ?>
  <div class="empty-state"><strong>No tasks yet</strong>When a report in your area matches your waste types, it appears here.</div>
<?php else: ?>
  <table class="stack">
    <thead><tr><th>Report</th><th>Waste type</th><th>Location</th><th>Area</th><th>Status</th><th>Assigned</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($tasks as $t): $done = $t['dispatch_status'] === 'Completed'; ?>
      <tr>
        <td data-label="Report"><strong>#<?= (int)$t['report_id'] ?></strong></td>
        <td data-label="Waste type"><?= waste_mark($t['type_name']) ?></td>
        <td data-label="Location"><?= e($t['location']) ?></td>
        <td data-label="Area"><?= e($t['area_name']) ?></td>
        <td data-label="Status"><?= status_badge($t['dispatch_status']) ?></td>
        <td data-label="Assigned"><?= e(fmt_date($t['assigned_at'], 'd M, h:i A')) ?></td>
        <td class="text-right"><a class="btn btn-sm<?= $done ? ' btn-secondary' : '' ?>" href="<?= e(url('collector/task_view.php?id=' . (int)$t['report_id'])) ?>"><?= $done ? 'View' : 'Open task' ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= pagination_links($p) ?>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

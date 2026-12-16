<?php
/**
 * FILE    : admin/collectors.php
 * OWNER   : Member 3
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : List and search collectors.
 * TABLES  : collectors, collector_waste_types, waste_types, areas, collector_dispatch
 * USES    : functions.php paginate()
 * STATUS  : DONE (Member 3)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo    = db_main();
$q      = get('q');
$areaId = (int)get('area_id');
$status = in_array(get('status'), ['active', 'inactive'], true) ? get('status') : '';
$where  = [];
$params = [];
if ($q !== '') {
    $like    = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(c.name LIKE ? OR c.phone LIKE ?)';
    array_push($params, $like, $like);
}
if ($areaId > 0)    { $where[] = 'c.area_id = ?'; $params[] = $areaId; }
if ($status !== '') { $where[] = 'c.status = ?';  $params[] = $status; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM collectors c $whereSql");
$st->execute($params);
$p = paginate((int)$st->fetchColumn());

$st = $pdo->prepare(
    "SELECT c.collector_id, c.name, c.phone, c.vehicle_type, c.availability, c.status, a.area_name,
            (SELECT GROUP_CONCAT(t.type_name ORDER BY t.type_name SEPARATOR '|')
               FROM collector_waste_types w JOIN waste_types t ON t.type_id = w.type_id
              WHERE w.collector_id = c.collector_id) AS types,
            (SELECT COUNT(*) FROM collector_dispatch d
              WHERE d.collector_id = c.collector_id AND d.dispatch_status IN ('Assigned', 'In Progress')) AS open_tasks
     FROM collectors c JOIN areas a ON a.area_id = c.area_id
     $whereSql ORDER BY c.status, c.name
     LIMIT {$p['limit']} OFFSET {$p['offset']}"
);
$st->execute($params);
$collectors = $st->fetchAll();
$areas = $pdo->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll();

$pageTitle = 'Manage Collectors';
$extraCss  = ['dispatch.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>Collectors</h1>
    <p>A report goes to an available collector who covers its area and handles its waste type.</p>
  </div>
  <a class="btn" href="<?= e(url('admin/collector_form.php')) ?>">Add collector</a>
</div>

<form method="get" action="<?= e(url('admin/collectors.php')) ?>" class="filter-bar">
  <div><label for="q">Name or phone</label><input id="q" name="q" type="text" value="<?= e($q) ?>"></div>
  <div><label for="area_id">Area</label>
    <select id="area_id" name="area_id"><option value="">All areas</option>
      <?php foreach ($areas as $a): ?><option value="<?= (int)$a['area_id'] ?>"<?= $areaId === (int)$a['area_id'] ? ' selected' : '' ?>><?= e($a['area_name']) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="status">Account</label>
    <select id="status" name="status"><option value="">All</option>
      <option value="active"<?= $status === 'active' ? ' selected' : '' ?>>Active</option>
      <option value="inactive"<?= $status === 'inactive' ? ' selected' : '' ?>>Inactive</option>
    </select></div>
  <button class="btn btn-secondary" type="submit">Search</button>
  <a class="btn btn-secondary" href="<?= e(url('admin/collectors.php')) ?>">Reset</a>
</form>

<div class="card table-wrap">
<?php if (!$collectors): ?>
  <div class="empty-state"><strong>No collectors found</strong>Change the search, or add a collector.</div>
<?php else: ?>
  <table>
    <thead><tr><th>Collector</th><th>Area</th><th>Waste types</th><th>Vehicle</th><th>Availability</th><th>Account</th><th class="num-col">Open tasks</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($collectors as $c): $active = $c['status'] === 'active'; ?>
      <tr>
        <td><strong><?= e($c['name']) ?></strong><small><?= e($c['phone']) ?></small></td>
        <td><?= e($c['area_name']) ?></td>
        <td><div class="waste-list">
          <?php foreach (array_filter(explode('|', (string)$c['types'])) as $type): ?><?= waste_mark($type) ?><?php endforeach; ?>
          <?php if (!$c['types']): ?><span class="muted">None yet</span><?php endif; ?>
        </div></td>
        <td><?= e($c['vehicle_type'] ?: '-') ?></td>
        <td><?= status_badge(str_replace('_', ' ', $c['availability'])) ?></td>
        <td><?= status_badge($c['status']) ?></td>
        <td class="num-col"><?= (int)$c['open_tasks'] ?></td>
        <td><div class="row-actions">
          <a class="btn btn-sm btn-secondary" href="<?= e(url('admin/collector_form.php?id=' . (int)$c['collector_id'])) ?>">Edit</a>
          <form method="post" action="<?= e(url('admin/collector_toggle.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="collector_id" value="<?= (int)$c['collector_id'] ?>">
            <button class="btn btn-sm <?= $active ? 'btn-danger' : 'btn-secondary' ?>" type="submit" data-confirm="<?= $active ? 'Deactivate' : 'Activate' ?> <?= e($c['name']) ?>?"><?= $active ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?= pagination_links($p) ?>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

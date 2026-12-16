<?php
/**
 * FILE    : collector/task_view.php
 * OWNER   : Member 3
 * WHO     : Collector (logged in)
 * KIND    : page
 * PURPOSE : One assigned task and the update form.   ?id=report_id
 * TABLES  : waste_reports, collector_dispatch, areas, waste_types, users
 * USES    : report_helper.php get_report_timeline()
 * STATUS  : DONE (Member 3)
 *
 * The steps are Assigned -> In Progress -> Completed. The form always offers the next step only.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_COLLECTOR);
require_once __DIR__ . '/../includes/report_helper.php';

$id = (int)get('id');
$st = db_main()->prepare(
    "SELECT d.dispatch_status, d.proof_photo, r.report_id, r.location, r.mobile, r.photo, r.created_at,
            a.area_name, t.type_name, t.handling_note, u.name AS citizen
     FROM collector_dispatch d
     JOIN waste_reports r ON r.report_id = d.report_id
     JOIN areas a ON a.area_id = r.area_id
     JOIN waste_types t ON t.type_id = r.type_id
     JOIN users u ON u.user_id = r.user_id
     WHERE d.report_id = ? AND d.collector_id = ? AND d.dispatch_status <> 'Reassigned'
     ORDER BY d.dispatch_id DESC LIMIT 1"
);
$st->execute([$id, current_id()]);
$task = $st->fetch();
if (!$task) {                                          // not this collector's task (or no longer)
    flash_set('error', 'This task is not on your list.');
    redirect('collector/dashboard.php');
}
$next     = ['Assigned' => 'In Progress', 'In Progress' => 'Completed'][$task['dispatch_status']] ?? null;
$steps    = ['Assigned', 'In Progress', 'Completed'];
$stepNow  = array_search($task['dispatch_status'], $steps, true);
$timeline = get_report_timeline($id);

$pageTitle = 'Task #' . $id;
$extraCss  = ['dispatch.css'];
$extraJs   = ['report_form.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= e($task['location']) ?></h1>
    <p>Report #<?= (int)$id ?> in <?= e($task['area_name']) ?></p>
  </div>
  <a class="btn btn-secondary" href="<?= e(url('collector/dashboard.php')) ?>">Back to my tasks</a>
</div>

<ol class="track" aria-label="Progress">
  <?php foreach ($steps as $i => $step): ?>
    <li class="<?= $i <= $stepNow ? 'done' : '' ?>"<?= $i === $stepNow ? ' aria-current="step"' : '' ?>><?= e($step) ?></li>
  <?php endforeach; ?>
</ol>

<div class="task-grid">
  <div>
    <div class="card">
      <?php if ($task['photo']): ?><img class="photo-full task-photo" src="<?= e(UPLOAD_REPORTS_URL . $task['photo']) ?>" alt="Photo sent by the citizen"><?php endif; ?>
      <dl class="facts">
        <dt>Waste type</dt><dd><?= waste_mark($task['type_name']) ?></dd>
        <?php if ($task['handling_note']): ?><dt>Handling</dt><dd><?= e($task['handling_note']) ?></dd><?php endif; ?>
        <dt>Location</dt><dd><?= e($task['location']) ?>, <?= e($task['area_name']) ?></dd>
        <dt>Citizen</dt><dd><?= e($task['citizen']) ?></dd>
        <dt>Mobile</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $task['mobile'])) ?>"><?= e($task['mobile']) ?></a></dd>
        <dt>Reported</dt><dd><?= e(fmt_date($task['created_at'])) ?></dd>
      </dl>
    </div>
    <?php if ($task['proof_photo']): ?>
      <div class="card">
        <h2>Proof of cleanup</h2>
        <img class="photo-full task-photo" src="<?= e(UPLOAD_PROOF_URL . $task['proof_photo']) ?>" alt="The place after the cleanup">
      </div>
    <?php endif; ?>
  </div>

  <div>
    <?php if ($next): ?>
    <form class="card" method="post" enctype="multipart/form-data" action="<?= e(url('collector/task_update.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="report_id" value="<?= (int)$id ?>">
      <input type="hidden" name="new_status" value="<?= e($next) ?>">
      <h2><?= $next === 'In Progress' ? 'Start this task' : 'Finish this task' ?></h2>
      <p class="muted"><?= $next === 'In Progress' ? 'The citizen sees that you are on the way.' : 'A photo of the clean place is required.' ?></p>
      <?php if ($next === 'Completed'): ?>
        <label for="report-photo">Proof photo</label>
        <input id="report-photo" name="proof" type="file" accept="image/jpeg,image/png,image/webp" required>
        <span class="hint">JPG, PNG or WEBP, at most 2 MB.</span>
        <img id="photo-preview" class="photo-full mt-1" alt="Preview of the proof photo" hidden>
      <?php endif; ?>
      <label for="note">Note (optional)</label>
      <textarea id="note" name="note" maxlength="200"></textarea>
      <div class="form-foot"><button class="btn btn-block" type="submit">Set to <?= e($next) ?></button></div>
    </form>
    <?php endif; ?>
    <div class="card">
      <h2>Status timeline</h2>
      <ol class="timeline">
        <?php foreach ($timeline as $row): ?>
          <li><strong><?= e($row['new_status']) ?></strong><time><?= e(fmt_date($row['changed_at'])) ?></time><p><?= e($row['remark']) ?></p></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

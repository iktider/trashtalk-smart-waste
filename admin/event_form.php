<?php
/**
 * FILE    : admin/event_form.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Create or edit a clean-up event.   ?id=... edits, no id creates.
 * TABLES  : cleanup_events (+ read-only: event_participants, trashtalk_main.areas)
 * STATUS  : DONE (Member 4)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo    = db_engage();
$id     = (int)get('id');
$areas  = db_main()->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll(PDO::FETCH_KEY_PAIR);
$form   = ['title' => '', 'description' => '', 'area_id' => 0, 'event_date' => '', 'max_volunteers' => '20'];
$joined = 0;
$oldDate = '';
if ($id > 0) {
    $st = $pdo->prepare("SELECT title, description, area_id, DATE_FORMAT(event_date, '%Y-%m-%dT%H:%i') AS event_date, max_volunteers FROM cleanup_events WHERE event_id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { flash_set('error', 'That event does not exist.'); redirect('admin/events.php'); }
    $form    = $row;
    $oldDate = $row['event_date'];
    $st = $pdo->prepare('SELECT COUNT(*) FROM event_participants WHERE event_id = ?');
    $st->execute([$id]);
    $joined = (int)$st->fetchColumn();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $form = ['title' => post('title'), 'description' => post('description'), 'area_id' => (int)post('area_id'),
             'event_date' => substr(post('event_date'), 0, 16), 'max_volunteers' => post('max_volunteers')];
    $date = DateTime::createFromFormat('!Y-m-d\TH:i', $form['event_date']);

    if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 150) $errors[] = 'Title must be between 3 and 150 characters.';
    if (mb_strlen($form['description']) > 2000)                           $errors[] = 'Description can have at most 2000 characters.';
    if (!isset($areas[$form['area_id']]))                                 $errors[] = 'Choose an area.';
    if (!$date || $date->format('Y-m-d\TH:i') !== $form['event_date'])    $errors[] = 'Choose a valid date and time.';
    elseif ($form['event_date'] !== $oldDate && $date <= new DateTime())  $errors[] = 'The event must be in the future.';
    if (!ctype_digit($form['max_volunteers']) || (int)$form['max_volunteers'] < 1 || (int)$form['max_volunteers'] > 10000) $errors[] = 'Max volunteers must be a whole number of 1 or more.';
    elseif ((int)$form['max_volunteers'] < $joined)                       $errors[] = "$joined citizens already joined, so max volunteers cannot be lower.";

    if (!$errors) {
        $values = [$form['title'], $form['description'] ?: null, $form['area_id'], $date->format('Y-m-d H:i:s'), (int)$form['max_volunteers']];
        if ($id > 0) {
            $values[] = $id;
            $pdo->prepare('UPDATE cleanup_events SET title = ?, description = ?, area_id = ?, event_date = ?, max_volunteers = ? WHERE event_id = ?')->execute($values);
        } else {
            $values[] = current_id();
            $pdo->prepare('INSERT INTO cleanup_events (title, description, area_id, event_date, max_volunteers, created_by) VALUES (?, ?, ?, ?, ?, ?)')->execute($values);
        }
        flash_set('success', 'Event "' . $form['title'] . '" saved.');
        redirect('admin/events.php');
    }
}

$pageTitle = $id > 0 ? 'Edit Event' : 'Add Event';
$extraCss  = ['engage.css'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= $id > 0 ? 'Edit event' : 'Add event' ?></h1></div>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="card form-narrow" action="<?= e(url('admin/event_form.php' . ($id > 0 ? '?id=' . $id : ''))) ?>">
  <?= csrf_field() ?>
  <div class="form-cols">
    <div class="full"><label for="title">Title</label><input id="title" name="title" type="text" maxlength="150" required value="<?= e($form['title']) ?>" placeholder="Mirpur lake clean-up"></div>
    <div><label for="area_id">Area</label>
      <select id="area_id" name="area_id" required><option value="">Choose an area</option>
        <?php foreach ($areas as $aid => $aname): ?><option value="<?= (int)$aid ?>"<?= (int)$form['area_id'] === (int)$aid ? ' selected' : '' ?>><?= e($aname) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="event_date">Date and time</label><input id="event_date" name="event_date" type="datetime-local" required value="<?= e($form['event_date']) ?>"></div>
    <div><label for="max_volunteers">Max volunteers</label><input id="max_volunteers" name="max_volunteers" type="number" min="<?= (int)max(1, $joined) ?>" max="10000" required value="<?= e($form['max_volunteers']) ?>">
      <?php if ($joined): ?><span class="hint"><?= (int)$joined ?> joined already.</span><?php endif; ?></div>
    <div class="full"><label for="description">Description</label><textarea id="description" name="description" maxlength="2000"><?= e($form['description']) ?></textarea></div>
  </div>
  <div class="form-foot">
    <button class="btn" type="submit">Save event</button>
    <a class="btn btn-secondary" href="<?= e(url('admin/events.php')) ?>">Cancel</a>
  </div>
</form>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

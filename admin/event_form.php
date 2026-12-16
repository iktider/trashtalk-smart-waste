<?php
/**
 * FILE    : admin/event_form.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page and POST action
 * PURPOSE : Create or edit a community clean-up event.
 * TABLES  : trashtalk_engage.cleanup_events, trashtalk_main.areas
 * USES    : auth.php, database.php, functions.php
 * TODO    :
 *   1. Collect title, description, area, date/time and maximum volunteers.
 *   2. Validate the selected area and require a future event date.
 *   3. Save created_by as the current administrator for new events.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo = db_engage();
$eventId = (int) get('id');
$event = null;

if ($eventId > 0) {
    $statement = $pdo->prepare('SELECT * FROM cleanup_events WHERE event_id = ?');
    $statement->execute([$eventId]);
    $event = $statement->fetch();

    if (!$event) {
        flash_set('error', 'Event not found.');
        redirect('admin/events.php');
    }
}

$formValues = [
    'title' => $event['title'] ?? '',
    'description' => $event['description'] ?? '',
    'area_id' => $event['area_id'] ?? '',
    'event_date' => isset($event['event_date'])
        ? date('Y-m-d\TH:i', strtotime($event['event_date']))
        : '',
    'max_volunteers' => $event['max_volunteers'] ?? 20,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $formValues = [
        'title' => post('title'),
        'description' => post('description'),
        'area_id' => (int) post('area_id'),
        'event_date' => post('event_date'),
        'max_volunteers' => (int) post('max_volunteers'),
    ];

    try {
        $titleLength = function_exists('mb_strlen')
            ? mb_strlen($formValues['title'], 'UTF-8')
            : strlen($formValues['title']);
        $dateValue = str_replace('T', ' ', (string) $formValues['event_date']);
        $dateTimestamp = strtotime($dateValue);

        if ($formValues['title'] === '' || $titleLength > 150) {
            throw new RuntimeException('Enter an event title of no more than 150 characters.');
        }
        if ((int) $formValues['area_id'] <= 0) {
            throw new RuntimeException('Choose a valid area.');
        }
        if ($dateTimestamp === false || $dateTimestamp <= time()) {
            throw new RuntimeException('Choose a valid future date and time.');
        }
        if ((int) $formValues['max_volunteers'] < 1) {
            throw new RuntimeException('The maximum number of volunteers must be at least 1.');
        }

        $areaStatement = db_main()->prepare('SELECT COUNT(*) FROM areas WHERE area_id = ?');
        $areaStatement->execute([(int) $formValues['area_id']]);
        if ((int) $areaStatement->fetchColumn() !== 1) {
            throw new RuntimeException('The selected area does not exist.');
        }

        if ($eventId > 0) {
            $participantCount = $pdo->prepare(
                'SELECT COUNT(*) FROM event_participants WHERE event_id = ?'
            );
            $participantCount->execute([$eventId]);
            if ((int) $formValues['max_volunteers'] < (int) $participantCount->fetchColumn()) {
                throw new RuntimeException('Maximum volunteers cannot be lower than the number already registered.');
            }

            $pdo->prepare(
                'UPDATE cleanup_events
                    SET title = ?, description = ?, area_id = ?, event_date = ?, max_volunteers = ?
                  WHERE event_id = ?'
            )->execute([
                $formValues['title'],
                $formValues['description'],
                (int) $formValues['area_id'],
                $dateValue,
                (int) $formValues['max_volunteers'],
                $eventId,
            ]);
        } else {
            $pdo->prepare(
                'INSERT INTO cleanup_events
                    (title, description, area_id, event_date, max_volunteers, created_by)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                $formValues['title'],
                $formValues['description'],
                (int) $formValues['area_id'],
                $dateValue,
                (int) $formValues['max_volunteers'],
                current_id(),
            ]);
        }

        flash_set('success', 'Event saved successfully.');
        redirect('admin/events.php');
    } catch (Throwable $exception) {
        flash_set(
            'error',
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Could not save the event. Please check the information and try again.'
        );
    }
}

$areas = db_main()->query('SELECT area_id, area_name FROM areas ORDER BY area_name')->fetchAll();
$pageTitle = $eventId > 0 ? 'Edit Event' : 'Create Event';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<h1><?= e($pageTitle) ?></h1>
<section class="engage-card">
  <form method="post">
    <?= csrf_field() ?>
    <label>
      Event title
      <input name="title" maxlength="150" required value="<?= e($formValues['title']) ?>">
    </label>
    <label>
      Description
      <textarea name="description" rows="4"><?= e($formValues['description']) ?></textarea>
    </label>
    <div class="form-row">
      <label>
        Area
        <select name="area_id" required>
          <option value="">Choose area</option>
          <?php foreach ($areas as $area): ?>
            <option value="<?= e($area['area_id']) ?>" <?= (int) $formValues['area_id'] === (int) $area['area_id'] ? 'selected' : '' ?>>
              <?= e($area['area_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        Date and time
        <input type="datetime-local" name="event_date" required value="<?= e($formValues['event_date']) ?>">
      </label>
      <label>
        Maximum volunteers
        <input type="number" name="max_volunteers" min="1" required value="<?= e($formValues['max_volunteers']) ?>">
      </label>
    </div>
    <button class="btn" type="submit">Save event</button>
    <a class="btn btn-secondary" href="<?= e(url('admin/events.php')) ?>">Cancel</a>
  </form>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

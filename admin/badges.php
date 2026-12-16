<?php
/**
 * FILE    : admin/badges.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page and POST action
 * PURPOSE : Manage badge definitions and see how many citizens earned each badge.
 * TABLES  : trashtalk_engage.badges, user_badges
 * USES    : auth.php, database.php, functions.php
 * TODO    :
 *   1. List badge definitions and earned counts.
 *   2. Add and edit badge name, criteria and points threshold.
 *   3. Delete only badges that have not been earned.
 *   4. A zero points threshold identifies an event-attendance badge.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pdo = db_engage();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $badgeId = (int) post('badge_id');
    $action = post('action');

    try {
        if ($action === 'save') {
            $name = post('badge_name');
            $criteria = post('criteria');
            $pointsRequired = (int) post('points_required');
            $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);

            if ($name === '' || $nameLength > 50 || $pointsRequired < 0) {
                throw new RuntimeException('Enter a badge name (up to 50 characters) and a non-negative points threshold.');
            }

            if ($badgeId > 0) {
                $pdo->prepare(
                    'UPDATE badges SET badge_name = ?, criteria = ?, points_required = ? WHERE badge_id = ?'
                )->execute([$name, $criteria, $pointsRequired, $badgeId]);
            } else {
                $pdo->prepare(
                    'INSERT INTO badges (badge_name, criteria, points_required) VALUES (?, ?, ?)'
                )->execute([$name, $criteria, $pointsRequired]);
            }

            flash_set('success', 'Badge saved.');
        } elseif ($action === 'delete') {
            if ($badgeId <= 0) {
                throw new RuntimeException('Choose a valid badge.');
            }

            $pdo->beginTransaction();
            $badgeStatement = $pdo->prepare('SELECT badge_id FROM badges WHERE badge_id = ? FOR UPDATE');
            $badgeStatement->execute([$badgeId]);
            if (!$badgeStatement->fetchColumn()) {
                throw new RuntimeException('Badge not found.');
            }

            $earnedStatement = $pdo->prepare('SELECT COUNT(*) FROM user_badges WHERE badge_id = ?');
            $earnedStatement->execute([$badgeId]);

            if ((int) $earnedStatement->fetchColumn() > 0) {
                throw new RuntimeException('This badge has already been earned. Edit its details instead of deleting it.');
            }

            $pdo->prepare('DELETE FROM badges WHERE badge_id = ?')->execute([$badgeId]);
            $pdo->commit();
            flash_set('success', 'Badge deleted.');
        } else {
            throw new RuntimeException('Invalid badge action.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set(
            'error',
            $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Could not save the badge. Check that its name is unique.'
        );
    }

    redirect('admin/badges.php');
}

$editBadge = null;
if (isset($_GET['edit'])) {
    $editStatement = $pdo->prepare('SELECT * FROM badges WHERE badge_id = ?');
    $editStatement->execute([(int) $_GET['edit']]);
    $editBadge = $editStatement->fetch();
}

$badges = $pdo->query(
    'SELECT b.*, COUNT(ub.user_id) AS earned_count
       FROM badges b
       LEFT JOIN user_badges ub ON ub.badge_id = b.badge_id
      GROUP BY b.badge_id
      ORDER BY b.points_required, b.badge_name'
)->fetchAll();

$pageTitle = 'Manage Badges';
$extraCss = ['engage.css'];
$extraJs = ['notifications.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Badge definitions</h1>
<section class="engage-card">
  <h2><?= $editBadge ? 'Edit badge' : 'Add badge' ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="badge_id" value="<?= e($editBadge['badge_id'] ?? 0) ?>">
    <label>
      Badge name
      <input name="badge_name" maxlength="50" required value="<?= e($editBadge['badge_name'] ?? '') ?>">
    </label>
    <label>
      Criteria
      <input name="criteria" maxlength="255" value="<?= e($editBadge['criteria'] ?? '') ?>">
    </label>
    <label>
      Points required
      <input type="number" min="0" name="points_required" required value="<?= e($editBadge['points_required'] ?? 0) ?>">
      <small>Use 0 for an event-attendance badge; it is awarded when an administrator confirms attendance.</small>
    </label>
    <button class="btn" type="submit">Save badge</button>
    <?php if ($editBadge): ?>
      <a class="btn btn-secondary" href="<?= e(url('admin/badges.php')) ?>">Cancel</a>
    <?php endif; ?>
  </form>
</section>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Badge</th><th>Criteria</th><th>Points</th><th>Earned by</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($badges as $badge): ?>
        <tr>
          <td><?= e($badge['badge_name']) ?></td>
          <td><?= e($badge['criteria']) ?></td>
          <td><?= e($badge['points_required']) ?></td>
          <td><?= e($badge['earned_count']) ?></td>
          <td>
            <a href="<?= e(url('admin/badges.php?edit=' . $badge['badge_id'])) ?>">Edit</a>
            <form class="inline-form" method="post" onsubmit="return confirm('Delete this badge?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="badge_id" value="<?= e($badge['badge_id']) ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$badges): ?>
        <tr><td colspan="5">No badges have been configured.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

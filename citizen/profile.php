<?php
/**
 * FILE    : citizen/profile.php
 * OWNER   : Member 1
 * WHO     : Citizen (logged in)
 * KIND    : page
 * PURPOSE : The citizen sees their account details and can change their name and password.
 * TABLES  : users (+ read-only: waste_reports, rewards)
 * USES    : includes/auth.php (check_password, hash_password), includes/functions.php (validate_new_password),
 *           includes/rewards_helper.php (get_balance)
 * STATUS  : DONE (Member 1)
 *
 * The email cannot be changed here (it is the login name and the password-reset address).
 * Changing the password needs the CURRENT password. 5 wrong current passwords lock that form for 60 seconds.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rewards_helper.php';
require_login(ROLE_USER);

const PW_MAX_TRIES    = 5;
const PW_LOCK_SECONDS = 60;

$pdo = db_main();
$uid = current_id();

$st = $pdo->prepare('SELECT name, email, password_hash, created_at FROM users WHERE user_id = ?');
$st->execute([$uid]);
$user = $st->fetch();
if (!$user) {                       // the row vanished: end the session
    logout_with_message('error', 'Your account could not be found.');
}

$nameErrors = [];
$passErrors = [];
$nameValue  = $user['name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    /* ---------- change name ---------- */
    if ($action === 'name') {
        $nameValue = post('name');
        $len = function_exists('mb_strlen') ? mb_strlen($nameValue) : strlen($nameValue);
        if ($len < 2 || $len > 100) {
            $nameErrors[] = 'Name must be between 2 and 100 characters.';
        } else {
            $pdo->prepare('UPDATE users SET name = ? WHERE user_id = ?')->execute([$nameValue, $uid]);
            $_SESSION['name'] = $nameValue;                 // the menu shows the new name at once
            flash_set('success', 'Your name was updated.');
            redirect('citizen/profile.php');
        }
    }

    /* ---------- change password ---------- */
    if ($action === 'password') {
        $current  = (string)($_POST['current'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm'] ?? '');
        $waitLeft = (int)($_SESSION['pw_lock_until'] ?? 0) - time();

        if ($waitLeft > 0) {
            $passErrors[] = "Too many wrong attempts. Please wait $waitLeft seconds.";
        } elseif (!check_password($current, $user['password_hash'])) {
            $passErrors[] = 'Your current password is wrong.';
            $_SESSION['pw_fail'] = (int)($_SESSION['pw_fail'] ?? 0) + 1;
            if ($_SESSION['pw_fail'] >= PW_MAX_TRIES) {
                $_SESSION['pw_fail']       = 0;
                $_SESSION['pw_lock_until'] = time() + PW_LOCK_SECONDS;
            }
        } else {
            $passErrors = validate_new_password($password, $confirm);
            if (!$passErrors && $password === $current) {
                $passErrors[] = 'The new password must be different from the current one.';
            }
            if (!$passErrors) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                    ->execute([hash_password($password), $uid]);
                unset($_SESSION['pw_fail'], $_SESSION['pw_lock_until']);
                session_regenerate_id(true);
                flash_set('success', 'Your password was changed.');
                redirect('citizen/profile.php');
            }
        }
    }
}

/* ---------- small summary numbers ---------- */
$st = $pdo->prepare('SELECT COUNT(*) FROM waste_reports WHERE user_id = ?');
$st->execute([$uid]);
$reportCount = (int)$st->fetchColumn();

$pageTitle = 'My Profile';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <h1>My profile</h1>
</div>

<div class="kv">
  <div><small>Member since</small><strong style="font-size:1rem"><?= e(fmt_date($user['created_at'], 'd M Y')) ?></strong></div>
  <div><small>Reports submitted</small><strong><?= (int)$reportCount ?></strong></div>
  <div><small>Eco points</small><strong><?= (int)get_balance($uid) ?></strong></div>
</div>

<div class="grid">
  <div class="card">
    <h3>Account details</h3>
    <?php foreach ($nameErrors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" action="<?= e(url('citizen/profile.php')) ?>" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="name">

      <label for="name">Full name</label>
      <input id="name" name="name" type="text" value="<?= e($nameValue) ?>" maxlength="100" required>

      <label for="email">Email (cannot be changed)</label>
      <input id="email" type="email" value="<?= e($user['email']) ?>" disabled>

      <p><button class="btn" type="submit">Save name</button></p>
    </form>
  </div>

  <div class="card">
    <h3>Change password</h3>
    <?php foreach ($passErrors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" action="<?= e(url('citizen/profile.php')) ?>" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">

      <label for="current">Current password</label>
      <input id="current" name="current" type="password" autocomplete="current-password" required>

      <label for="password">New password</label>
      <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
      <small class="auth-help">At least 8 characters, with a letter and a number.</small>

      <label for="confirm">Confirm new password</label>
      <input id="confirm" name="confirm" type="password" data-match="#password" autocomplete="new-password" required>

      <p><button class="btn" type="submit">Change password</button></p>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

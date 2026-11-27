<?php
/**
 * FILE    : reset_password.php
 * OWNER   : Member 1
 * WHO     : Anyone with a valid reset link
 * KIND    : page
 * PURPOSE : Set a new password using the token from forgot_password.php.
 * TABLES  : password_resets, users
 * USES    : includes/auth.php (hash_password), includes/functions.php (validate_new_password)
 * STATUS  : DONE (Member 1)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$email = null;     // email the token belongs to (null = token not valid)
$errors = [];

/** Returns the email of a valid, unexpired token, or null. */
function find_reset_email(string $token): ?string
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $st = db_main()->prepare('SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW()');
    $st->execute([hash('sha256', $token)]);
    $email = $st->fetchColumn();
    return $email === false ? null : (string)$email;
}

$email = find_reset_email($token);

if ($email !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm'] ?? '');
    $errors   = validate_new_password($password, $confirm);

    if (!$errors) {
        $pdo = db_main();
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE email = ?')->execute([hash_password($password), $email]);
        $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);        // token works only once
        $pdo->commit();
        unset($_SESSION['login_fail'], $_SESSION['login_lock_until']);
        flash_set('success', 'Your password was changed. You can log in now.');
        redirect('login.php');
    }
}

$pageTitle = 'Reset Password';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <h1>Choose a new password</h1>

    <?php if ($email === null): ?>
      <div class="alert alert-error">This reset link is invalid, already used or expired.</div>
      <div class="auth-links">
        <a href="<?= e(url('forgot_password.php')) ?>">Request a new link</a>
        <a href="<?= e(url('login.php')) ?>">&larr; Back to login</a>
      </div>
    <?php else: ?>
      <p class="auth-sub">For the account <strong><?= e($email) ?></strong></p>

      <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" action="<?= e(url('reset_password.php')) ?>" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <label for="password">New password</label>
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required autofocus>
        <small class="auth-help">At least 8 characters, with a letter and a number.</small>

        <label for="confirm">Confirm new password</label>
        <input id="confirm" name="confirm" type="password" data-match="#password" autocomplete="new-password" required>

        <button class="btn btn-block" type="submit">Change password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

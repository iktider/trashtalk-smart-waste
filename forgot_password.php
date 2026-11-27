<?php
/**
 * FILE    : forgot_password.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : A citizen asks for a password reset link.
 * TABLES  : users, password_resets
 * USES    : includes/auth.php, config.php (RESET_TOKEN_MINUTES, RESET_LINK_ON_SCREEN)
 * STATUS  : DONE (Member 1)
 *
 * How the token works
 *   - A random 64-character token is made. The LINK holds the token; the DATABASE holds only
 *     its SHA-256 hash, so a leaked database cannot be used to reset passwords.
 *   - The token works once and expires after RESET_TOKEN_MINUTES.
 *   - There is no mail server, so in demo mode (RESET_LINK_ON_SCREEN = true) the link is shown on
 *     the page. Demo mode also tells a visitor whether an email exists. Turn it off for real use.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (is_logged_in()) {
    redirect(dashboard_path(current_role()));
}

$email    = '';
$error    = '';
$done     = false;     // request handled
$resetUrl = '';        // link shown on screen (demo mode only)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(post('email'));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo = db_main();
        $st  = $pdo->prepare("SELECT 1 FROM users WHERE email = ? AND status = 'active'");
        $st->execute([$email]);

        if ($st->fetchColumn()) {
            $token = bin2hex(random_bytes(32));                       // goes into the link
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);   // only the newest link works
            $pdo->prepare('INSERT INTO password_resets (email, token, expires_at)
                           VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))')
                ->execute([$email, hash('sha256', $token), RESET_TOKEN_MINUTES]);
            $pdo->commit();
            $resetUrl = url('reset_password.php?token=' . $token);
        } elseif (RESET_LINK_ON_SCREEN) {
            $error = 'No active account was found for this email.';
        }
        $done = ($error === '');
    }
}

$pageTitle = 'Forgot Password';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <h1>Forgot your password?</h1>
    <p class="auth-sub">Enter your email and we will create a reset link</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($done && $resetUrl !== '' && RESET_LINK_ON_SCREEN): ?>
      <div class="alert alert-success">
        Reset link created. It works once and expires in <?= (int)RESET_TOKEN_MINUTES ?> minutes.
      </div>
      <p><a class="btn btn-block" href="<?= e($resetUrl) ?>">Choose a new password</a></p>
      <small class="auth-help">Demo mode: there is no mail server, so the link is shown here instead of being e-mailed.</small>
    <?php elseif ($done): ?>
      <div class="alert alert-info">If this email belongs to an account, a reset link has been sent to it.</div>
    <?php else: ?>
      <form method="post" action="<?= e(url('forgot_password.php')) ?>" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="<?= e($email) ?>" maxlength="150" autocomplete="email" required autofocus>
        <button class="btn btn-block" type="submit">Create reset link</button>
      </form>
    <?php endif; ?>

    <div class="auth-links">
      <a href="<?= e(url('login.php')) ?>">&larr; Back to login</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

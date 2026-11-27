<?php
/**
 * FILE    : admin_register.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in) who knows the secret key
 * KIND    : page
 * PURPOSE : Create an administrator account. Needs ADMIN_SECRET_KEY from config/config.php.
 * TABLES  : admins
 * USES    : includes/auth.php (hash_password), includes/functions.php (validate_new_password)
 * STATUS  : DONE (Member 1)
 *
 * 5 wrong secret keys lock the form for 60 seconds (kept in the session).
 * REMEMBER: change ADMIN_SECRET_KEY in config/config.php before the final demo.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (is_logged_in()) {
    redirect(dashboard_path(current_role()));
}

const KEY_MAX_TRIES    = 5;
const KEY_LOCK_SECONDS = 60;

$username = '';
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = post('username');
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm'] ?? '');
    $key      = (string)($_POST['secret_key'] ?? '');
    $waitLeft = (int)($_SESSION['key_lock_until'] ?? 0) - time();

    if ($waitLeft > 0) {
        $errors[] = "Too many wrong secret keys. Please wait $waitLeft seconds.";
    } else {
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errors[] = 'Username must be 3 to 50 characters: letters, numbers, dot, dash or underscore.';
        }
        $errors = array_merge($errors, validate_new_password($password, $confirm));

        if (!hash_equals(ADMIN_SECRET_KEY, $key)) {
            $errors[] = 'The secret key is wrong.';
            $_SESSION['key_fail'] = (int)($_SESSION['key_fail'] ?? 0) + 1;
            if ($_SESSION['key_fail'] >= KEY_MAX_TRIES) {
                $_SESSION['key_fail']       = 0;
                $_SESSION['key_lock_until'] = time() + KEY_LOCK_SECONDS;
            }
        }
    }

    if (!$errors) {
        $pdo = db_main();
        $st  = $pdo->prepare('SELECT 1 FROM admins WHERE username = ?');
        $st->execute([$username]);
        if ($st->fetchColumn()) {
            $errors[] = 'This username is already taken.';
        } else {
            try {
                $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')
                    ->execute([$username, hash_password($password)]);
                unset($_SESSION['key_fail'], $_SESSION['key_lock_until']);
                flash_set('success', 'Administrator account created. You can log in now.');
                redirect('login.php?tab=admin');
            } catch (PDOException $ex) {
                $errors[] = $ex->getCode() === '23000'
                    ? 'This username is already taken.'
                    : 'Could not create the account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Admin Registration';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <h1>Administrator registration</h1>
    <p class="auth-sub">You need the secret key to create an admin account</p>

    <?php foreach ($errors as $err): ?>
      <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('admin_register.php')) ?>" class="needs-validation" novalidate>
      <?= csrf_field() ?>

      <label for="username">Username</label>
      <input id="username" name="username" type="text" value="<?= e($username) ?>" maxlength="50" autocomplete="username" required autofocus>

      <label for="password">Password</label>
      <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
      <small class="auth-help">At least 8 characters, with a letter and a number.</small>

      <label for="confirm">Confirm password</label>
      <input id="confirm" name="confirm" type="password" data-match="#password" autocomplete="new-password" required>

      <label for="secret_key">Secret key</label>
      <input id="secret_key" name="secret_key" type="password" autocomplete="off" required>

      <button class="btn btn-block" type="submit">Register as administrator</button>
    </form>

    <div class="auth-links">
      <span>Already an administrator? <a href="<?= e(url('login.php?tab=admin')) ?>">Login</a></span>
      <a href="<?= e(url('index.php')) ?>">&larr; Back to the home page</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * FILE    : register.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : Create a citizen account.
 * TABLES  : users, rewards (trashtalk_main; the trigger copies the rewards row to trashtalk_engage)
 * USES    : includes/auth.php (hash_password), includes/rewards_helper.php (ensure_reward_row)
 * STATUS  : DONE (Member 1)
 *
 * The user row and the rewards row are saved in ONE transaction, so a citizen can never
 * exist without a rewards row.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/rewards_helper.php';

if (is_logged_in()) {
    redirect(dashboard_path(current_role()));
}

$name  = '';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name     = post('name');
    $email    = strtolower(post('email'));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm'] ?? '');

    $len = fn(string $s): int => function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);

    if ($len($name) < 2 || $len($name) > 100) {
        $errors[] = 'Name must be between 2 and 100 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $len($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $pdo = db_main();
        $st  = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            $errors[] = 'An account with this email already exists. Try logging in.';
        }
    }

    if (!$errors) {
        $pdo = db_main();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')
                ->execute([$name, $email, hash_password($password)]);
            ensure_reward_row((int)$pdo->lastInsertId());     // rewards row (trigger copies it to the engage database)
            $pdo->commit();

            flash_set('success', 'Account created. You can log in now.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // 23000 = duplicate email saved by someone else a moment ago
            $errors[] = $ex->getCode() === '23000'
                ? 'An account with this email already exists. Try logging in.'
                : 'Could not create the account. Please try again.';
        }
    }
}

$pageTitle = 'Register';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <h1>Create your account</h1>
    <p class="auth-sub">Join TrashTalk and help keep your area clean</p>

    <?php foreach ($errors as $err): ?>
      <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('register.php')) ?>" class="needs-validation" novalidate>
      <?= csrf_field() ?>

      <label for="name">Full name</label>
      <input id="name" name="name" type="text" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required autofocus>

      <label for="email">Email address</label>
      <input id="email" name="email" type="email" value="<?= e($email) ?>" maxlength="150" autocomplete="email" required>

      <label for="password">Password</label>
      <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
      <small class="auth-help">At least 8 characters, with a letter and a number.</small>

      <label for="confirm">Confirm password</label>
      <input id="confirm" name="confirm" type="password" data-match="#password" autocomplete="new-password" required>

      <button class="btn btn-block" type="submit">Create account</button>
    </form>

    <div class="auth-links">
      <span>Already registered? <a href="<?= e(url('login.php')) ?>">Login</a></span>
      <a href="<?= e(url('index.php')) ?>">&larr; Back to the home page</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

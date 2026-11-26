<?php
/**
 * FILE    : login.php
 * OWNER   : Member 1
 * WHO     : Anyone (not logged in)
 * KIND    : page
 * PURPOSE : One login page with three tabs: Citizen, Admin, Collector.
 * TABLES  : users, admins, collectors
 * USES    : includes/auth.php (login_session, check_password), includes/functions.php
 * STATUS  : DONE (Member 1)
 *
 * How it works
 *   - The tab is chosen with ?tab=user|admin|collector (plain links, no JavaScript needed).
 *   - Citizen logs in with email, Admin with username, Collector with phone number.
 *   - Inactive citizens and collectors are blocked after the password check.
 *   - 5 wrong attempts lock the form for 60 seconds (kept in the session).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (is_logged_in()) {
    redirect(dashboard_path(current_role()));
}

const LOGIN_MAX_TRIES   = 5;
const LOGIN_LOCK_SECONDS = 60;
// A real bcrypt hash of a throw-away text. It is checked when the account does not exist,
// so a wrong username takes the same time as a wrong password.
const DUMMY_HASH = '$2y$10$0NKYDKyr8Wy0Vu/EMm9fJOEppwBoXz0ABGcIHG.Zh08qpevQJWZ4.';

$tabs = [
    ROLE_USER      => ['label' => 'Citizen',   'field' => 'Email',        'type' => 'email', 'hint' => 'you@example.com'],
    ROLE_ADMIN     => ['label' => 'Admin',     'field' => 'Username',     'type' => 'text',  'hint' => 'admin username'],
    ROLE_COLLECTOR => ['label' => 'Collector', 'field' => 'Phone number', 'type' => 'text',  'hint' => '01XXXXXXXXX'],
];

/** Find one account for the chosen role. Returns [id, name, password_hash, active] or null. */
function find_login_account(string $role, string $identifier): ?array
{
    $pdo = db_main();
    if ($role === ROLE_ADMIN) {
        $st = $pdo->prepare('SELECT admin_id AS id, username AS name, password_hash, 1 AS active FROM admins WHERE username = ?');
    } elseif ($role === ROLE_COLLECTOR) {
        $st = $pdo->prepare("SELECT collector_id AS id, name, password_hash, (status = 'active') AS active FROM collectors WHERE phone = ?");
    } else {
        $st = $pdo->prepare("SELECT user_id AS id, name, password_hash, (status = 'active') AS active FROM users WHERE email = ?");
    }
    $st->execute([$identifier]);
    $row = $st->fetch();
    return $row ?: null;
}

$role       = $_POST['role'] ?? $_GET['tab'] ?? ROLE_USER;
$role       = isset($tabs[$role]) ? $role : ROLE_USER;
$identifier = '';
$error      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $identifier = post('identifier');
    $password   = (string)($_POST['password'] ?? '');       // passwords are never trimmed
    $waitLeft   = (int)($_SESSION['login_lock_until'] ?? 0) - time();

    if ($waitLeft > 0) {
        $error = "Too many wrong attempts. Please wait $waitLeft seconds and try again.";
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please fill in both fields.';
    } else {
        $account = find_login_account($role, $identifier);
        $correct = check_password($password, $account['password_hash'] ?? DUMMY_HASH) && $account !== null;

        if (!$correct) {
            $_SESSION['login_fail'] = (int)($_SESSION['login_fail'] ?? 0) + 1;
            if ($_SESSION['login_fail'] >= LOGIN_MAX_TRIES) {
                $_SESSION['login_fail']       = 0;
                $_SESSION['login_lock_until'] = time() + LOGIN_LOCK_SECONDS;
            }
            $error = 'Wrong ' . strtolower($tabs[$role]['field']) . ' or password.';
        } elseif (!(int)$account['active']) {
            $error = 'This account is deactivated. Please contact the administrator.';
        } else {
            unset($_SESSION['login_fail'], $_SESSION['login_lock_until']);
            login_session($role, (int)$account['id'], (string)$account['name']);
            flash_set('success', 'Welcome back, ' . $account['name'] . '!');
            redirect(dashboard_path($role));
        }
    }
}

$pageTitle = 'Login';
$extraCss  = ['auth.css'];
$extraJs   = ['validation.js'];
$tab = $tabs[$role];
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="card auth-card">
    <h1>Welcome to TrashTalk</h1>
    <p class="auth-sub">Log in to continue</p>

    <div class="auth-tabs">
      <?php foreach ($tabs as $key => $t): ?>
        <a class="auth-tab<?= $key === $role ? ' active' : '' ?>" href="<?= e(url('login.php?tab=' . $key)) ?>"><?= e($t['label']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" class="needs-validation" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="role" value="<?= e($role) ?>">

      <label for="identifier"><?= e($tab['field']) ?></label>
      <input id="identifier" name="identifier" type="<?= e($tab['type']) ?>" value="<?= e($identifier) ?>"
             placeholder="<?= e($tab['hint']) ?>" autocomplete="username" required autofocus>

      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>

      <button class="btn btn-block" type="submit">Login</button>
    </form>

    <div class="auth-links">
      <?php if ($role === ROLE_USER): ?>
        <a href="<?= e(url('forgot_password.php')) ?>">Forgot your password?</a>
        <span>No account? <a href="<?= e(url('register.php')) ?>">Register as a citizen</a></span>
      <?php elseif ($role === ROLE_ADMIN): ?>
        <span>New administrator? <a href="<?= e(url('admin_register.php')) ?>">Register with the secret key</a></span>
      <?php else: ?>
        <span>Collector accounts are created by the administrator.</span>
      <?php endif; ?>
      <a href="<?= e(url('index.php')) ?>">&larr; Back to the home page</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

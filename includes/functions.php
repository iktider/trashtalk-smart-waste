<?php
/**
 * includes/functions.php  -  SHARED HELPERS (owner: Member 1)
 * Everyone uses these. Do not copy them into your own files.
 */
require_once __DIR__ . '/../config/config.php';

/** Escape output. ALWAYS wrap user data printed in HTML:  <?= e($row['name']) ?> */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Build a URL inside the project:  url('citizen/dashboard.php') */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/* ---------- flash messages (shown once, rendered by header.php) ---------- */
function flash_set(string $type, string $message): void   // $type: success | error | info
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
function flash_get(): array
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

/* ---------- CSRF protection: put csrf_field() in EVERY POST form ---------- */
function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
/** Call at the top of every POST handler. Stops the request if the token is wrong. */
function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Invalid form token. Go back, refresh the page and try again.');
    }
}

/* ---------- reading form input ---------- */
function post(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}
function get(string $key, string $default = ''): string
{
    return trim((string)($_GET[$key] ?? $default));
}

/* ---------- pagination ----------
 * $p = paginate($totalRows);   then use  "LIMIT {$p['limit']} OFFSET {$p['offset']}"
 * and print the page links with pagination_links($p).                          */
function paginate(int $totalRows, int $perPage = ITEMS_PER_PAGE): array
{
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $pages = max(1, (int)ceil($totalRows / $perPage));
    $page  = min($page, $pages);
    return ['page' => $page, 'pages' => $pages, 'limit' => $perPage,
            'offset' => ($page - 1) * $perPage, 'total' => $totalRows];
}
function pagination_links(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $query = $_GET; $html = '<nav class="pagination">';
    for ($i = 1; $i <= $p['pages']; $i++) {
        $query['page'] = $i;
        $cls = $i === $p['page'] ? ' class="active"' : '';
        $html .= '<a' . $cls . ' href="?' . e(http_build_query($query)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

/* ---------- image upload ----------
 * $name = upload_image($_FILES['photo'], UPLOAD_REPORTS_DIR, 'report');
 * Returns the saved file name (store this name in the database) or null if no file was chosen.
 * Throws RuntimeException with a readable message when the file is not allowed.     */
function upload_image(array $file, string $targetDir, string $prefix = 'img'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK)        throw new RuntimeException('Upload failed. Try again.');
    if ($file['size'] > MAX_UPLOAD_BYTES)         throw new RuntimeException('Image must be smaller than 2 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]))                  throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    if (!is_dir($targetDir)) mkdir($targetDir, 0775, true);
    $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $targetDir . $name)) throw new RuntimeException('Could not save the image.');
    return $name;
}

/* ---------- display helpers ---------- */
function status_badge(string $status): string
{
    $cls = strtolower(str_replace(' ', '-', $status));       // pending, assigned, in-progress, completed, rejected
    return '<span class="badge badge-' . e($cls) . '">' . e($status) . '</span>';
}
function fmt_date(?string $dt, string $format = 'd M Y, h:i A'): string
{
    return $dt ? date($format, strtotime($dt)) : '-';
}

/* ---------- password rule (register, reset password, admin registration all use it) ----------
 * Returns a list of error messages. An empty list means the password is accepted.            */
function validate_new_password(string $password, string $confirm): array
{
    $errors = [];
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }
    return $errors;
}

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
        http_response_code(403);              // 419 is not a real HTTP status: Apache turns it into 500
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

/* ---------- inline SVG icons ----------
 * icon('truck') returns an 18px line icon in the current text colour. The output is fixed markup (no user data). */
function icon(string $name): string
{
    static $paths = [
        'home'     => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z"/>',
        'plus'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 8.5v7M8.5 12h7"/>',
        'list'     => '<path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01"/>',
        'calendar' => '<rect x="4" y="5.5" width="16" height="14.5" rx="2"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
        'people'   => '<circle cx="9" cy="8.5" r="3.5"/><path d="M3 19.5c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5M15.5 5.3a3.4 3.4 0 0 1 0 6.4M17.5 14.4c2.1.7 3.5 2.6 3.5 5.1"/>',
        'gift'     => '<path d="M4 9h16v4H4zM5.5 13v7h13v-7M12 9v11M12 9c-5 0-5.5-5-2.5-5S12 9 12 9zM12 9c5 0 5.5-5 2.5-5S12 9 12 9z"/>',
        'rank'     => '<path d="M4 20v-7h5v7M9 20V5h6v15M15 20v-9h5v9M3 20h18"/>',
        'leaf'     => '<path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 14M5 19c2-5 5-8 9-9.5"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c.5-4 3.6-6 7.5-6s7 2 7.5 6"/>',
        'truck'    => '<path d="M3 6.5h11v10H3zM14 10h4l3 3.5v3h-7z"/><circle cx="7.5" cy="17.5" r="2"/><circle cx="17" cy="17.5" r="2"/>',
        'route'    => '<circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="6" r="2.5"/><path d="M8.5 18H15a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h6.5"/>',
        'chart'    => '<path d="M4 4v16h16M8.5 16v-4M13 16V8M17.5 16v-6"/>',
        'star'     => '<path d="M12 4l2.5 5.2 5.5.8-4 3.9 1 5.6-5-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>',
        'map'      => '<path d="M12 21s7-6.3 7-11.5A7 7 0 0 0 5 9.5C5 14.7 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'bin'      => '<path d="M4 7h16M9 7V4.5h6V7M6 7l1 13h10l1-13M10 11v5.5M14 11v5.5"/>',
        'inbox'    => '<path d="M4 13l2.5-8h11L20 13v6H4zM4 13h5l1.5 2.5h3L15 13h5"/>',
        'badge'    => '<circle cx="12" cy="9" r="5.5"/><path d="M8.5 13.5L7 21l5-2.5L17 21l-1.5-7.5"/>',
        'bell'     => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2h-15zM10 21h4"/>',
        'logout'   => '<path d="M14 4H5v16h9M10 12h10M16.5 8.5L20 12l-3.5 3.5"/>',
        'camera'   => '<path d="M4 8h4l1.5-2.5h5L16 8h4v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
    ];
    return '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** The lid colour of each waste type. A type the admin adds later gets a neutral grey lid. */
function waste_color(string $typeName): string
{
    return [
        'plastic' => '#e0a100', 'degradable' => '#4c8c2b', 'recyclable' => '#2f74b5', 'paper' => '#a9713a',
        'glass' => '#2f9c93', 'e-waste' => '#4b5563', 'hazardous' => '#c8352b',
    ][strtolower($typeName)] ?? '#8a968e';
}

/** A small bin with a coloured lid and the escaped name. The same mark means the same waste type on every page. */
function waste_mark(string $typeName, bool $withName = true): string
{
    $lid = waste_color($typeName);
    $svg = '<svg class="bin" width="18" height="20" viewBox="0 0 18 20" aria-hidden="true">'
         . '<rect x="6" y="0" width="6" height="3" rx="1" fill="' . $lid . '"/>'
         . '<rect x="0.5" y="1.8" width="17" height="5.6" rx="1.4" fill="' . $lid . '"/>'
         . '<path d="M2.5 8.6h13l-1 9.9a1.5 1.5 0 0 1-1.5 1.4H5a1.5 1.5 0 0 1-1.5-1.4z" fill="#4d5d54"/>'
         . '<path d="M6.7 11v6M9 11v6M11.3 11v6" stroke="#fff" stroke-opacity=".35"/></svg>';
    return '<span class="waste">' . $svg . ($withName ? '<span>' . e($typeName) . '</span>' : '') . '</span>';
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

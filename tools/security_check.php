<?php
/**
 * tools/security_check.php  -  CODE SECURITY SCAN + PROJECT HEALTH CHECK   (owner: Member 1)
 *
 * Run it from the command line (never from the browser):
 *     C:\xampp\php\php.exe tools\security_check.php            scan the code + check the databases
 *     C:\xampp\php\php.exe tools\security_check.php --demo     same, but the "before the demo" to-do items count as FAIL
 *     C:\xampp\php\php.exe tools\security_check.php --no-db    scan the code only
 *
 * Levels:  FAIL = must be fixed.   WARN = please check (may be a false alarm).   PASS = fine.
 * The exit code is 1 when there is at least one FAIL.
 *
 * What it checks (the team rules from the roadmap)
 *   1. Only HTML, CSS, JavaScript, PHP and SQL files; no libraries, no CDN links.
 *   2. Every POST form has csrf_field() and every POST handler calls csrf_verify().
 *   3. Every protected page calls require_login() (or a guard such as require_admin_json()).
 *   4. Every database value printed in HTML is wrapped in e().
 *   5. SQL uses prepared statements (no user input inside the SQL text).
 *   6. Nobody breaks the shared rules: status only through change_report_status(), points only through
 *      add_points(), never write to trashtalk_engage.rewards, never delete users.
 *   7. No dangerous PHP functions, no debug output.
 *   8. Project health: 12 + 11 tables, the 3 rewards triggers, the two rewards tables in sync.
 *   9. Before the demo: dev_login.php deleted, secret key and demo passwords changed.
 *
 * Changes in this version (fewer false alarms, same strictness for real problems)
 *   - UPDATE waste_reports: only the SET part is checked for "status =", not the WHERE part.
 *   - SQL text may contain $w / $where when every assignment to them is built from fixed strings (no user input),
 *     and $pg when it comes from paginate().
 *   - SQL text may contain a table-name variable (e.g. $schedTable) only when it is assigned a fixed string
 *     or chosen from a fixed list in the same file.
 *   - Integer values (ids, counts, ratings, constants, str_repeat of a literal) printed without e() are accepted.
 *   - api/ files may use any require_*(...) guard.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run this file from the command line.'); }

$opts = getopt('', ['root::', 'demo', 'no-db']);
$root = rtrim(str_replace('\\', '/', $opts['root'] ?? dirname(__DIR__)), '/');
$demo = isset($opts['demo']);

$results = [];   // [level, text]
function add(string $level, string $text): void { global $results; $results[] = [$level, $text]; }
function line_of(string $code, int $offset): int { return substr_count(substr($code, 0, $offset), "\n") + 1; }


/** "$cond ? 'text' . e($x) . (int)$n : ''" is safe when the branches hold only literals, e(...), casts and counts. */
function ternary_is_safe(string $expr): bool
{
    if (!preg_match('/(?<!\?)\?(?![?>:])/', $expr, $mm, PREG_OFFSET_CAPTURE)) return false;
    $branches = substr($expr, $mm[0][1] + 1);
    $branches = preg_replace('/\b(?:e|number_format|count|htmlspecialchars)(\((?:[^()]++|(?1))*\))/', '', $branches);   // e( ... ) with balanced brackets
    $branches = preg_replace('/\((?:int|float)\)\s*\$\w+(?:\[[^\]]*\])*/', '', $branches);                       // (int)$row['id']
    $branches = preg_replace('/\((?:int|float)\)\s*[A-Z][A-Z0-9_]+/', '', $branches);                               // (int)POINTS_PER_EVENT
    $branches = preg_replace('/\bicon\(\s*\'[^\']*\'\s*\)/', '', $branches);                                       // icon('people') = inline SVG helper
    $branches = preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"/', '', $branches);                    // 'text' and "text"
    return (bool)preg_match('/^[\s.:?]*$/', $branches);
}

/** str_repeat('literal', <number expr>) prints only the literal: safe. Several joined with "." are safe too. */
function str_repeat_is_safe(string $expr): bool
{
    if (strpos($expr, 'str_repeat(') === false) return false;
    $rest = preg_replace('/\bstr_repeat\(\s*(?:\'[^\']*\'|"[^"$]*")\s*,(?:[^()]++|(\((?:[^()]++|(?1))*\)))*\)/', '', $expr);
    return (bool)preg_match('/^[\s.]*$/', $rest);
}

/** True when every assignment to $w / $where builds the string from fixed text only (no GET/POST/get()/post()/interpolation). */
function where_vars_are_safe(string $code): bool
{
    if (!preg_match_all('/\$(?:w|where)\s*(?:\[\s*\]\s*)?\.?=(?!=)\s*([^;]+);/', $code, $m)) return false;
    foreach ($m[1] as $rhs) {
        if (preg_match('/\$_(?:GET|POST|REQUEST|COOKIE|SERVER)\b|(?<![\w>:$])(?:get|post|input)\s*\(|"[^"]*\$[^"]*"/', $rhs)) return false;
    }
    return true;
}

/** True when $name only ever receives fixed strings (literal, or a ternary / array lookup between literals). */
function table_var_is_safe(string $code, string $name): bool
{
    if (!preg_match_all('/\$' . preg_quote($name, '/') . '\s*\.?=(?!=)\s*([^;]+);/', $code, $m)) return false;
    foreach ($m[1] as $rhs) {
        if (preg_match('/\$_(?:GET|POST|REQUEST|COOKIE|SERVER)\b|(?<![\w>:$])(?:get|post|input)\s*\(/', $rhs)) return false;
        // allowed: cond ? 'a' : 'b'  (the condition can only choose between two fixed names)
        if (preg_match('/^[^?]+\?\s*\'[^\']*\'\s*:\s*\'[^\']*\'\s*$/', trim($rhs))) continue;
        // allowed: 'literal', ['a','b'][...], in_array-checked lists, constants
        $stripped = preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\$]|\\\\.)*"/', '', $rhs);
        if (!preg_match('/^[\s?:()\[\],.\w$!=<>&|-]*$/', $stripped)) return false;
        // remaining variables must not be request values: only $name-like locals are tolerated when they are lists
        if (preg_match_all('/\$(\w+)/', $stripped, $vv)) {
            foreach ($vv[1] as $v) if (!preg_match('/^(?:is|tab|type|kind|mode|which|sched\w*|table\w*|isType|isArea)$/i', $v)) return false;
        }
    }
    return true;
}

/* ------------------------------------------------------------------ collect files */
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if (!$f->isFile()) continue;
    $rel = ltrim(substr(str_replace('\\', '/', $f->getPathname()), strlen($root)), '/');
    if (strpos($rel, '.git/') === 0) continue;
    $files[] = $rel;
}
sort($files);

/* ================================================================== 1. technology rule */
$allowedExt = ['php', 'css', 'js', 'sql', 'md', 'gitignore', 'gitkeep', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico'];
$bad = [];
foreach ($files as $rel) {
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    $top = explode('/', $rel)[0];
    if (strpos($rel, 'uploads/') === 0) {                                              // uploads/ may hold only images (and the .gitkeep placeholders)
        if (in_array($ext, ['php', 'phtml', 'phar', 'js', 'html', 'htm'], true))                 add('FAIL', "uploads/ holds an executable file: $rel");
        elseif (basename($rel) !== '.gitkeep' && !in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) add('FAIL', "uploads/ may hold only images and .gitkeep, found: $rel");
        continue;
    }
    if (in_array($top, ['node_modules', 'vendor'], true) || $ext === '' && basename($rel)[0] !== '.' || !in_array($ext, $allowedExt, true)) $bad[] = $rel;
}
$bad ? add('FAIL', 'Files that are not HTML/CSS/JS/PHP/SQL: ' . implode(', ', array_slice($bad, 0, 8)) . (count($bad) > 8 ? ' ...' : ''))
     : add('PASS', 'Only HTML, CSS, JavaScript, PHP and SQL files are in the project');

/* ================================================================== 2. scan every PHP file */
$publicPages = ['index.php', 'login.php', 'register.php', 'admin_register.php', 'forgot_password.php', 'reset_password.php', 'logout.php', 'dev_login.php'];
$dangerous   = ['eval', 'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen', 'unserialize', 'extract', 'assert'];
$debugFns    = ['var_dump', 'print_r', 'var_export', 'phpinfo'];
$sqlVarsOk   = ['$whereSql', '$sql', '$p', '$placeholders'];
$intKeys     = '(?:\w*_id|id|rating|total|pending|progress|completed|assigned|rejected|avg_rating|points_awarded|reward_points|points)';
$exprSafe    = ['/^e\(/', '/^\(int\)/', '/^\(float\)/', '/^csrf_field\(\)/', '/^pagination_links\(/', '/^status_badge\(/', '/^nl2br\(e\(/',
                '/^json_encode\(/', '/^date\(/', '/^count\(/', '/^\$nav(Link|IsActive)\(/', '/^\d+$/', '/^htmlspecialchars\(/', '/^number_format\(/',
                '/\?\s*([\'"][^\'"]*[\'"])\s*:\s*([\'"][^\'"]*[\'"])\s*$/',
                // integers: $id, $i, $n, $points, constants, and integer-named array keys (with optional ?? 0)
                '/^\$(?:id|i|n|points|balance|total|\w*Count|active\w+|total\w+)$/',
                '/^\$\w+\[[\x27"]' . $intKeys . '[\x27"]\](?:\s*\?\?\s*\d+)?$/',
                '/^[A-Z][A-Z0-9_]{2,}$/'];
$phpFiles = array_values(array_filter($files, fn($r) => substr($r, -4) === '.php' && strpos($r, 'uploads/') !== 0));
$counts = ['forms' => 0, 'handlers' => 0, 'protected' => 0, 'sql' => 0, 'echo' => 0];
$problems = 0;
$flag = function (string $level, string $text) use (&$problems) { if ($level === 'FAIL') $problems++; add($level, $text); };

foreach ($phpFiles as $rel) {
    if (strpos($rel, 'tools/') === 0 || strpos($rel, 'database/') === 0) continue;
    $code = file_get_contents("$root/$rel");
    $inIncludes = strpos($rel, 'includes/') === 0 || strpos($rel, 'config/') === 0;

    /* ---- forms need a CSRF field ---- */
    $forms = preg_match_all('/<form\b[^>]*\bmethod\s*=\s*["\']post["\']/i', $code);
    if ($forms) {
        $counts['forms'] += $forms;
        $csrf = substr_count($code, 'csrf_field()');
        if ($csrf < $forms) $flag('FAIL', "$rel: $forms POST form(s) but only $csrf csrf_field()");
    }
    /* ---- POST handlers need csrf_verify() ---- */
    if (!$inIncludes && preg_match('/\$_POST\b|(?<![\w>:])post\(/', $code)) {
        $counts['handlers']++;
        if (strpos($code, 'csrf_verify()') === false) $flag('FAIL', "$rel: reads POST data but never calls csrf_verify()");
    }
    /* ---- protected pages need require_login() (api/ files may use another require_*() guard) ---- */
    if (!$inIncludes && !in_array($rel, $publicPages, true)) {
        $counts['protected']++;
        $guarded = strpos($code, 'require_login(') !== false
                || (strpos($rel, 'api/') === 0 && (
                        preg_match('/\brequire_(?!once\b)\w+\s*\(/', $code)                                   // any require_*() guard
                        || preg_match('/\bcurrent_role\s*\(|\$_SESSION\s*\[\s*[\'"]role[\'"]\s*\]/', $code)    // or a manual role check ...
                           && preg_match('/\b(?:401|403)\b|Unauthorized|Forbidden/i', $code)));                   // ... that answers 401/403
        if (!$guarded) $flag('FAIL', "$rel: protected page without require_login()");
    }
    /* ---- user input printed directly ---- */
    if (preg_match_all('/\b(echo|print)\b[^;]*\$_(GET|POST|REQUEST|COOKIE)\b[^;]*;/', $code, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) if (!preg_match('/\be\(|htmlspecialchars|json_encode|\(int\)/', $hit[0]))
            $flag('FAIL', "$rel:" . line_of($code, $hit[1]) . ' prints user input without e()');
    }
    /* ---- <?= ... ?> output escaping (heuristic) ---- */
    if (preg_match_all('/<\?=\s*(.+?)\s*\?>/s', $code, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[1] as $hit) {
            $counts['echo']++;
            $expr = trim(preg_replace('/\s+/', ' ', $hit[0]));
            $ok = false; foreach ($exprSafe as $re) if (preg_match($re, $expr)) { $ok = true; break; }
            if (!$ok && str_repeat_is_safe($expr)) $ok = true;
            if (!$ok && preg_match('/(?<!\?)\?(?![?>:])/', $expr)) $ok = ternary_is_safe($expr);
            if (!$ok) $flag('WARN', "$rel:" . line_of($code, $hit[1]) . " check escaping of: <?= " . (strlen($expr) > 60 ? substr($expr, 0, 57) . '...' : $expr) . ' ?>');
        }
    }
    /* ---- tokens: dangerous functions, debug output, SQL calls ---- */
    $tokens = token_get_all($code);
    $n = count($tokens);
    $prevSig = null;
    for ($i = 0; $i < $n; $i++) {
        $t = $tokens[$i];
        if (is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) continue;
        if (is_array($t) && $t[0] === T_EVAL) $flag('FAIL', "$rel:{$t[2]} dangerous construct eval()");
        if ($t === '`') $flag('FAIL', "$rel: backticks run shell commands");
        if (is_array($t) && $t[0] === T_STRING && ($tokens[$i + 1] ?? null) === '(') {
            $isCall = !(is_array($prevSig) && in_array($prevSig[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true));
            $name = strtolower($t[1]);
            if ($isCall && in_array($name, $dangerous, true))  $flag('FAIL', "$rel:{$t[2]} dangerous function $name()");
            if ($isCall && in_array($name, $debugFns, true))   $flag('WARN', "$rel:{$t[2]} debug output $name() - remove before the demo");
            if ($isCall && in_array($name, ['md5', 'sha1'], true)) $flag('WARN', "$rel:{$t[2]} $name() is not safe for passwords (use hash_password())");
            if ($isCall && $name === 'move_uploaded_file' && $rel !== 'includes/functions.php') $flag('WARN', "$rel:{$t[2]} use upload_image() for uploads");
            /* SQL call:  ->query( ->exec( ->prepare( */
            if (is_array($prevSig) && $prevSig[0] === T_OBJECT_OPERATOR && in_array($name, ['query', 'exec', 'prepare'], true)) {
                $depth = 0; $sqlText = ''; $vars = [];
                for ($j = $i + 1; $j < $n; $j++) {
                    $u = $tokens[$j];
                    if ($u === '(') $depth++;
                    elseif ($u === ')') { $depth--; if ($depth === 0) break; }
                    elseif (is_array($u)) {
                        if (in_array($u[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) $sqlText .= ' ' . $u[1];
                        if ($u[0] === T_VARIABLE) $vars[] = $u[1];
                    }
                }
                $counts['sql']++;
                foreach (array_unique($vars) as $v) {
                    if (in_array($v, $sqlVarsOk, true)) continue;
                    if (in_array($v, ['$w', '$where'], true) && where_vars_are_safe($code)) continue;     // built from fixed strings only
                    if ($v === '$pg' && preg_match('/\$pg\s*=\s*paginate\(/', $code)) continue;            // limit/offset come from paginate()
                    if (preg_match('/^\$\w*(?:table|Table|tbl)\w*$/', $v) && table_var_is_safe($code, substr($v, 1))) continue;   // fixed table name
                    $flag('FAIL', "$rel:{$t[2]} SQL contains the variable $v - use a ? placeholder (allowed in SQL text: " . implode(', ', $sqlVarsOk) . ')');
                }
                $srcLine = explode("\n", $code)[$t[2] - 1] ?? '';
                preg_match('/(\$\w+|db_engage\(\)|db_main\(\))\s*->\s*' . preg_quote($t[1], '/') . '\s*\(/', $srcLine, $obj);
                $objName = $obj[1] ?? '';
                $usesEngage = $objName === 'db_engage()'
                    || ($objName !== '' && $objName[0] === '$' && preg_match('/' . preg_quote($objName, '/') . '\s*=\s*db_engage\(\)/', $code)
                        && !preg_match('/' . preg_quote($objName, '/') . '\s*=\s*db_main\(\)/', $code));
                if (preg_match('/\bDELETE\s+FROM\s+users\b/i', $sqlText))
                    $flag('FAIL', "$rel:{$t[2]} deletes users - deactivate them instead (status = inactive)");
                // only the SET part counts: "UPDATE waste_reports SET points_awarded=? WHERE ... AND status='Completed'" is fine
                if ($rel !== 'includes/report_helper.php'
                    && preg_match('/\bUPDATE\s+waste_reports\s+SET\s+((?:(?!\bWHERE\b).)*)/is', $sqlText, $um)
                    && preg_match('/\bstatus\s*=/i', $um[1]))
                    $flag('FAIL', "$rel:{$t[2]} changes waste_reports.status directly - use change_report_status()");
                if (preg_match('/\b(INSERT\s+(IGNORE\s+)?INTO|UPDATE|DELETE\s+FROM)\s+trashtalk_engage\.rewards\b/i', $sqlText)
                    || ($usesEngage && preg_match('/\b(INSERT\s+(IGNORE\s+)?INTO|UPDATE|DELETE\s+FROM)\s+rewards\b/i', $sqlText) && strpos($sqlText, 'trashtalk_main') === false))
                    $flag('FAIL', "$rel:{$t[2]} writes to trashtalk_engage.rewards - only the triggers may do that");
                if ($rel !== 'includes/rewards_helper.php' && preg_match('/\b(UPDATE|DELETE\s+FROM)\s+(trashtalk_main\.)?rewards\b/i', $sqlText))
                    $flag('WARN', "$rel:{$t[2]} changes the rewards table - use add_points() / deduct_points()");
                if ($rel !== 'includes/rewards_helper.php' && preg_match('/\bINSERT\s+(IGNORE\s+)?INTO\s+(trashtalk_engage\.)?points_ledger\b/i', $sqlText))
                    $flag('WARN', "$rel:{$t[2]} writes points_ledger directly - add_points() does that");
            }
        }
        $prevSig = $t;
    }
}
$counts['php'] = count($phpFiles);
if (!$problems) add('PASS', "Code scan: {$counts['php']} PHP files, {$counts['forms']} POST forms, {$counts['handlers']} POST handlers, {$counts['protected']} protected pages, {$counts['sql']} SQL calls, {$counts['echo']} printed values: no rule broken");

/* ================================================================== 3. CSS / JS: no libraries from the internet */
$extBad = 0;
foreach ($files as $rel) {
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    if (!in_array($ext, ['php', 'css', 'js'], true) || strpos($rel, 'tools/') === 0 || strpos($rel, 'uploads/') === 0) continue;
    $code = file_get_contents("$root/$rel");
    if (preg_match_all('/(<script[^>]+src\s*=|<link[^>]+href\s*=|@import\s+(url\()?|\burl\(\s*|\bfetch\(\s*|\bimport\s*\(\s*|\bsrc\s*=\s*)["\']?\s*(https?:)?\/\//i', $code, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) { $extBad++; add('FAIL', "$rel:" . line_of($code, $hit[1]) . ' loads a file from the internet (no CDN / libraries allowed)'); }
    }
    if ($ext === 'js' && preg_match_all('/(\beval\s*\(|\bdocument\.write\s*\(|\.innerHTML\s*=|\.outerHTML\s*=)/', $code, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) add('WARN', "$rel:" . line_of($code, $hit[1]) . " {$hit[0]} can open an XSS hole - prefer textContent");
    }
}
if (!$extBad) add('PASS', 'No CDN or library is loaded from the internet');

/* ================================================================== 4. project health + pre-demo list (needs the databases) */
$todo = $demo ? 'FAIL' : 'WARN';
$todoSuffix = $demo ? '' : ' (do this before the demo; run with --demo to enforce)';
if (is_file("$root/dev_login.php")) add($todo, 'dev_login.php still exists - delete it' . $todoSuffix); else add('PASS', 'dev_login.php is deleted');
if (is_file("$root/setup") || is_dir("$root/setup")) add('WARN', 'A "setup" folder exists - it is not part of this project; check where it came from');

$cfg = is_file("$root/config/config.php") ? file_get_contents("$root/config/config.php") : '';
if (preg_match("/define\('ADMIN_SECRET_KEY',\s*'([^']*)'/", $cfg, $m)) {
    if ($m[1] === 'TrashTalk@2026') add($todo, 'ADMIN_SECRET_KEY still has the default value - change it in config/config.php' . $todoSuffix);
    else add('PASS', 'ADMIN_SECRET_KEY was changed');
}

if (!isset($opts['no-db']) && is_file("$root/config/database.php")) {
    try {
        require_once "$root/config/database.php";
        $db = db_main();
        $count = fn(string $s): int => (int)$db->query($s)->fetchColumn();
        $nm = $count("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . DB_MAIN . "'");
        $ne = $count("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . DB_ENGAGE . "'");
        add($nm === 12 && $ne === 11 ? 'PASS' : 'FAIL', "Tables: $nm in " . DB_MAIN . " (expected 12), $ne in " . DB_ENGAGE . ' (expected 11)');

        $trg = $db->query("SELECT trigger_name FROM information_schema.triggers WHERE trigger_schema = '" . DB_MAIN . "' AND event_object_table = 'rewards'")->fetchAll(PDO::FETCH_COLUMN);
        $need = ['trg_rewards_ai', 'trg_rewards_au', 'trg_rewards_ad'];
        $missing = array_diff($need, $trg);
        add($missing ? 'FAIL' : 'PASS', $missing ? 'Rewards triggers missing: ' . implode(', ', $missing) . ' (import 03_triggers.sql)' : 'The 3 rewards triggers exist (insert, update, delete)');

        $notSynced = $count("SELECT COUNT(*) FROM " . DB_MAIN . ".rewards m LEFT JOIN " . DB_ENGAGE . ".rewards e ON e.reward_id = m.reward_id
                             WHERE e.reward_id IS NULL OR e.reward_points <> m.reward_points OR e.user_id <> m.user_id");
        $orphans   = $count("SELECT COUNT(*) FROM " . DB_ENGAGE . ".rewards e LEFT JOIN " . DB_MAIN . ".rewards m ON m.reward_id = e.reward_id WHERE m.reward_id IS NULL");
        add($notSynced || $orphans ? 'FAIL' : 'PASS', $notSynced || $orphans
            ? "The two rewards tables differ: $notSynced row(s) missing or different in engage, $orphans extra row(s) in engage"
            : 'Both rewards tables hold the same rows and points (' . $count('SELECT COUNT(*) FROM ' . DB_MAIN . '.rewards') . ' rows)');

        $noRow = $count("SELECT COUNT(*) FROM " . DB_MAIN . ".users u LEFT JOIN " . DB_MAIN . ".rewards r ON r.user_id = u.user_id WHERE r.reward_id IS NULL");
        add($noRow ? 'FAIL' : 'PASS', $noRow ? "$noRow citizen(s) have no rewards row (register.php must call ensure_reward_row())" : 'Every citizen has a rewards row');

        $drift = $count("SELECT COUNT(*) FROM " . DB_MAIN . ".rewards r WHERE r.reward_points <> (SELECT COALESCE(SUM(l.points), 0) FROM " . DB_ENGAGE . ".points_ledger l WHERE l.user_id = r.user_id)");
        add($drift ? 'WARN' : 'PASS', $drift ? "$drift citizen(s): points balance differs from the sum of the points ledger (points changed without add_points()?)" : 'Every balance equals the sum of its ledger');

        /* demo passwords */
        $defaults = [
            ['admins', 'username', 'admin', 'password_hash', 'Admin@123', 'admin / Admin@123'],
            ['users', 'email', 'demo@trashtalk.test', 'password_hash', 'User@123', 'demo@trashtalk.test / User@123'],
            ['collectors', 'phone', '01700000000', 'password_hash', 'Collector@123', 'collector 01700000000 / Collector@123'],
        ];
        $stillDefault = [];
        foreach ($defaults as [$table, $col, $val, $hcol, $pw, $label]) {
            $st = $db->prepare("SELECT $hcol FROM $table WHERE $col = ?"); $st->execute([$val]);
            $h = $st->fetchColumn();
            if ($h !== false && password_verify($pw, $h)) $stillDefault[] = $label;
        }
        if ($stillDefault) add($todo, 'Demo accounts still have their default password: ' . implode('; ', $stillDefault) . ' - run tools/set_password.php' . $todoSuffix);
        else add('PASS', 'No demo account uses its default password');
    } catch (Throwable $ex) {
        add('WARN', 'Database checks skipped (' . $ex->getMessage() . ')');
    }
}

/* ------------------------------------------------------------------ print */
$order = ['FAIL' => 0, 'WARN' => 1, 'PASS' => 2];
usort($results, fn($a, $b) => $order[$a[0]] <=> $order[$b[0]]);
$tot = ['FAIL' => 0, 'WARN' => 0, 'PASS' => 0];
echo "\nTrashTalk security and health check" . ($demo ? ' (demo mode)' : '') . "\nProject: $root\n\n";
foreach ($results as [$lvl, $txt]) { $tot[$lvl]++; echo "[$lvl] $txt\n"; }
echo "\nResult: {$tot['FAIL']} FAIL, {$tot['WARN']} WARN, {$tot['PASS']} PASS\n";
exit($tot['FAIL'] ? 1 : 0);

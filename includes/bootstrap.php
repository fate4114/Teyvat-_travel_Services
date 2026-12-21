<?php
declare(strict_types=1);

$configFile = __DIR__ . '/../config/config.php';
if (!is_file($configFile)) {
    $configFile = __DIR__ . '/../config/config.sample.php';
}
$CONFIG = require $configFile;

date_default_timezone_set($CONFIG['timezone'] ?? 'Asia/Manila');

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
     . "style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
     . "script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('TEYVATSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

const SESSION_IDLE_SECONDS = 1800;
if (isset($_SESSION['user']['id'], $_SESSION['last_seen'])
    && time() - (int)$_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash'][] = ['type' => 'info', 'msg' => 'Your session expired. Please sign in again.'];
}
$_SESSION['last_seen'] = time();

function db(): PDO
{
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $CONFIG['db_host'], (int)$CONFIG['db_port'], $CONFIG['db_name']);
        try {
            $pdo = new PDO($dsn, $CONFIG['db_user'], $CONFIG['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $pdo->prepare('SET time_zone = ?')->execute([date('P')]);
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('Database connection failed. Check config/config.php and that MySQL is running (see README).');
        }
    }
    return $pdo;
}

// Bind parameters to prevent SQL injection
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach (array_values($params) as $i => $v) {
        $type = is_int($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue($i + 1, $v, $type);
    }
    $stmt->execute();
    return $stmt;
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function peso($amount): string
{
    $n = (float)$amount;
    return ($n < 0 ? '-' : '') . '₱' . number_format(abs($n), 2);
}

function fmt_date(?string $date, string $format = 'd M Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        if (basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'admin') {
            $dir = str_replace('\\', '/', dirname($dir));
        }
        $base = rtrim($dir, '/');
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Verify the form token against the session
function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your form expired or was tampered with. Go back, refresh the page and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_director(): bool
{
    return (current_user()['role'] ?? '') === 'director';
}

function login_user(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int)$row['user_id'],
        'name'  => $row['full_name'],
        'email' => $row['email'],
        'role'  => $row['role'],
    ];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    q('UPDATE users SET last_login_at = NOW() WHERE user_id = ?', [(int)$row['user_id']]);
}

function require_login(string $role): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Please sign in to continue.');
        $_SESSION['after_login'] = ['role' => $role, 'uri' => $_SERVER['REQUEST_URI'] ?? ''];
        redirect($role === 'director' ? 'admin/login.php' : 'login.php');
    }
    if ($u['role'] !== $role) {
        http_response_code(403);
        $title = 'Access denied';
        require __DIR__ . '/header.php';
        echo '<section class="panel"><h1>Access denied</h1><p>This page is for '
            . e($role === 'director' ? 'the Director' : 'customers') . ' only.</p></section>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $u;
}

function post_str(string $key, int $max = 255): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim($v);
    return mb_substr($v, 0, $max);
}

function get_str(string $key, int $max = 100): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function int_param($v): ?int
{
    if (is_int($v)) {
        return $v;
    }
    if (is_string($v) && preg_match('/^\d{1,9}$/', $v)) {
        return (int)$v;
    }
    return null;
}

function valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

function valid_name(string $s): bool
{
    return (bool)preg_match("/^[\p{L}][\p{L} .'\-]{1,99}$/u", $s);
}

function valid_phone(string $s): bool
{
    $digits = preg_replace('/\D/', '', $s);
    return (bool)preg_match('/^[0-9+\-() ]+$/', $s) && strlen($digits) >= 10 && strlen($digits) <= 13;
}

require_once __DIR__ . '/pricing.php';
require_once __DIR__ . '/passengers.php';
require_once __DIR__ . '/booking_view.php';

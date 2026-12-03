<?php
declare(strict_types=1);

/**
 * src/bootstrap.php — every page and script starts here.
 * It loads config, starts a hardened session, defines helpers and
 * installs the error handler that keeps PHP/SQL details away from users.
 */

define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', ROOT_DIR . '/public');
define('LOG_DIR', ROOT_DIR . '/logs');

/* ------------------------------------------------------------------ */
/* Configuration                                                       */
/* ------------------------------------------------------------------ */
function config(?string $path = null, $default = null)
{
    static $config = null;
    if ($config === null) {
        $file = ROOT_DIR . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Configuration missing. Copy config.sample.php to config.php and fill it in.');
        }
        $config = require $file;
    }
    if ($path === null) {
        return $config;
    }
    $value = $config;
    foreach (explode('.', $path) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set((string) config('app.timezone', 'Asia/Manila'));

/* ------------------------------------------------------------------ */
/* Error handling: users see a friendly page, real errors go to a log  */
/* ------------------------------------------------------------------ */
if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0775, true);
}
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_DIR . '/error.log');
error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    error_log(sprintf('[%s] %s in %s:%d', date('Y-m-d H:i:s'), $message, $file, $line));
    return true;
});

set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf(
        "[%s] Uncaught %s: %s in %s:%d\n%s",
        date('Y-m-d H:i:s'),
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    ));
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Error: " . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Something went wrong</title><link rel="stylesheet" href="'
        . htmlspecialchars(url('assets/css/styles.css'), ENT_QUOTES, 'UTF-8')
        . '"></head><body><main class="container narrow"><div class="card">'
        . '<h1>Something went wrong</h1><p>The request could not be completed. '
        . 'Please try again. If the problem continues, contact the administrator.</p>'
        . '<p><a class="btn" href="' . htmlspecialchars(url('index.php'), ENT_QUOTES, 'UTF-8') . '">Back to Home</a></p>'
        . '</div></main></body></html>';
    exit;
});

/* ------------------------------------------------------------------ */
/* PHPMailer (vendored so the project works without Composer)          */
/* ------------------------------------------------------------------ */
$phpmailer = ROOT_DIR . '/vendor/PHPMailer/src/PHPMailer.php';
if (is_file($phpmailer)) {
    require_once $phpmailer;
    require_once ROOT_DIR . '/vendor/PHPMailer/src/SMTP.php';
    require_once ROOT_DIR . '/vendor/PHPMailer/src/Exception.php';
}

/* ------------------------------------------------------------------ */
/* URL helpers (work both under Apache sub-folders and php -S)         */
/* ------------------------------------------------------------------ */
if (!defined('BASE_PATH')) {
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = str_replace('\\', '/', dirname($script));
    $dir = rtrim($dir, '/');
    if (str_ends_with($dir, '/api')) {
        $dir = substr($dir, 0, -4);
    }
    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }
    $configured = rtrim((string) config('app.base_url', ''), '/');
    define('BASE_PATH', $configured !== '' ? $configured : $dir);
}

function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

/* ------------------------------------------------------------------ */
/* Security headers                                                    */
/* ------------------------------------------------------------------ */
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
        . "style-src 'self'; script-src 'self'; font-src 'self'; connect-src 'self'; "
        . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/* ------------------------------------------------------------------ */
/* Hardened session                                                    */
/* ------------------------------------------------------------------ */
if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_name((string) config('security.session_name', 'PB_SESSID'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ------------------------------------------------------------------ */
/* Database                                                            */
/* ------------------------------------------------------------------ */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        config('db.host', '127.0.0.1'),
        (int) config('db.port', 3306),
        config('db.name', 'pickleball_secure'),
        config('db.charset', 'utf8mb4')
    );
    $pdo = new PDO($dsn, (string) config('db.user', 'root'), (string) config('db.pass', ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '+08:00'");
    return $pdo;
}

function db_now(): string
{
    return date('Y-m-d H:i:s');
}

function pht_format(?string $value, string $format = 'M j, Y g:i A'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    try {
        $date = new DateTimeImmutable($value, new DateTimeZone((string) config('app.timezone', 'Asia/Manila')));
        return $date->format($format);
    } catch (Throwable $e) {
        return $value;
    }
}

function pht_today(): string
{
    return date('Y-m-d');
}

/* ------------------------------------------------------------------ */
/* Output / request helpers                                            */
/* ------------------------------------------------------------------ */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function user_agent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 500);
}

function json_response($data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $key, ?string $message = null)
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

/* ------------------------------------------------------------------ */
/* CSRF                                                                */
/* ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '');
    $known = (string) ($_SESSION['csrf_token'] ?? '');
    if ($known === '' || $sent === '' || !hash_equals($known, $sent)) {
        log_activity('CSRF_REJECTED', (string) ($_POST['username'] ?? ''), 'Missing or invalid CSRF token.');
        abort_request(403, 'Security check failed', 'The form security token is missing or invalid. Go back, reload the page and try again.');
    }
}

/* ------------------------------------------------------------------ */
/* Authentication state                                                */
/* ------------------------------------------------------------------ */
function current_user(): ?array
{
    static $cached = false;
    static $user = null;
    if ($cached) {
        return $user;
    }
    $cached = true;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ? LIMIT 1');
    $stmt->execute([(string) $_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row) {
        $_SESSION = [];
        return null;
    }
    $user = $row;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Please log in first.');
        redirect('login.php');
    }
    enforce_idle_timeout();
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        log_activity('ADMIN_ACCESS_DENIED', (string) (current_user()['username'] ?? ''), 'Non-admin tried to open the dashboard.');
        abort_request(403, 'Access denied', 'You do not have permission to view this page.');
    }
}

function enforce_idle_timeout(): void
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['last_activity'])) {
        return;
    }
    // Total session budget = quiet period before the warning + the warning
    // countdown itself. Demo override: 10s + 10s countdown (the countdown
    // runs even while the user is touching the dashboard). Standard:
    // 10 minutes of inactivity, warned one minute before.
    $override = seed_params()['idle_seconds'] ?? null;
    $budget = $override !== null
        ? 2 * (int) $override
        : seed_params()['idle_minutes'] * 60;

    if (time() - (int) $_SESSION['last_activity'] > $budget) {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
            session_start();
        }
        $_SESSION['flash']['error'] = 'You were logged out because your session ended. Log in again to continue.';
        if (str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
            json_response(['error' => 'Session expired'], 401);
        }
        redirect('login.php?timeout=1');
    }
    // Only full page loads renew the session. API endpoints — such as the
    // dashboard's 60-second data poll — must not keep an expiring session
    // alive; the dedicated ping endpoint renews it explicitly.
    if (!str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        $_SESSION['last_activity'] = time();
    }
}

/* ------------------------------------------------------------------ */
/* Activity log (append-only)                                          */
/* ------------------------------------------------------------------ */
function log_activity(string $eventType, ?string $usernameTyped = null, ?string $details = null, ?string $userId = null): void
{
    try {
        if ($userId === null && !empty($_SESSION['user_id'])) {
            $userId = (string) $_SESSION['user_id'];
        }
        $stmt = db()->prepare(
            'INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $eventType,
            $usernameTyped !== null ? substr($usernameTyped, 0, 100) : null,
            $userId,
            client_ip(),
            user_agent(),
            $details,
            db_now(),
        ]);
    } catch (Throwable $e) {
        error_log('Activity log write failed: ' . $e->getMessage());
    }
}

/* ------------------------------------------------------------------ */
/* Misc                                                                */
/* ------------------------------------------------------------------ */
function mask_email(string $email): string
{
    $at = strpos($email, '@');
    if ($at === false || $at === 0) {
        return 'your email';
    }
    $name = substr($email, 0, $at);
    $domain = substr($email, $at);
    return substr($name, 0, 1) . str_repeat('*', max(2, strlen($name) - 1)) . $domain;
}

function abort_request(int $status, string $title, string $message): never
{
    http_response_code($status);
    if (str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        json_response(['error' => $message], $status);
    }
    page_header($title);
    echo '<main class="container narrow"><div class="card">'
        . '<h1>' . e($title) . '</h1><p>' . e($message) . '</p>'
        . '<p><a class="btn" href="' . e(url('index.php')) . '">Back to Home</a></p>'
        . '</div></main>';
    page_footer();
    exit;
}

require_once ROOT_DIR . '/src/seed.php';
require_once ROOT_DIR . '/src/mailer.php';
require_once ROOT_DIR . '/src/security.php';
require_once ROOT_DIR . '/src/validation.php';
require_once ROOT_DIR . '/src/otp.php';
require_once ROOT_DIR . '/src/lockout.php';
require_once ROOT_DIR . '/src/alerts.php';
require_once ROOT_DIR . '/src/layout.php';
require_once ROOT_DIR . '/src/bookings.php';

/* Idle timeout is enforced on every request, not only on protected pages. */
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
    enforce_idle_timeout();
}

<?php
declare(strict_types=1);

/**
 * Temporary self-test harness — runs the handout checklist via curl.
 * php scripts/selftest.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

$base = 'http://127.0.0.1:8080';
$cookieFile = sys_get_temp_dir() . '/pb_selftest_cookies.txt';
@unlink($cookieFile); $lastSessionId = '';
$lastSessionId = '';
$pass = 0;
$fail = 0;
$results = [];

function out(string $msg): void { echo $msg . "\n"; }
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail, $results;
    $status = $ok ? 'PASS' : 'FAIL';
    if ($ok) { $pass++; } else { $fail++; }
    $results[] = [$status, $name, $detail];
    out(sprintf("[%s] %s%s", $status, $name, $detail !== '' ? " — {$detail}" : ''));
}

function http(string $method, string $path, array $post = [], array $headers = [], bool $follow = false): array
{
    global $base, $cookieFile, $lastSessionId;
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($post) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    if ($headers) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $resp = curl_exec($ch);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $url = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    $headerStr = substr($resp, 0, $headerSize);
    $body = substr($resp, $headerSize);
    // Extract session ID from Set-Cookie header
    if (preg_match('/PB_SESSID=([^;]+)/', $headerStr, $m)) {
        $lastSessionId = $m[1];
    }
    return ['code' => $code, 'headers' => $headerStr, 'body' => $body, 'url' => $url];
}

function extractCsrf(string $html): string
{
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

function getSessionId(): string
{
    global $cookieFile, $lastSessionId;
    if ($lastSessionId !== '') { return $lastSessionId; }
    if (!file_exists($cookieFile)) { return ''; }
    $lines = file($cookieFile, FILE_IGNORE_NEW_LINES);
    foreach ($lines as $line) {
        if (strpos($line, 'PB_SESSID') !== false) {
            $parts = preg_split('/\s+/', $line);
            return end($parts);
        }
    }
    return '';
}

function readSessionVar(string $key)
{
    $sid = getSessionId();
    if (!$sid) { return null; }
    $file = 'C:\\xampp\\tmp\\sess_' . $sid;
    if (!file_exists($file)) { return null; }
    $data = file_get_contents($file);
    // PHP session serialization
    $session = [];
    $offset = 0;
    while ($offset < strlen($data)) {
        $pipe = strpos($data, '|', $offset);
        if ($pipe === false) { break; }
        $name = substr($data, $offset, $pipe - $offset);
        $offset = $pipe + 1;
        $value = unserialize(substr($data, $offset), ['allowed_classes' => false]);
        // Find the length of the serialized value
        $serialized = serialize($value);
        $offset += strlen($serialized);
        $session[$name] = $value;
    }
    return $session[$key] ?? null;
}

function getCaptcha(): string
{
    // Request captcha.php to generate a new code
    http('GET', '/captcha.php');
    $captcha = readSessionVar('captcha');
    return $captcha['code'] ?? '';
}

function getCsrfFromSession(): string
{
    return readSessionVar('csrf_token') ?? '';
}

function freshLoginCsrfAndCaptcha(): array
{
    // GET login page to ensure session + CSRF
    $r = http('GET', '/login.php');
    $csrf = extractCsrf($r['body']);
    if (!$csrf) { $csrf = getCsrfFromSession(); }
    // GET captcha to generate code
    $captcha = getCaptcha();
    return [$csrf, $captcha];
}

function doLogout(): void
{
    $csrf = getCsrfFromSession();
    if ($csrf) {
        http('GET', '/logout.php?csrf_token=' . urlencode($csrf));
    }
}

function getLatestOtp(string $emailFilter = ''): string
{
    $mailDir = __DIR__ . '/../logs/mail';
    $files = glob($mailDir . '/*.eml');
    if (!$files) { return ''; }
    usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
    foreach ($files as $f) {
        if ($emailFilter && strpos(basename($f), $emailFilter) === false) { continue; }
        $content = file_get_contents($f);
        if (preg_match('/\b(\d{6})\b/', $content, $m)) {
            return $m[1];
        }
    }
    return '';
}

// ─── Test 1: Security headers ───────────────────────────────────────
out("\n=== Test 1: Security headers ===");
$r = http('GET', '/');
check('X-Frame-Options: DENY', strpos($r['headers'], 'X-Frame-Options: DENY') !== false);
check('X-Content-Type-Options: nosniff', strpos($r['headers'], 'X-Content-Type-Options: nosniff') !== false);
check('Referrer-Policy present', strpos($r['headers'], 'Referrer-Policy') !== false);
check('Cache-Control no-store', strpos($r['headers'], 'no-store') !== false);

// ─── Test 2: Config not accessible via web ──────────────────────────
out("\n=== Test 2: Config/secrets not web-accessible ===");
$r = http('GET', '/../config.php');
check('config.php blocked (404)', $r['code'] === 404, "HTTP {$r['code']}");
$r = http('GET', '/../src/bootstrap.php');
check('src/ blocked (404)', $r['code'] === 404, "HTTP {$r['code']}");
$r = http('GET', '/../database/schema.sql');
check('schema.sql blocked (404)', $r['code'] === 404, "HTTP {$r['code']}");

// ─── Test 3: CSRF rejection ─────────────────────────────────────────
out("\n=== Test 3: CSRF token required on POST ===");
$r = http('GET', '/login.php'); // start session
$r = http('POST', '/login.php', ['username' => 'jdelacruz', 'password' => 'wrong', 'captcha' => 'ABC123']);
check('POST without CSRF rejected', strpos($r['body'], 'CSRF') !== false || strpos($r['body'], 'Invalid request') !== false || $r['code'] === 403, "HTTP {$r['code']}");

// ─── Test 4: CAPTCHA rejection ──────────────────────────────────────
out("\n=== Test 4: Wrong CAPTCHA rejected ===");
[$csrf, $captcha] = freshLoginCsrfAndCaptcha();
$r = http('POST', '/login.php', [
    'csrf_token' => $csrf,
    'username' => 'jdelacruz',
    'password' => 'Player#Pickleball1',
    'captcha' => 'WRONG1',
]);
check('Wrong CAPTCHA shows error', strpos($r['body'], 'CAPTCHA') !== false && strpos($r['body'], 'solve') !== false);

// ─── Test 5: Username enumeration prevention ────────────────────────
out("\n=== Test 5: Username enumeration — same message ===");
// Non-existent username
[$csrf, $captcha] = freshLoginCsrfAndCaptcha();
$r1 = http('POST', '/login.php', [
    'csrf_token' => $csrf,
    'username' => 'nonexistentuser',
    'password' => 'WrongPass123!',
    'captcha' => $captcha,
]);
// Existing username, wrong password
[$csrf, $captcha] = freshLoginCsrfAndCaptcha();
$r2 = http('POST', '/login.php', [
    'csrf_token' => $csrf,
    'username' => 'jdelacruz',
    'password' => 'WrongPass123!',
    'captcha' => $captcha,
]);
$msg1 = '';
$msg2 = '';
if (preg_match('/alert alert-error[^>]*>(.*?)<\/div>/s', $r1['body'], $m)) { $msg1 = trim(strip_tags($m[1])); }
if (preg_match('/alert alert-error[^>]*>(.*?)<\/div>/s', $r2['body'], $m)) { $msg2 = trim(strip_tags($m[1])); }
check('Same error for non-existent and wrong password', $msg1 === $msg2 && $msg1 !== '', "msg1='{$msg1}' msg2='{$msg2}'");

// ─── Test 6: SQL injection in username ──────────────────────────────
out("\n=== Test 6: SQL injection blocked ===");
[$csrf, $captcha] = freshLoginCsrfAndCaptcha();
$r = http('POST', '/login.php', [
    'csrf_token' => $csrf,
    'username' => "admin' OR '1'='1",
    'password' => 'anything',
    'captcha' => $captcha,
]);
check('SQL injection does not bypass login', strpos($r['body'], 'Invalid username or password') !== false || strpos($r['body'], 'Invalid username') !== false);
check('No SQL error leaked', strpos($r['body'], 'SQLSTATE') === false && strpos($r['body'], 'PDOException') === false);

// ─── Test 7: Correct login → OTP step ───────────────────────────────
out("\n=== Test 7: Correct login redirects to OTP ===");
// Reset failure counters first via DB
require_once __DIR__ . '/../src/bootstrap.php';
db()->exec("UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL WHERE username = 'jdelacruz'");
db()->exec("DELETE FROM ip_blocks WHERE ip_address = '127.0.0.1'");
db()->exec("DELETE FROM login_attempts WHERE ip_address = '127.0.0.1'");

[$csrf, $captcha] = freshLoginCsrfAndCaptcha();
$r = http('POST', '/login.php', [
    'csrf_token' => $csrf,
    'username' => 'jdelacruz',
    'password' => 'Player#Pickleball1',
    'captcha' => $captcha,
]);
check('Correct login redirects to login_otp.php', strpos($r['url'], 'login_otp.php') !== false || strpos($r['body'], 'login_otp') !== false || $r['code'] === 302, "url={$r['url']} code={$r['code']}");

// ─── Test 8: OTP verification creates session ───────────────────────
out("\n=== Test 8: OTP verification creates session ===");
$mailDir = __DIR__ . '/../logs/mail';
$otpCode = getLatestOtp('jdelacruz@example.com');
check('OTP found in mail log', $otpCode !== '', "code={$otpCode}");

if ($otpCode) {
    // GET login_otp.php to get CSRF
    $r = http('GET', '/login_otp.php');
    $csrf = extractCsrf($r['body']);
    if (!$csrf) { $csrf = getCsrfFromSession(); }
    $r = http('POST', '/login_otp.php', [
        'csrf_token' => $csrf,
        'otp' => $otpCode,
    ]);
    check('OTP verification redirects to profile/index', $r['code'] === 302 || strpos($r['url'], 'index.php') !== false || strpos($r['url'], 'profile.php') !== false, "url={$r['url']} code={$r['code']}");

    // Verify session is logged in
    $r = http('GET', '/profile.php');
    check('Profile accessible after OTP (session created)', $r['code'] === 200 && strpos($r['body'], 'Juan') !== false, "HTTP {$r['code']}");
}

// ─── Test 9: Dashboard access control ───────────────────────────────
out("\n=== Test 9: Dashboard admin-only ===");
// Currently logged in as jdelacruz (user, not admin)
$r = http('GET', '/dashboard.php');
check('Non-admin gets 403 on dashboard', $r['code'] === 403, "HTTP {$r['code']}");
$r = http('GET', '/api/dashboard_data.php');
check('Non-admin gets 403 on API', $r['code'] === 403, "HTTP {$r['code']}");

// Logout
doLogout();
// Login as admin
db()->exec("UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL WHERE username = 'admin'");
[$csrf, $captcha] = freshLoginCsrfAndCaptcha();
$r = http('POST', '/login.php', [
    'csrf_token' => $csrf,
    'username' => 'admin',
    'password' => 'Admin#Pickleball2026',
    'captcha' => $captcha,
]);
// Get OTP for admin
$otpCode = getLatestOtp('admin@example.com');
if ($otpCode) {
    $r = http('GET', '/login_otp.php');
    $csrf = extractCsrf($r['body']);
    $r = http('POST', '/login_otp.php', ['csrf_token' => $csrf, 'otp' => $otpCode]);
}
$r = http('GET', '/dashboard.php');
check('Admin can access dashboard', $r['code'] === 200, "HTTP {$r['code']}");
$r = http('GET', '/api/dashboard_data.php');
check('Admin can access dashboard API', $r['code'] === 200, "HTTP {$r['code']}");
$payload = json_decode($r['body'], true);
check('Dashboard API returns JSON with summary', is_array($payload) && isset($payload['summary']), '');

// ─── Test 10: Lockout after 3 failures ──────────────────────────────
out("\n=== Test 10: Progressive lockout (3 failures → tier 1) ===");
// Logout admin
doLogout();
// Reset jdelacruz
db()->exec("UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL WHERE username = 'jdelacruz'");
db()->exec("DELETE FROM ip_blocks WHERE ip_address = '127.0.0.1'");
db()->exec("DELETE FROM login_attempts WHERE ip_address = '127.0.0.1'");
// Clear session failure counter
@unlink($cookieFile); $lastSessionId = '';

for ($i = 1; $i <= 3; $i++) {
    [$csrf, $captcha] = freshLoginCsrfAndCaptcha();
    $r = http('POST', '/login.php', [
        'csrf_token' => $csrf,
        'username' => 'jdelacruz',
        'password' => 'WrongPassword' . $i . '!',
        'captcha' => $captcha,
    ]);
}
// Check DB for lockout
$stmt = db()->prepare("SELECT failed_attempts, lockout_tier, locked_until FROM users WHERE username = 'jdelacruz'");
$stmt->execute();
$user = $stmt->fetch();
check('3 failures recorded', (int)$user['failed_attempts'] === 3, "failed_attempts={$user['failed_attempts']}");
check('Lockout tier 1 activated', (int)$user['lockout_tier'] === 1, "tier={$user['lockout_tier']}");
check('locked_until is set', !empty($user['locked_until']), "locked_until={$user['locked_until']}");

// Check alert email was sent
$alertFound = false;
$files = glob($mailDir . '/*.eml');
if ($files) {
    usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
    foreach (array_slice($files, 0, 5) as $f) {
        $content = file_get_contents($f);
        if (stripos($content, 'lock') !== false || stripos($content, 'alert') !== false || stripos($content, 'failed') !== false) {
            $alertFound = true;
            break;
        }
    }
}
check('Lockout alert email sent', $alertFound);

// Check activity log
$stmt = db()->prepare("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND username_typed = 'jdelacruz'");
$stmt->execute();
$failCount = (int)$stmt->fetchColumn();
check('Login failures logged to activity_log', $failCount >= 3, "count={$failCount}");

$stmt = db()->prepare("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOCKOUT_TIER_1'");
$stmt->execute();
$tierLog = (int)$stmt->fetchColumn();
check('Lockout tier event logged', $tierLog >= 1, "count={$tierLog}");

// ─── Test 11: XSS prevention ────────────────────────────────────────
out("\n=== Test 11: XSS escaped in output ===");
// Reset lockout for testing
db()->exec("UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL WHERE username = 'jdelacruz'");
db()->exec("DELETE FROM ip_blocks WHERE ip_address = '127.0.0.1'");
db()->exec("DELETE FROM login_attempts WHERE ip_address = '127.0.0.1'");
@unlink($cookieFile); $lastSessionId = '';

[$csrf, $captcha] = freshLoginCsrfAndCaptcha();
$xssPayload = '<script>alert(1)</script>';
$r = http('POST', '/login.php', [
    'csrf_token' => $csrf,
    'username' => $xssPayload,
    'password' => 'test',
    'captcha' => $captcha,
]);
check('XSS payload escaped in output', strpos($r['body'], '<script>alert(1)</script>') === false, '');
check('XSS payload HTML-encoded', strpos($r['body'], '&lt;script&gt;') !== false || strpos($r['body'], 'Invalid username') !== false, '');

// ─── Test 12: Secrets hashed/encrypted in DB ────────────────────────
out("\n=== Test 12: Secrets not readable in DB ===");
$stmt = db()->query("SELECT password_hash FROM users WHERE username = 'jdelacruz' LIMIT 1");
$hash = $stmt->fetchColumn();
check('Password is hashed (not plaintext)', strpos($hash, '$argon2id$') === 0 || strpos($hash, '$2y$') === 0, substr($hash, 0, 20) . '...');

$stmt = db()->query("SELECT answer_hash FROM auth_answers WHERE id_number = '2023-0147' LIMIT 1");
$answerHash = $stmt->fetchColumn();
check('Security answer is hashed', strpos($answerHash, '$argon2id$') === 0 || strpos($answerHash, '$2y$') === 0, substr($answerHash, 0, 20) . '...');

$stmt = db()->query("SELECT otp_hash FROM otps ORDER BY id DESC LIMIT 1");
$otpHash = $stmt->fetchColumn();
check('OTP is hashed in DB', $otpHash !== '' && strlen($otpHash) > 20 && ctype_digit($otpHash) === false, substr($otpHash, 0, 20) . '...');

$stmt = db()->query("SELECT medical_notes_enc FROM users WHERE id_number = '2023-0147' LIMIT 1");
$enc = $stmt->fetchColumn();
check('Medical notes encrypted (not plaintext)', $enc !== null && strpos($enc, 'Penicillin') === false && strpos($enc, 'v1.') === 0, substr($enc ?? '', 0, 20) . '...');

// ─── Test 13: Honeypot ──────────────────────────────────────────────
out("\n=== Test 13: Honeypot triggers fake flow ===");
@unlink($cookieFile); $lastSessionId = '';
$r = http('GET', '/register.php');
$csrf = extractCsrf($r['body']);
$captcha = getCaptcha();
// Fill honeypot field (website)
$r = http('POST', '/register.php', [
    'csrf_token' => $csrf,
    'website' => 'http://spam.com',  // honeypot
    'captcha' => $captcha,
    'id_number' => '2023-9999',
    'first_name' => 'Test',
    'family_name' => 'Bot',
    'birthdate' => '2000-01-01',
    'email' => 'bot@example.com',
    'username' => 'testbot123',
    'password' => 'Test#Pickleball1',
    'password_confirm' => 'Test#Pickleball1',
    'purok_street' => 'Test Street',
    'barangay' => 'Test Barangay',
    'municipality' => 'Test City',
    'province' => 'Test Province',
    'country' => 'Philippines',
    'zip_code' => '8600',
    'emergency_contact' => '09171234567',
    'skill_level' => 'Beginner',
    'years_playing' => '1',
    'preferred_court' => 'Court 1',
    'consent' => '1',
    'question_1' => 'Q8',
    'answer_1' => 'Bantay',
    'question_2' => 'Q3',
    'answer_2' => 'Maria',
    'question_3' => 'Q5',
    'answer_3' => 'Rizal',
]);
check('Honeypot redirects to verify (fake flow)', strpos($r['url'], 'verify.php') !== false || $r['code'] === 302, "url={$r['url']} code={$r['code']}");
// Verify no real user was created
$stmt = db()->prepare("SELECT COUNT(*) FROM users WHERE username = 'testbot123'");
$stmt->execute();
check('Honeypot did not create real user', (int)$stmt->fetchColumn() === 0);

// ─── Test 14: Registration validation (bad input) ───────────────────
out("\n=== Test 14: Registration rejects bad input (server-side) ===");
@unlink($cookieFile); $lastSessionId = '';
$r = http('GET', '/register.php');
$csrf = extractCsrf($r['body']);
$captcha = getCaptcha();
// Bad ID number format
$r = http('POST', '/register.php', [
    'csrf_token' => $csrf,
    'captcha' => $captcha,
    'id_number' => 'bad-format',
    'first_name' => 'Test123',  // digits in name
    'family_name' => 'User',
    'birthdate' => '2010-01-01',  // under 18
    'email' => 'not-an-email',
    'username' => '1badstart',  // starts with digit
    'password' => 'weak',
    'password_confirm' => 'weak',
    'purok_street' => 'Test',
    'barangay' => 'Test',
    'municipality' => 'Test',
    'province' => 'Test',
    'country' => 'Philippines',
    'zip_code' => 'abc',
    'emergency_contact' => '123',
    'skill_level' => 'Invalid',
    'years_playing' => '999',
    'preferred_court' => 'Invalid',
    'consent' => '1',
    'question_1' => 'Q8',
    'answer_1' => 'Bantay',
    'question_2' => 'Q3',
    'answer_2' => 'Maria',
    'question_3' => 'Q5',
    'answer_3' => 'Rizal',
]);
check('Bad registration rejected (not redirected)', $r['code'] === 200 && strpos($r['url'], 'verify.php') === false, "code={$r['code']}");
check('Validation errors shown', strpos($r['body'], 'field-error') !== false || strpos($r['body'], 'alert-error') !== false);
$stmt = db()->prepare("SELECT COUNT(*) FROM users WHERE id_number = 'bad-format'");
$stmt->execute();
check('Bad registration did not create user', (int)$stmt->fetchColumn() === 0);

// ─── Test 15: Monitoring script ─────────────────────────────────────
out("\n=== Test 15: Monitoring script runs ===");
// Reset lockout data for clean monitoring test
db()->exec("UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL WHERE username = 'jdelacruz'");
db()->exec("DELETE FROM ip_blocks WHERE ip_address = '127.0.0.1'");
db()->exec("DELETE FROM login_attempts WHERE ip_address = '127.0.0.1'");

// Generate some suspicious activity: multiple failed logins from same IP
@unlink($cookieFile); $lastSessionId = '';
for ($i = 1; $i <= 5; $i++) {
    [$csrf, $captcha] = freshLoginCsrfAndCaptcha();
    http('POST', '/login.php', [
        'csrf_token' => $csrf,
        'username' => 'jdelacruz',
        'password' => 'WrongPass' . $i . '!',
        'captcha' => $captcha,
    ]);
    // Reset lockout between attempts to keep generating failures
    db()->exec("UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL WHERE username = 'jdelacruz'");
}

// Run monitoring script
$output = [];
$ret = 0;
exec('C:/xampp/php/php.exe ' . escapeshellarg(__DIR__ . '/monitor.php') . ' 2>&1', $output, $ret);
$monOutput = implode("\n", $output);
check('Monitoring script exits 0', $ret === 0, "exit={$ret}");
check('Monitoring script produces output', strlen($monOutput) > 10, substr($monOutput, 0, 100));

// Check security_flags table
$stmt = db()->query("SELECT COUNT(*) FROM security_flags");
$flagCount = (int)$stmt->fetchColumn();
check('Security flags created', $flagCount > 0, "count={$flagCount}");

// ─── Test 16: Activity log is append-only ───────────────────────────
out("\n=== Test 16: Activity log append-only ===");
$stmt = db()->query("SELECT COUNT(*) FROM activity_log");
$logCount = (int)$stmt->fetchColumn();
check('Activity log has entries', $logCount > 0, "count={$logCount}");
// Check that the dashboard data module has no UPDATE/DELETE on activity_log
$dashboardCode = file_get_contents(__DIR__ . '/../src/dashboard_data.php');
check('No UPDATE on activity_log in dashboard', stripos($dashboardCode, 'UPDATE activity_log') === false);
check('No DELETE on activity_log in dashboard', stripos($dashboardCode, 'DELETE FROM activity_log') === false);

// ─── Test 17: Password history (last 3) ─────────────────────────────
out("\n=== Test 17: Password history exists ===");
$stmt = db()->prepare("SELECT COUNT(*) FROM password_history WHERE id_number = '2023-0147'");
$stmt->execute();
$histCount = (int)$stmt->fetchColumn();
check('Password history records exist', $histCount >= 1, "count={$histCount}");

// ─── Test 18: Idle timeout config ───────────────────────────────────
out("\n=== Test 18: Idle timeout configured ===");
$s = seed_params();
check('Idle timeout seeded (9 min)', $s['idle_minutes'] === 9, "idle={$s['idle_minutes']}");
// Check bootstrap enforces it
$bootstrapCode = file_get_contents(__DIR__ . '/../src/bootstrap.php');
check('enforce_idle_timeout called in bootstrap', strpos($bootstrapCode, 'enforce_idle_timeout') !== false);

// ─── Test 19: OTP expiry seeded ─────────────────────────────────────
out("\n=== Test 19: OTP expiry seeded ===");
check('OTP expiry seeded (4 min)', $s['otp_expiry_minutes'] === 4, "expiry={$s['otp_expiry_minutes']}");

// ─── Test 20: Lockout tiers seeded ──────────────────────────────────
out("\n=== Test 20: Lockout tiers seeded ===");
check('Tier 1 = 19s', $s['lockout_tiers'][0] === 19, "tier1={$s['lockout_tiers'][0]}");
check('Tier 2 = 38s', $s['lockout_tiers'][1] === 38, "tier2={$s['lockout_tiers'][1]}");
check('Tier 3 = 76s', $s['lockout_tiers'][2] === 76, "tier3={$s['lockout_tiers'][2]}");

// ─── Summary ────────────────────────────────────────────────────────
out("\n" . str_repeat('=', 60));
out(sprintf("RESULTS: %d passed, %d failed, %d total", $pass, $fail, $pass + $fail));
out(str_repeat('=', 60));

if ($fail > 0) {
    out("\nFailed tests:");
    foreach ($results as [$status, $name, $detail]) {
        if ($status === 'FAIL') {
            out("  - {$name}" . ($detail ? " ({$detail})" : ''));
        }
    }
}

@unlink($cookieFile); $lastSessionId = '';
exit($fail > 0 ? 1 : 0);
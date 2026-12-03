<?php
declare(strict_types=1);

/**
 * php scripts/smoke_test.php [--base=http://127.0.0.1:8080]
 *
 * End-to-end test of the IT 107 security flows over real HTTP:
 * pages, CAPTCHA, registration, OTP verification, log-in lockout,
 * two-step log-in, admin dashboard, forgot/change password, the
 * append-only log and the monitoring script.
 *
 * The server must already be running:
 *   php -S 127.0.0.1:8080 -t public router.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../src/bootstrap.php';

$base = 'http://127.0.0.1:8080';
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--base=')) {
        $base = rtrim(substr($arg, 7), '/');
    }
}

$passed = 0;
$failed = 0;
$cookieJar = tempnam(sys_get_temp_dir(), 'pbcookies');
$seenMail = [];
$testStart = time() - 5;
$suffix = strtolower(substr(md5((string) random_int(0, PHP_INT_MAX)), 0, 6));
$runId = substr($suffix, 0, 5);

function out(string $line): void
{
    echo $line . PHP_EOL;
}

function check(string $label, bool $ok, string $extra = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        out('  PASS  ' . $label);
    } else {
        $failed++;
        out('  FAIL  ' . $label . ($extra !== '' ? '  [' . $extra . ']' : ''));
    }
}

/* ------------------------------------------------------------------ */
/* Tiny HTTP client (cookie jar shared for the whole run)              */
/* ------------------------------------------------------------------ */
function http(string $method, string $path, array $post = []): array
{
    global $base, $cookieJar;
    $url = $base . $path;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_COOKIEJAR      => $cookieJar,
        CURLOPT_COOKIEFILE     => $cookieJar,
        CURLOPT_HTTPHEADER     => ['Accept: text/html,application/json'],
    ]);
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['status' => 0, 'body' => '', 'headers' => '', 'error' => $error];
    }
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [
        'status'  => $status,
        'headers' => substr($raw, 0, $headerSize),
        'body'    => substr($raw, $headerSize),
        'error'   => '',
    ];
}

function session_id_from_jar(): ?string
{
    global $cookieJar;
    if (!is_file($cookieJar)) {
        return null;
    }
    foreach (file($cookieJar, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $parts = explode("\t", $line);
        if (count($parts) >= 7 && $parts[5] === (string) config('security.session_name', 'PB_SESSID')) {
            return $parts[6];
        }
    }
    return null;
}

function session_value(string $key): ?string
{
    $sid = session_id_from_jar();
    if ($sid === null || !preg_match('/^[a-z0-9]+$/', $sid)) {
        return null;
    }
    $path = rtrim((string) ini_get('session.save_path'), '/\\') . '/sess_' . $sid;
    $data = @file_get_contents($path);
    if ($data === false) {
        return null;
    }
    if (preg_match('/' . preg_quote($key, '/') . '\|s:\d+:"([^"]*)"/', $data, $m)) {
        return $m[1];
    }
    return null;
}

function session_captcha_code(): string
{
    $sid = session_id_from_jar();
    if ($sid === null || !preg_match('/^[a-z0-9]+$/', $sid)) {
        return '';
    }
    $path = rtrim((string) ini_get('session.save_path'), '/\\') . '/sess_' . $sid;
    $data = @file_get_contents($path);
    if ($data === false) {
        return '';
    }
    if (preg_match('/captcha\|a:2:\{s:4:"code";s:\d+:"([^"]+)"/', $data, $m)) {
        return $m[1];
    }
    return '';
}

function csrf(): string
{
    return (string) (session_value('csrf_token') ?? '');
}

function fetch_captcha(): string
{
    http('GET', '/captcha.php');
    return session_captcha_code();
}

function form_csrf(string $html): string
{
    if (preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

function latest_otp(string $purposeLabel): string
{
    global $seenMail, $testStart;
    $dir = (string) config('mail.log_dir', LOG_DIR . '/mail');
    $files = glob($dir . '/*.eml') ?: [];
    usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
    foreach ($files as $file) {
        if (isset($seenMail[$file]) || filemtime($file) < $testStart) {
            continue;
        }
        $body = (string) file_get_contents($file);
        if (!str_contains($body, $purposeLabel)) {
            continue;
        }
        if (preg_match('/Your code:\s*(\d{6})/', $body, $m)) {
            $seenMail[$file] = true;
            return $m[1];
        }
    }
    return '';
}

function location_of(array $response): string
{
    if (preg_match('/^Location:\s*(.+)$/mi', $response['headers'], $m)) {
        return trim($m[1]);
    }
    return '';
}

out('== IT 107 smoke test ==');
out('Base: ' . $base);
$probe = http('GET', '/');
if ($probe['status'] !== 200) {
    out('Cannot reach the server. Start it with:');
    out('  php -S 127.0.0.1:8080 -t public router.php');
    exit(2);
}

/* ------------------------------------------------------------------ */
/* 1. Public pages and protections                                     */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '1. Public pages');
check('home page renders', str_contains($probe['body'], 'Register'));

$privacy = http('GET', '/privacy.php');
check('privacy notice renders', $privacy['status'] === 200 && str_contains($privacy['body'], '10173'));
check('privacy notice is served without login', $privacy['status'] === 200);

$configProbe = http('GET', '/config.php');
check('config.php is not reachable (404)', $configProbe['status'] === 404);
check('src/ is not reachable (404)', http('GET', '/src/bootstrap.php')['status'] === 404);
check('scripts/ is not reachable (404)', http('GET', '/scripts/monitor.php')['status'] === 404);
check('logs/ are not reachable (404)', http('GET', '/logs/mail.log')['status'] === 404);
check('unknown page returns 404', http('GET', '/no-such-page.php')['status'] === 404);

$changeDirect = http('GET', '/change_password.php');
check('change_password without token is refused (403)', $changeDirect['status'] === 403);

$headers = $probe['headers'];
check('X-Frame-Options header present', str_contains($headers, 'X-Frame-Options: DENY'));
check('X-Content-Type-Options header present', str_contains($headers, 'X-Content-Type-Options: nosniff'));
check('CSP header present', str_contains($headers, 'Content-Security-Policy'));

$registerPage = http('GET', '/register.php');
check('register page renders', $registerPage['status'] === 200);
check('register page has CSRF token', form_csrf($registerPage['body']) !== '');
check('register page has CAPTCHA image', str_contains($registerPage['body'], 'captcha.php'));
check('register page has honeypot field', str_contains($registerPage['body'], 'name="website"'));
check('register page has consent checkbox', str_contains($registerPage['body'], 'name="consent"'));
check('register page has no inline style attribute', !preg_match('/\sstyle="/', $registerPage['body']));
check('register page has no inline event handler', !preg_match('/\son(click|load|change|submit|focus)=/i', $registerPage['body']));

/* ------------------------------------------------------------------ */
/* 2. CSRF enforcement                                                 */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '2. CSRF protection');
$noCsrf = http('POST', '/login.php', ['username' => 'someone', 'password' => 'x', 'captcha' => 'ABCDE2']);
check('POST without CSRF token is refused (403)', $noCsrf['status'] === 403);

/* ------------------------------------------------------------------ */
/* 3. Registration + verification                                      */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '3. Registration and email OTP');
$registerPage = http('GET', '/register.php');
$token = form_csrf($registerPage['body']);
$code = fetch_captcha();
check('CAPTCHA image returns a code', $code !== '');

$idNumber = random_int(1000, 9999) . '-' . random_int(1000, 9999);
$username = 'smoke' . $runId . random_int(10, 99);
$email = $username . '@example.com';
$password = 'Smoke#Pickleball' . random_int(10, 99);

$registration = http('POST', '/register.php', [
    'csrf_token'        => $token,
    'website'           => '',
    'captcha'           => $code,
    'id_number'         => $idNumber,
    'first_name'        => 'Maria',
    'middle_name'       => '',
    'family_name'       => 'Santos',
    'extension'         => '',
    'extension_other'   => '',
    'birthdate'         => '1996-04-12',
    'purok_street'      => 'Mabini Street',
    'barangay'          => 'Poblacion',
    'municipality'      => 'Santa Rosa',
    'province'          => 'Laguna',
    'country'           => 'Philippines',
    'zip_code'          => '4026',
    'email'             => $email,
    'username'          => $username,
    'password'          => $password,
    'password_confirm'  => $password,
    'emergency_contact' => '09171234567',
    'skill_level'       => 'Beginner',
    'years_playing'     => '3',
    'preferred_court'   => 'Court 2',
    'medical_notes'     => 'Asthma - inhaler in bag',
    'auth_question_1'   => 'Q8',
    'auth_question_2'   => 'Q3',
    'auth_question_3'   => 'Q5',
    'auth_answer_1'     => 'Bantay',
    'auth_answer_2'     => 'Maria',
    'auth_answer_3'     => 'Rizal',
    'consent'           => '1',
]);
check('valid registration redirects to verify.php', $registration['status'] === 302 && str_contains(location_of($registration), 'verify.php'),
    $registration['status'] . ' ' . location_of($registration));

$verifyPage = http('GET', '/verify.php');
check('verify page opens after registration', $verifyPage['status'] === 200);
check('verify page masks the email', str_contains($verifyPage['body'], '*'));

$registerOtp = latest_otp('Verify your account');
check('registration OTP written to the mail log', $registerOtp !== '');

$badOtp = http('POST', '/verify.php', [
    'csrf_token' => csrf(), 'action' => 'verify', 'otp' => '000000',
]);
check('wrong OTP is rejected', $badOtp['status'] === 200 && str_contains($badOtp['body'], 'incorrect'));

$goodOtp = http('POST', '/verify.php', [
    'csrf_token' => csrf(), 'action' => 'verify', 'otp' => $registerOtp,
]);
check('correct OTP activates the account', $goodOtp['status'] === 302 && str_contains(location_of($goodOtp), 'login.php'),
    location_of($goodOtp));

/* ------------------------------------------------------------------ */
/* 4. Log-in, CAPTCHA and progressive lockout                          */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '4. Log-in, CAPTCHA and lockout');
$loginPage = http('GET', '/login.php');
$token = form_csrf($loginPage['body']);

$wrongCaptcha = http('POST', '/login.php', [
    'csrf_token' => $token, 'username' => $username, 'password' => 'WrongPassword1!', 'captcha' => 'ZZZZ99',
]);
check('wrong CAPTCHA blocks the attempt', str_contains($wrongCaptcha['body'], 'Please solve the CAPTCHA'));

$lockSeconds = 0;
for ($i = 1; $i <= 3; $i++) {
    $page = http('GET', '/login.php');
    $code = fetch_captcha();
    $resp = http('POST', '/login.php', [
        'csrf_token' => form_csrf($page['body']),
        'username'   => $username,
        'password'   => 'WrongPassword' . $i . '!',
        'captcha'    => $code,
    ]);
    if ($i < 3) {
        check("failure {$i} shows the generic message", str_contains($resp['body'], 'Invalid username or password.'));
    }
}
$lockPage = http('GET', '/login.php');
check('third failure locks the account', str_contains($lockPage['body'], 'Account temporarily locked'));
check('log-in button is disabled while locked (server side)',
    (bool) preg_match('/<button[^>]*id="login-btn"[^>]*\sdisabled/', $lockPage['body'])
    || (bool) preg_match('/<button[^>]*disabled[^>]*id="login-btn"/', $lockPage['body']));
check('register link is not a link while locked', !preg_match('/<a[^>]*id="register-link"/', $lockPage['body']));

$stmt = db()->prepare('SELECT failed_attempts, locked_until FROM users WHERE username = ?');
$stmt->execute([$username]);
$lockedUser = $stmt->fetch();
check('lockout stored in the database', $lockedUser && (int) $lockedUser['failed_attempts'] === 3 && !empty($lockedUser['locked_until']));
$lockSeconds = $lockedUser ? max(1, strtotime((string) $lockedUser['locked_until']) - time() + 1) : 0;

$alerts = db()->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'ALERT_EMAIL_SENT'")->fetchColumn();
check('lockout alert email was logged', (int) $alerts > 0);

/* Wait out the tier-1 lock so the rest of the test can log in. */
if ($lockSeconds > 0 && $lockSeconds < 90) {
    out('  ....  waiting ' . $lockSeconds . 's for the lockout to expire');
    sleep($lockSeconds);
}

/* ------------------------------------------------------------------ */
/* 5. Two-step log-in                                                  */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '5. Two-step log-in');
$page = http('GET', '/login.php');
$code = fetch_captcha();
$afterLock = http('POST', '/login.php', [
    'csrf_token' => form_csrf($page['body']),
    'username'   => $username,
    'password'   => $password,
    'captcha'    => $code,
]);
check('correct password sends a log-in OTP', $afterLock['status'] === 302 && str_contains(location_of($afterLock), 'login_otp.php'),
    location_of($afterLock));

$otpPage = http('GET', '/login_otp.php');
check('OTP page opens before any session exists', $otpPage['status'] === 200);
check('profile is still refused before the OTP', http('GET', '/profile.php')['status'] === 302);

$loginOtp = latest_otp('Your log-in code');
check('log-in OTP written to the mail log', $loginOtp !== '');

$otpBad = http('POST', '/login_otp.php', [
    'csrf_token' => form_csrf($otpPage['body']), 'action' => 'verify', 'otp' => '111111',
]);
check('wrong log-in OTP is rejected', $otpBad['status'] === 200);

$otpGood = http('POST', '/login_otp.php', [
    'csrf_token' => form_csrf($otpPage['body']), 'action' => 'verify', 'otp' => $loginOtp,
]);
check('correct OTP creates the session', $otpGood['status'] === 302 && str_contains(location_of($otpGood), 'index.php'),
    location_of($otpGood));

$profile = http('GET', '/profile.php');
check('profile opens after two-step log-in', $profile['status'] === 200);
check('encrypted medical notes are decrypted for the owner', str_contains($profile['body'], 'Asthma - inhaler in bag'));
check('consent timestamp is displayed', str_contains($profile['body'], 'Consent recorded'));
check('dashboard refused for a normal user (403)', http('GET', '/dashboard.php')['status'] === 403);
check('dashboard JSON refused for a normal user (403)', http('GET', '/api/dashboard_data.php')['status'] === 403);

/* ------------------------------------------------------------------ */
/* 6. Bookings (protected area works)                                  */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '6. Booking module');
$bookingPage = http('GET', '/bookings.php');
check('booking page opens', $bookingPage['status'] === 200);

// Find a genuinely free two-hour slot so repeated runs never collide.
$freeSlot = null;
$courtsAll = court_list();
for ($d = 1; $d <= 6 && $freeSlot === null; $d++) {
    $tryDate = date('Y-m-d', strtotime('+' . $d . ' days'));
    $taken = booking_availability($tryDate);
    foreach ($courtsAll as $court) {
        for ($h = 6; $h <= 19; $h++) {
            if (!isset($taken[$court['id'] . '-' . $h]) && !isset($taken[$court['id'] . '-' . ($h + 1)])) {
                $freeSlot = ['date' => $tryDate, 'court' => (int) $court['id'], 'hour' => $h];
                break 2;
            }
        }
    }
}
check('a free two-hour slot exists', $freeSlot !== null);

$book = http('POST', '/bookings.php', [
    'csrf_token'    => form_csrf($bookingPage['body']),
    'action'        => 'book',
    'court_id'      => (string) ($freeSlot['court'] ?? 0),
    'booking_date'  => (string) ($freeSlot['date'] ?? ''),
    'start_hour'    => (string) ($freeSlot['hour'] ?? 0),
    'hours'         => '2',
    'players'       => '4',
]);
$afterBook = http('GET', '/bookings.php');
check('booking is saved and shown', $afterBook['status'] === 200 && str_contains($afterBook['body'], 'PB-'),
    'post=' . $book['status'] . ' loc=' . location_of($book));

/* ------------------------------------------------------------------ */
/* 7. Admin dashboard                                                  */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '7. Admin dashboard');
http('GET', '/logout.php?csrf_token=' . urlencode(csrf()));
$adminPage = http('GET', '/login.php');
$code = fetch_captcha();
http('POST', '/login.php', [
    'csrf_token' => form_csrf($adminPage['body']),
    'username'   => (string) (getenv('PB_ADMIN_USERNAME') ?: 'jonardosa'),
    'password'   => (string) (getenv('PB_ADMIN_PASSWORD') ?: 'Admin#Pickleball2026'),
    'captcha'    => $code,
]);
$adminOtpPage = http('GET', '/login_otp.php');
$adminOtp = latest_otp('Your log-in code');
if ($adminOtp === '') {
    check('admin log-in OTP delivered', false);
} else {
    http('POST', '/login_otp.php', [
        'csrf_token' => form_csrf($adminOtpPage['body']), 'action' => 'verify', 'otp' => $adminOtp,
    ]);
}
$dash = http('GET', '/dashboard.php');
check('dashboard opens for admin', $dash['status'] === 200 && str_contains($dash['body'], 'Security Monitoring Dashboard'));
check('dashboard shows summary cards', str_contains($dash['body'], 'Today&#039;s summary') || str_contains($dash['body'], "Today's summary"));
check('dashboard shows the 24-hour chart canvas', str_contains($dash['body'], 'failed-chart'));
check('dashboard has no edit/delete controls', !str_contains($dash['body'], 'method="post"'));
$json = http('GET', '/api/dashboard_data.php');
$payload = json_decode($json['body'], true);
check('dashboard JSON endpoint works for admin', $json['status'] === 200 && is_array($payload) && isset($payload['summary'], $payload['hourly'], $payload['top_ips'], $payload['flags'], $payload['events']));

/* ------------------------------------------------------------------ */
/* 8. Forgot password / change password                                */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '8. Account recovery');
http('GET', '/logout.php?csrf_token=' . urlencode(csrf()));
$fp = http('GET', '/forgot_password.php');
$code = fetch_captcha();
http('POST', '/forgot_password.php', [
    'csrf_token' => form_csrf($fp['body']), 'step' => '1', 'username' => $username, 'captcha' => $code,
]);
$step2 = http('GET', '/forgot_password.php');
check('step 2 asks a registered security question', $step2['status'] === 200 && str_contains($step2['body'], 'What dish did you cook for the first time?'));

$code = fetch_captcha();
http('POST', '/forgot_password.php', [
    'csrf_token' => form_csrf($step2['body']), 'step' => '2',
    'question_code' => 'Q8', 'answer' => 'Bantay', 'answer_confirm' => 'Bantay', 'captcha' => $code,
]);
$step3 = http('GET', '/forgot_password.php');
check('correct answer sends a reset OTP', $step3['status'] === 200 && str_contains($step3['body'], 'six-digit reset code'));
$resetOtp = latest_otp('Password reset code');
check('reset OTP written to the mail log', $resetOtp !== '');

$verifyReset = http('POST', '/forgot_password.php', [
    'csrf_token' => form_csrf($step3['body']), 'step' => 'verify_otp', 'otp' => $resetOtp,
]);
check('reset OTP opens change_password.php', $verifyReset['status'] === 302 && str_contains(location_of($verifyReset), 'change_password.php'),
    location_of($verifyReset));

$changeLoc = location_of($verifyReset);
$changePath = preg_replace('#^https?://[^/]+#', '', $changeLoc);
$changePage = http('GET', $changePath);
check('change password page opens with the token', $changePage['status'] === 200);
check('change password page shows the strength meter', str_contains($changePage['body'], 'strength-fill'));

preg_match('/action="([^"]*change_password\.php[^"]*)"/', $changePage['body'], $actionMatch);
$formAction = html_entity_decode($actionMatch[1] ?? '/change_password.php');
parse_str((string) (parse_url($formAction, PHP_URL_QUERY) ?? ''), $actionQuery);
$resetToken = (string) ($actionQuery['token'] ?? '');
$tokenPath = '/change_password.php' . ($resetToken !== '' ? '?token=' . rawurlencode($resetToken) : '');

$reuse = http('POST', $tokenPath, [
    'csrf_token' => form_csrf($changePage['body']), 'token' => $resetToken,
    'password' => $password, 'password_confirm' => $password,
]);
check('old password cannot be reused', str_contains($reuse['body'], 'You cannot reuse a recent password'));

$newPassword = 'Smoke#Pickleball' . random_int(100, 999);
$changed = http('POST', $tokenPath, [
    'csrf_token' => form_csrf($changePage['body']), 'token' => $resetToken,
    'password' => $newPassword, 'password_confirm' => $newPassword,
]);
check('password reset completes', $changed['status'] === 302 && str_contains(location_of($changed), 'login.php'), location_of($changed));

/* ------------------------------------------------------------------ */
/* 9. Append-only log + monitoring script                              */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '9. Append-only log and monitoring script');
$anyLogId = (int) db()->query('SELECT id FROM activity_log ORDER BY id LIMIT 1')->fetchColumn();
if ($anyLogId === 0) {
    db()->prepare('INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details, created_at) VALUES (?,?,?,?,?,?,?)')
        ->execute(['SELFTEST', null, null, '127.0.0.1', 'smoke_test', 'append-only probe', db_now()]);
    $anyLogId = (int) db()->lastInsertId();
}
try {
    $s = db()->prepare('UPDATE activity_log SET details = ? WHERE id = ?');
    $s->execute(['tampered', $anyLogId]);
    check('activity_log rejects UPDATE', false);
} catch (Throwable $e) {
    check('activity_log rejects UPDATE', true);
}
try {
    $s = db()->prepare('DELETE FROM activity_log WHERE id = ?');
    $s->execute([$anyLogId]);
    check('activity_log rejects DELETE', false);
} catch (Throwable $e) {
    check('activity_log rejects DELETE', true);
}

$script = PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/monitor.php');
exec($script . ' 2>&1', $monitorOut, $monitorCode);
$monitorText = implode("\n", $monitorOut);
check('monitoring script runs from the CLI', $monitorCode === 0, $monitorText);
check('monitoring script reports scanned events', str_contains($monitorText, 'Scanned:'));
$flagCount = (int) db()->query('SELECT COUNT(*) FROM security_flags')->fetchColumn();
check('monitoring script wrote at least one flag', $flagCount > 0, 'flags=' . $flagCount);
$runAgain = [];
exec($script . ' 2>&1', $runAgain, $runAgainCode);
$flagCountAfter = (int) db()->query('SELECT COUNT(*) FROM security_flags')->fetchColumn();
check('flags are de-duplicated (same day, same target)', $flagCountAfter === $flagCount, $flagCount . ' -> ' . $flagCountAfter);

/* ------------------------------------------------------------------ */
/* 10. Final report                                                    */
/* ------------------------------------------------------------------ */
out(PHP_EOL . '== Result: ' . $passed . ' passed, ' . $failed . ' failed ==');
@unlink($cookieJar);
exit($failed === 0 ? 0 : 1);

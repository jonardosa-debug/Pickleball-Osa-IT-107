<?php
declare(strict_types=1);

/**
 * src/security.php — hashing, encryption, password strength and CAPTCHA.
 */

/* ------------------------------------------------------------------ */
/* Passwords and security answers                                      */
/* ------------------------------------------------------------------ */
function hash_password(string $password): string
{
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_hash($password, $algo);
}

function verify_password(string $password, string $hash): bool
{
    if ($hash === '') {
        return false;
    }
    return password_verify($password, $hash);
}

function hash_answer(string $answer): string
{
    return hash_password(normalize_answer($answer));
}

function normalize_answer(string $answer): string
{
    return mb_strtolower(trim(preg_replace('/\s+/', ' ', $answer) ?? ''), 'UTF-8');
}

function verify_answer(string $answer, string $hash): bool
{
    return verify_password(normalize_answer($answer), $hash);
}

/* ------------------------------------------------------------------ */
/* AES-256-GCM encryption for sensitive system fields                  */
/* ------------------------------------------------------------------ */
function encryption_key(): string
{
    $raw = base64_decode((string) config('encryption.key', ''), true);
    if ($raw === false || strlen($raw) !== 32) {
        throw new RuntimeException('Encryption key must be 32 bytes, base64 encoded.');
    }
    return $raw;
}

function encrypt_sensitive(?string $plain): ?string
{
    if ($plain === null || $plain === '') {
        return null;
    }
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) {
        throw new RuntimeException('Encryption failed.');
    }
    return 'v1.' . base64_encode($iv) . '.' . base64_encode($tag) . '.' . base64_encode($cipher);
}

function decrypt_sensitive(?string $payload): ?string
{
    if ($payload === null || $payload === '') {
        return null;
    }
    $parts = explode('.', $payload);
    if (count($parts) !== 4 || $parts[0] !== 'v1') {
        return null;
    }
    $iv = base64_decode($parts[1], true);
    $tag = base64_decode($parts[2], true);
    $cipher = base64_decode($parts[3], true);
    if ($iv === false || $tag === false || $cipher === false) {
        return null;
    }
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? null : $plain;
}

/* ------------------------------------------------------------------ */
/* Password strength (documented in docs/DESIGN_DECISIONS.md)          */
/* ------------------------------------------------------------------ */
function common_passwords(): array
{
    return [
        'password', 'password1', 'password123', '12345678', '123456789', 'qwerty123',
        'letmein', 'welcome', 'admin123', 'iloveyou', 'pickleball', 'pickleball123',
        'p@ssw0rd', 'abc12345', '11111111', '87654321',
    ];
}

function password_strength(string $password, ?int $min = null): array
{
    $min = $min ?? seed_params()['password_min'];
    $length = mb_strlen($password);
    $hasLower = (bool) preg_match('/[a-z]/', $password);
    $hasUpper = (bool) preg_match('/[A-Z]/', $password);
    $hasDigit = (bool) preg_match('/\d/', $password);
    $hasSymbol = (bool) preg_match('/[^A-Za-z0-9]/', $password);
    $classes = (int) $hasLower + (int) $hasUpper + (int) $hasDigit + (int) $hasSymbol;

    $label = 'Weak';
    $reasons = [];

    if ($length < $min) {
        $reasons[] = 'Use at least ' . $min . ' characters.';
    }
    if (in_array(mb_strtolower($password), common_passwords(), true)) {
        $reasons[] = 'This is a commonly used password.';
    }
    if ($classes <= 1) {
        $reasons[] = 'Mix uppercase letters, lowercase letters, numbers and symbols.';
    }

    if ($length >= $min && !in_array(mb_strtolower($password), common_passwords(), true)) {
        if ($classes >= 4 && $length >= $min + 4) {
            $label = 'Strong';
        } elseif ($classes >= 2) {
            $label = 'Medium';
        }
    }

    $score = $label === 'Strong' ? 3 : ($label === 'Medium' ? 2 : 1);
    return ['label' => $label, 'score' => $score, 'reasons' => $reasons];
}

/* ------------------------------------------------------------------ */
/* Uniqueness helpers                                                  */
/* ------------------------------------------------------------------ */
function username_taken(string $username): bool
{
    $stmt = db()->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    return (bool) $stmt->fetchColumn();
}

function email_taken(string $email): bool
{
    $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower($email)]);
    return (bool) $stmt->fetchColumn();
}

function id_number_taken(string $idNumber): bool
{
    $stmt = db()->prepare('SELECT 1 FROM users WHERE id_number = ? LIMIT 1');
    $stmt->execute([$idNumber]);
    return (bool) $stmt->fetchColumn();
}

/* ------------------------------------------------------------------ */
/* CAPTCHA (PHP GD image, stored in the session, one-time)             */
/* ------------------------------------------------------------------ */
function captcha_code(int $length = 6): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $code;
}

function captcha_store(string $code): void
{
    $_SESSION['captcha'] = ['code' => strtolower($code), 'time' => time()];
}

function captcha_verify(string $input): bool
{
    $stored = $_SESSION['captcha']['code'] ?? null;
    unset($_SESSION['captcha']);
    if (!is_string($stored) || $stored === '') {
        return false;
    }
    return hash_equals($stored, strtolower(trim($input)));
}

function captcha_image(string $code): void
{
    $width = 230;
    $height = 74;
    $image = imagecreatetruecolor($width, $height);
    $bg = imagecolorallocate($image, 244, 249, 245);
    imagefilledrectangle($image, 0, 0, $width, $height, $bg);

    // Noise dots
    for ($i = 0; $i < 220; $i++) {
        $c = imagecolorallocate($image, random_int(150, 220), random_int(160, 230), random_int(150, 220));
        imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), $c);
    }
    // Noise lines
    for ($i = 0; $i < 6; $i++) {
        $c = imagecolorallocate($image, random_int(90, 180), random_int(110, 190), random_int(90, 180));
        imageline($image, random_int(0, 20), random_int(10, $height - 10), random_int($width - 20, $width), random_int(10, $height - 10), $c);
    }

    $font = 'C:/Windows/Fonts/arialbd.ttf';
    $useTtf = is_file($font) && function_exists('imagettftext');
    $chars = str_split($code);
    $step = (int) (($width - 30) / max(1, count($chars)));

    foreach ($chars as $i => $char) {
        $x = 18 + ($i * $step);
        $y = random_int(34, 56);
        $angle = random_int(-18, 18);
        $c = imagecolorallocate($image, random_int(10, 60), random_int(50, 110), random_int(20, 70));
        if ($useTtf) {
            imagettftext($image, random_int(22, 27), $angle, $x, $y, $c, $font, $char);
        } else {
            imagestring($image, 5, $x, random_int(20, 40), $char, $c);
        }
    }

    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    imagepng($image);
    imagedestroy($image);
}

/* ------------------------------------------------------------------ */
/* Session lifecycle                                                   */
/* ------------------------------------------------------------------ */
function session_login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (string) $user['id_number'];
    $_SESSION['role'] = (string) $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['login_time'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($_SESSION['pending_login'], $_SESSION['pending_register'], $_SESSION['reset']);
}

function session_logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function idle_deadline(): int
{
    return time() + (seed_params()['idle_minutes'] * 60);
}

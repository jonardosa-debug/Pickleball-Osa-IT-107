<?php
declare(strict_types=1);

/**
 * src/otp.php — six-digit one-time codes, hashed at rest.
 * Used for registration, log-in and password reset.
 */

function otp_purpose_label(string $purpose): string
{
    return match ($purpose) {
        'register' => 'Verify your account',
        'login'    => 'Your log-in code',
        'reset'    => 'Password reset code',
        default    => 'Your verification code',
    };
}

function otp_invalidate(string $idNumber, string $purpose): void
{
    $stmt = db()->prepare('UPDATE otps SET used_at = ? WHERE id_number = ? AND purpose = ? AND used_at IS NULL');
    $stmt->execute([db_now(), $idNumber, $purpose]);
}

function otp_create(string $idNumber, string $purpose): array
{
    otp_invalidate($idNumber, $purpose);
    $code = (string) random_int(100000, 999999);
    $expires = (new DateTimeImmutable('now'))->modify('+' . seed_params()['otp_expiry_minutes'] . ' minutes');
    $stmt = db()->prepare(
        'INSERT INTO otps (id_number, purpose, otp_hash, expires_at, attempts, created_at)
         VALUES (?, ?, ?, ?, 0, ?)'
    );
    $stmt->execute([
        $idNumber,
        $purpose,
        hash_password($code),
        $expires->format('Y-m-d H:i:s'),
        db_now(),
    ]);
    return [
        'id'         => (int) db()->lastInsertId(),
        'code'       => $code,
        'expires_at' => $expires->format('Y-m-d H:i:s'),
    ];
}

function otp_latest(string $idNumber, string $purpose): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM otps WHERE id_number = ? AND purpose = ? ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$idNumber, $purpose]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function otp_send_email(array $user, string $purpose, string $code, string $expiresAt): bool
{
    $app = (string) config('app.name');
    $label = otp_purpose_label($purpose);
    $expiry = pht_format($expiresAt, 'F j, Y g:i A') . ' (Philippine time)';
    $minutes = seed_params()['otp_expiry_minutes'];

    $html = '<p>Hello ' . e($user['first_name']) . ',</p>'
        . '<p>Use this code to continue with <strong>' . e($app) . '</strong>:</p>'
        . '<p style="font-size:32px;letter-spacing:8px;font-weight:bold;color:#14532d;'
        . 'background:#f0f7f2;border:1px dashed #9ab5a2;padding:14px 18px;text-align:center;border-radius:8px;">'
        . e($code) . '</p>'
        . '<p><strong>' . e($label) . '</strong>. The code expires in ' . $minutes
        . ' minute' . ($minutes === 1 ? '' : 's') . ', at <strong>' . e($expiry) . '</strong>.</p>'
        . '<p style="color:#7a2e2e;">If you did not request this code, ignore this email and consider changing your password.</p>'
        . '<p>This code can be used only once. Entering a wrong code three times cancels it.</p>';

    $text = "Hello {$user['first_name']},\n\n"
        . "{$label}\n\nYour code: {$code}\n"
        . "It expires in {$minutes} minute" . ($minutes === 1 ? '' : 's') . " at {$expiry}.\n\n"
        . "If you did not request this code, ignore this email and consider changing your password.\n"
        . "This code can be used only once. Entering a wrong code three times cancels it.\n";

    $ok = send_mail((string) $user['email'], $label . ' — ' . $app, $html, $text);
    if ($ok) {
        log_activity('OTP_SENT', (string) $user['username'], 'Purpose: ' . $purpose, (string) $user['id_number']);
    }
    return $ok;
}

/**
 * @return array{ok:bool,message:string}
 */
function otp_verify(string $idNumber, string $purpose, string $code): array
{
    $code = trim($code);
    if (!preg_match('/^\d{6}$/', $code)) {
        return ['ok' => false, 'message' => 'Enter the 6-digit code.'];
    }

    $row = otp_latest($idNumber, $purpose);
    if (!$row || $row['used_at'] !== null) {
        return ['ok' => false, 'message' => 'No active code. Request a new code.'];
    }
    if ((int) $row['attempts'] >= (int) config('security.max_otp_attempts', 3)) {
        return ['ok' => false, 'message' => 'Too many incorrect codes. Request a new code.'];
    }

    $now = new DateTimeImmutable('now');
    $expires = new DateTimeImmutable((string) $row['expires_at']);
    if ($now > $expires) {
        db()->prepare('UPDATE otps SET used_at = ? WHERE id = ?')->execute([db_now(), $row['id']]);
        log_activity('OTP_FAILED', null, 'Expired ' . $purpose . ' OTP', $idNumber);
        return ['ok' => false, 'message' => 'This code has expired. Request a new code.'];
    }

    $attempts = (int) $row['attempts'] + 1;
    if (password_verify($code, (string) $row['otp_hash'])) {
        db()->prepare('UPDATE otps SET used_at = ?, attempts = ? WHERE id = ?')
            ->execute([db_now(), $attempts, $row['id']]);
        return ['ok' => true, 'message' => 'Code accepted.'];
    }

    $cancelled = $attempts >= (int) config('security.max_otp_attempts', 3);
    db()->prepare('UPDATE otps SET attempts = ?, used_at = ? WHERE id = ?')
        ->execute([$attempts, $cancelled ? db_now() : null, $row['id']]);
    log_activity('OTP_FAILED', null, 'Wrong ' . $purpose . ' OTP (attempt ' . $attempts . ')', $idNumber);

    return [
        'ok'      => false,
        'message' => $cancelled
            ? 'Too many incorrect codes. Request a new code.'
            : 'The code is incorrect. ' . ((int) config('security.max_otp_attempts', 3) - $attempts) . ' attempt(s) left.',
    ];
}

/**
 * @return array{ok:bool,wait:int,message:string,used:int}
 */
function otp_can_resend(string $idNumber, string $purpose): array
{
    $cooldown = (int) config('security.otp_resend_cooldown', 60);
    $limit = (int) config('security.otp_resend_limit', 3);
    $window = (int) config('security.otp_resend_window', 15);

    $row = otp_latest($idNumber, $purpose);
    if ($row) {
        $created = strtotime((string) $row['created_at']);
        $wait = $cooldown - (time() - $created);
        if ($wait > 0) {
            return ['ok' => false, 'wait' => $wait, 'message' => 'Please wait ' . $wait . ' seconds before requesting another code.', 'used' => 0];
        }
    }

    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM otps WHERE id_number = ? AND purpose = ? AND created_at >= ?'
    );
    $stmt->execute([$idNumber, $purpose, date('Y-m-d H:i:s', time() - ($window * 60))]);
    $used = (int) $stmt->fetchColumn();
    // $used counts the original code plus every resend in the window.
    // The handout allows three resend requests, so the original does not
    // consume one of the three.
    if ($used > $limit) {
        return ['ok' => false, 'wait' => 0, 'message' => 'Too many codes requested. Try again in ' . $window . ' minutes.', 'used' => $used];
    }

    return ['ok' => true, 'wait' => 0, 'message' => '', 'used' => $used];
}

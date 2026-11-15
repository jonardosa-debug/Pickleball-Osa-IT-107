<?php
declare(strict_types=1);

/**
 * src/alerts.php — security alert emails to the real account owner.
 * The attacker is never told that an alert was sent.
 */

function absolute_url(string $path = ''): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = preg_replace('/[^A-Za-z0-9\.\-:\[\]]/', '', $host) ?: 'localhost';
    $scheme = is_https() ? 'https' : 'http';
    return $scheme . '://' . $host . url($path);
}

function send_lockout_alert(array $user, int $tier, int $failures): bool
{
    $app = (string) config('app.name');
    $when = pht_format(db_now(), 'F j, Y g:i A') . ' (Philippine time)';
    $ip = client_ip();
    $ua = user_agent();
    $seconds = lockout_seconds_for_tier($tier);
    $link = absolute_url('forgot_password.php');

    $subject = 'Failed sign-in attempts on your account — ' . $app;
    $html = '<p>Hello ' . e($user['first_name']) . ',</p>'
        . '<p>Your account <strong>' . e($user['username']) . '</strong> reached lockout tier '
        . $tier . ' after <strong>' . $failures . '</strong> failed sign-in attempt'
        . ($failures === 1 ? '' : 's') . '.</p>'
        . '<table role="presentation" cellpadding="6" cellspacing="0" style="border-collapse:collapse;margin:12px 0;">'
        . '<tr><td style="border:1px solid #dfe8e1;"><strong>Date and time</strong></td><td style="border:1px solid #dfe8e1;">' . e($when) . '</td></tr>'
        . '<tr><td style="border:1px solid #dfe8e1;"><strong>IP address</strong></td><td style="border:1px solid #dfe8e1;">' . e($ip) . '</td></tr>'
        . '<tr><td style="border:1px solid #dfe8e1;"><strong>Browser / device</strong></td><td style="border:1px solid #dfe8e1;">' . e($ua) . '</td></tr>'
        . '<tr><td style="border:1px solid #dfe8e1;"><strong>Locked for</strong></td><td style="border:1px solid #dfe8e1;">' . $seconds . ' seconds</td></tr>'
        . '</table>'
        . '<p style="color:#7a2e2e;"><strong>If this was not you, reset your password now.</strong></p>'
        . '<p><a href="' . e($link) . '" style="display:inline-block;background:#14532d;color:#ffffff;'
        . 'padding:11px 18px;border-radius:8px;text-decoration:none;">Reset your password</a></p>'
        . '<p>If this was you, no action is needed. The attempted password is never included in this email.</p>';

    $text = "Hello {$user['first_name']},\n\n"
        . "Your account {$user['username']} reached lockout tier {$tier} after {$failures} failed sign-in attempts.\n"
        . "Date and time: {$when}\nIP address: {$ip}\nBrowser / device: {$ua}\nLocked for: {$seconds} seconds\n\n"
        . "If this was not you, reset your password now: {$link}\n"
        . "The attempted password is never included in this email.\n";

    $ok = send_mail((string) $user['email'], $subject, $html, $text);
    if ($ok) {
        log_activity('ALERT_EMAIL_SENT', (string) $user['username'], 'Lockout tier ' . $tier, (string) $user['id_number']);
    }
    return $ok;
}

function send_password_changed_alert(array $user): bool
{
    $app = (string) config('app.name');
    $when = pht_format(db_now(), 'F j, Y g:i A') . ' (Philippine time)';
    $ip = client_ip();
    $ua = user_agent();
    $link = absolute_url('forgot_password.php');

    $subject = 'Your password was changed — ' . $app;
    $html = '<p>Hello ' . e($user['first_name']) . ',</p>'
        . '<p>The password for <strong>' . e($user['username']) . '</strong> was changed successfully.</p>'
        . '<table role="presentation" cellpadding="6" cellspacing="0" style="border-collapse:collapse;margin:12px 0;">'
        . '<tr><td style="border:1px solid #dfe8e1;"><strong>Date and time</strong></td><td style="border:1px solid #dfe8e1;">' . e($when) . '</td></tr>'
        . '<tr><td style="border:1px solid #dfe8e1;"><strong>IP address</strong></td><td style="border:1px solid #dfe8e1;">' . e($ip) . '</td></tr>'
        . '<tr><td style="border:1px solid #dfe8e1;"><strong>Browser / device</strong></td><td style="border:1px solid #dfe8e1;">' . e($ua) . '</td></tr>'
        . '</table>'
        . '<p style="color:#7a2e2e;"><strong>If this was not you, reset your password now.</strong></p>'
        . '<p><a href="' . e($link) . '" style="display:inline-block;background:#14532d;color:#ffffff;'
        . 'padding:11px 18px;border-radius:8px;text-decoration:none;">Reset your password</a></p>';

    $text = "Hello {$user['first_name']},\n\n"
        . "The password for {$user['username']} was changed successfully.\n"
        . "Date and time: {$when}\nIP address: {$ip}\nBrowser / device: {$ua}\n\n"
        . "If this was not you, reset your password now: {$link}\n";

    $ok = send_mail((string) $user['email'], $subject, $html, $text);
    if ($ok) {
        log_activity('ALERT_EMAIL_SENT', (string) $user['username'], 'Password changed alert', (string) $user['id_number']);
    }
    return $ok;
}

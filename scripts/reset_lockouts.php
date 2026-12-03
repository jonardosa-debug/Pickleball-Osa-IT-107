<?php
declare(strict_types=1);

/**
 * scripts/reset_lockouts.php — testing helper.
 *
 * Clears everything the lockout / IP-block tests leave behind so the same
 * log-in can be tested again right away, without waiting out the 10-minute
 * IP block:
 *
 *   - deletes every row in ip_blocks            (network blocks)
 *   - deletes today's failed login_attempts     (the 10-minute IP window counter)
 *   - resets failed_attempts / lockout_tier /
 *     locked_until for every user               (per-account lockouts)
 *
 * Run from the command line:
 *
 *   php scripts/reset_lockouts.php
 *
 * It does NOT touch passwords, accounts or any other data.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../src/bootstrap.php';

$ipBlocks = db()->exec('DELETE FROM ip_blocks');

/* The IP-block counter counts failed log-ins from the last
 * ip_window_minutes minutes, so those rows must go too or the very next
 * failure re-blocks the IP immediately. */
$window = (int) config('security.ip_window_minutes', 10);
$stmt = db()->prepare('DELETE FROM login_attempts WHERE success = 0 AND created_at >= ?');
$stmt->execute([date('Y-m-d H:i:s', time() - $window * 60)]);
$attempts = $stmt->rowCount();

$accounts = db()->exec(
    'UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL'
);

echo "Cleared {$ipBlocks} IP block(s), {$attempts} counted failure(s) in the "
    . "{$window}-minute window, and reset {$accounts} account(s).\n";
echo "Lockout testing can continue immediately.\n";

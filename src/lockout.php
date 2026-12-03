<?php
declare(strict_types=1);

/**
 * src/lockout.php — server-side progressive lockout and IP blocking.
 * Nothing here trusts a cookie, a hidden field or JavaScript.
 */

function record_login_attempt(string $usernameTyped, ?string $idNumber, bool $success, string $reason): void
{
    $stmt = db()->prepare(
        'INSERT INTO login_attempts (username_typed, id_number, ip_address, user_agent, success, reason, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        substr($usernameTyped, 0, 100),
        $idNumber,
        client_ip(),
        user_agent(),
        $success ? 1 : 0,
        $reason,
        db_now(),
    ]);
}

/**
 * Record a failed log-in (wrong password or wrong recovery answer).
 * Returns lockout information so the page can show an exact countdown.
 */
function record_login_failure(string $usernameTyped, ?array $user, string $reason = 'password'): array
{
    record_login_attempt($usernameTyped, $user['id_number'] ?? null, false, $reason);

    $result = [
        'locked'    => false,
        'tier'      => 0,
        'remaining' => 0,
        'failures'  => 0,
        'ip_blocked'=> false,
    ];

    if ($user !== null) {
        $id = (string) $user['id_number'];
        $failures = (int) $user['failed_attempts'] + 1;
        $tier = $failures >= 9 ? 3 : ($failures >= 6 ? 2 : ($failures >= 3 ? 1 : 0));
        $previousTier = (int) $user['lockout_tier'];
        $lockedUntil = $user['locked_until'] !== null ? strtotime((string) $user['locked_until']) : null;
        $now = time();

        /* The account is locked only when a NEW tier is reached — after the
         * 3rd, 6th and 9th consecutive failure (handout 8.3). Attempts
         * between the thresholds just fail; the IP blocker catches abuse. */
        $newLockedUntil = $lockedUntil;
        if ($tier > $previousTier && $tier >= 1) {
            $newLockedUntil = $now + lockout_seconds_for_tier($tier);
        }

        $stmt = db()->prepare(
            'UPDATE users SET failed_attempts = ?, lockout_tier = ?, locked_until = ?, last_failed_at = ? WHERE id_number = ?'
        );
        $stmt->execute([
            $failures,
            max($previousTier, $tier),
            $newLockedUntil !== null ? date('Y-m-d H:i:s', $newLockedUntil) : null,
            db_now(),
            $id,
        ]);

        if ($tier > $previousTier && $tier >= 1) {
            log_activity('LOCKOUT_TIER_' . $tier, (string) $user['username'], 'Failed attempts: ' . $failures, $id);
            send_lockout_alert($user, $tier, $failures);
        }

        $result['failures'] = $failures;
        $result['tier'] = max($previousTier, $tier);
        if ($newLockedUntil !== null && $newLockedUntil > $now) {
            $result['locked'] = true;
            $result['remaining'] = $newLockedUntil - $now;
        }
    }

    $ipResult = maybe_block_ip();
    $result['ip_blocked'] = $ipResult['blocked'];
    if ($ipResult['remaining'] > 0) {
        $result['ip_remaining'] = $ipResult['remaining'];
    }

    return $result;
}

function active_ip_block(string $ip): ?array
{
    $stmt = db()->prepare('SELECT * FROM ip_blocks WHERE ip_address = ? AND blocked_until > ? LIMIT 1');
    $stmt->execute([$ip, db_now()]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function ip_block_remaining(string $ip): int
{
    $row = active_ip_block($ip);
    if (!$row) {
        return 0;
    }
    return max(0, strtotime((string) $row['blocked_until']) - time());
}

function ip_failure_count(string $ip): int
{
    $since = date('Y-m-d H:i:s', time() - ((int) config('security.ip_window_minutes', 10) * 60));
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND success = 0 AND created_at >= ?');
    $stmt->execute([$ip, $since]);
    return (int) $stmt->fetchColumn();
}

/**
 * @return array{blocked:bool,remaining:int}
 */
function maybe_block_ip(): array
{
    $ip = client_ip();
    $remaining = ip_block_remaining($ip);
    if ($remaining > 0) {
        return ['blocked' => true, 'remaining' => $remaining];
    }

    $threshold = seed_params()['ip_threshold'];
    $count = ip_failure_count($ip);
    if ($count < $threshold) {
        return ['blocked' => false, 'remaining' => 0];
    }

    $until = date('Y-m-d H:i:s', time() + ((int) config('security.ip_block_minutes', 10) * 60));
    $stmt = db()->prepare(
        'INSERT INTO ip_blocks (ip_address, blocked_until, failure_count, created_at)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE blocked_until = VALUES(blocked_until), failure_count = VALUES(failure_count), created_at = VALUES(created_at)'
    );
    $stmt->execute([$ip, $until, $count, db_now()]);
    log_activity('IP_BLOCKED', null, 'IP reached ' . $count . ' failures in ' . config('security.ip_window_minutes', 10) . ' minutes.');
    return ['blocked' => true, 'remaining' => max(0, strtotime($until) - time())];
}

function account_lock_remaining(?array $user): int
{
    if ($user === null || empty($user['locked_until'])) {
        return 0;
    }
    return max(0, strtotime((string) $user['locked_until']) - time());
}

function reset_login_failures(string $idNumber): void
{
    $stmt = db()->prepare(
        'UPDATE users SET failed_attempts = 0, lockout_tier = 0, locked_until = NULL, last_login_at = ? WHERE id_number = ?'
    );
    $stmt->execute([db_now(), $idNumber]);
}

/**
 * Per-username failure counters. Switching to a different account starts a
 * fresh count, so the on-screen progress always belongs to the account that
 * was just attempted — never to a previous one.
 */
function login_failure_counter(?string $username = null): int
{
    if ($username === null) {
        return (int) ($_SESSION['login_failure_counter'] ?? 0);
    }
    $key = mb_strtolower(trim($username), 'UTF-8');
    return (int) ($_SESSION['login_failure_counters'][$key] ?? 0);
}

function bump_login_failure_counter(?string $username = null): int
{
    if ($username === null) {
        $_SESSION['login_failure_counter'] = login_failure_counter() + 1;
        return (int) $_SESSION['login_failure_counter'];
    }
    $key = mb_strtolower(trim($username), 'UTF-8');
    $_SESSION['login_failure_counters'][$key] = login_failure_counter($username) + 1;
    $_SESSION['last_failed_username'] = $key;
    return (int) $_SESSION['login_failure_counters'][$key];
}

function clear_login_failure_counter(?string $username = null): void
{
    if ($username === null) {
        unset($_SESSION['login_failure_counter']);
        return;
    }
    $key = mb_strtolower(trim($username), 'UTF-8');
    unset($_SESSION['login_failure_counters'][$key]);
    if (($_SESSION['last_failed_username'] ?? '') === $key) {
        unset($_SESSION['last_failed_username']);
    }
}

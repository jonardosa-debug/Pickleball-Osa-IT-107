<?php
declare(strict_types=1);

/**
 * src/dashboard_data.php — read-only queries used by dashboard.php and
 * api/dashboard_data.php. There is no UPDATE or DELETE on activity_log.
 */

function activity_event_types(): array
{
    return [
        'REGISTERED', 'ACCOUNT_VERIFIED', 'LOGIN_SUCCESS', 'LOGIN_FAILED',
        'OTP_SENT', 'OTP_FAILED', 'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3',
        'IP_BLOCKED', 'ALERT_EMAIL_SENT', 'RESET_REQUESTED', 'PASSWORD_CHANGED',
        'CAPTCHA_FAILED', 'CSRF_REJECTED', 'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED',
        'HONEYPOT_TRIGGERED', 'LOGOUT',
    ];
}

function dashboard_summary(): array
{
    $start = date('Y-m-d 00:00:00');
    $end = date('Y-m-d 00:00:00', strtotime('+1 day'));
    $stmt = db()->prepare(
        "SELECT
            SUM(event_type = 'LOGIN_SUCCESS') AS logins_ok,
            SUM(event_type = 'LOGIN_FAILED') AS logins_failed,
            SUM(event_type = 'OTP_SENT') AS otp_sent,
            SUM(event_type = 'OTP_FAILED') AS otp_failed,
            SUM(event_type = 'ALERT_EMAIL_SENT') AS alerts
         FROM activity_log WHERE created_at >= ? AND created_at < ?"
    );
    $stmt->execute([$start, $end]);
    $row = $stmt->fetch() ?: [];

    $locked = (int) db()->query('SELECT COUNT(*) FROM users WHERE locked_until > NOW()')->fetchColumn();
    $blocked = (int) db()->query('SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()')->fetchColumn();

    return [
        'logins_ok'     => (int) ($row['logins_ok'] ?? 0),
        'logins_failed' => (int) ($row['logins_failed'] ?? 0),
        'accounts_locked'=> $locked,
        'ips_blocked'   => $blocked,
        'otp_sent'      => (int) ($row['otp_sent'] ?? 0),
        'otp_failed'    => (int) ($row['otp_failed'] ?? 0),
        'alerts'        => (int) ($row['alerts'] ?? 0),
    ];
}

function dashboard_hourly(): array
{
    $since = date('Y-m-d H:i:s', strtotime('-23 hours'));
    $stmt = db()->prepare(
        "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS bucket, COUNT(*) AS c
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?
         GROUP BY bucket ORDER BY bucket"
    );
    $stmt->execute([$since]);
    $counts = [];
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row['bucket']] = (int) $row['c'];
    }

    $out = [];
    $cursor = new DateTimeImmutable(date('Y-m-d H:00:00', strtotime('-23 hours')));
    for ($i = 0; $i < 24; $i++) {
        $key = $cursor->format('Y-m-d H:00:00');
        $out[] = [
            'bucket' => $key,
            'label'  => $cursor->format('g A'),
            'count'  => $counts[$key] ?? 0,
        ];
        $cursor = $cursor->modify('+1 hour');
    }
    return $out;
}

function dashboard_top_ips(): array
{
    $since = date('Y-m-d H:i:s', strtotime('-24 hours'));
    $stmt = db()->prepare(
        "SELECT ip_address, COUNT(*) AS failures
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?
         GROUP BY ip_address ORDER BY failures DESC, ip_address ASC LIMIT 5"
    );
    $stmt->execute([$since]);
    $rows = $stmt->fetchAll();

    $blockStmt = db()->prepare('SELECT blocked_until FROM ip_blocks WHERE ip_address = ? AND blocked_until > ? LIMIT 1');
    foreach ($rows as &$row) {
        $blockStmt->execute([$row['ip_address'], db_now()]);
        $until = $blockStmt->fetchColumn();
        $row['blocked'] = $until !== false && $until !== null;
        $row['blocked_until'] = $until ?: null;
    }
    unset($row);
    return $rows;
}

function dashboard_flags(): array
{
    return db()->query(
        'SELECT id, pattern, target, severity, details, flag_date, created_at
         FROM security_flags ORDER BY created_at DESC, id DESC LIMIT 20'
    )->fetchAll();
}

function dashboard_events(array $filters = []): array
{
    $where = [];
    $params = [];

    if (!empty($filters['date_from'])) {
        $where[] = 'created_at >= ?';
        $params[] = $filters['date_from'] . ' 00:00:00';
    }
    if (!empty($filters['date_to'])) {
        $where[] = 'created_at <= ?';
        $params[] = $filters['date_to'] . ' 23:59:59';
    }
    if (!empty($filters['event_type'])) {
        $where[] = 'event_type = ?';
        $params[] = $filters['event_type'];
    }
    if (!empty($filters['username'])) {
        $where[] = 'username_typed LIKE ?';
        $params[] = '%' . $filters['username'] . '%';
    }
    if (!empty($filters['ip'])) {
        $where[] = 'ip_address = ?';
        $params[] = $filters['ip'];
    }

    $sql = 'SELECT id, event_type, username_typed, user_id, ip_address, user_agent, details, created_at
            FROM activity_log';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC LIMIT 50';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function dashboard_payload(array $filters = []): array
{
    return [
        'summary'  => dashboard_summary(),
        'hourly'   => dashboard_hourly(),
        'top_ips'  => dashboard_top_ips(),
        'flags'    => dashboard_flags(),
        'events'   => dashboard_events($filters),
        'generated_at' => pht_format(db_now(), 'M j, Y g:i:s A'),
    ];
}

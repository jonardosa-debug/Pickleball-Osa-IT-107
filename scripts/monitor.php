<?php
declare(strict_types=1);

/**
 * php scripts/monitor.php
 *
 * Scans the last 24 hours of the activity log, detects four attack patterns,
 * writes one flag per pattern + target + day, and prints a summary report.
 * This file is outside public/ and also refuses to run outside the CLI.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../src/bootstrap.php';

$since = date('Y-m-d H:i:s', strtotime('-24 hours'));
$today = date('Y-m-d');
$s = seed_params();
$pdo = db();

$scannedStmt = $pdo->prepare('SELECT COUNT(*) FROM activity_log WHERE created_at >= ?');
$scannedStmt->execute([$since]);
$scanned = (int) $scannedStmt->fetchColumn();

$findings = [];

/* 1. One IP with failures at or above the seeded IP block threshold. */
$stmt = $pdo->prepare(
    'SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
     FROM activity_log
     WHERE event_type = ? AND created_at >= ?
     GROUP BY ip_address
     HAVING failures >= ?
     ORDER BY failures DESC'
);
$stmt->execute(['LOGIN_FAILED', $since, $s['ip_threshold']]);
foreach ($stmt->fetchAll() as $row) {
    $findings[] = [
        'severity' => 'HIGH',
        'pattern'  => 'IP over threshold',
        'target'   => (string) $row['ip_address'],
        'details'  => $row['failures'] . ' failures, ' . $row['usernames'] . ' usernames',
    ];
}

/* 2. One username with failures from 3 or more different IPs. */
$stmt = $pdo->prepare(
    "SELECT username_typed, COUNT(DISTINCT ip_address) AS ips, COUNT(*) AS failures
     FROM activity_log
     WHERE event_type = ? AND created_at >= ? AND username_typed IS NOT NULL AND username_typed <> ''
     GROUP BY username_typed
     HAVING ips >= 3
     ORDER BY failures DESC"
);
$stmt->execute(['LOGIN_FAILED', $since]);
foreach ($stmt->fetchAll() as $row) {
    $findings[] = [
        'severity' => 'MEDIUM',
        'pattern'  => 'Account targeted',
        'target'   => (string) $row['username_typed'],
        'details'  => 'failures from ' . $row['ips'] . ' IPs',
    ];
}

/* 3. 5 or more OTP_FAILED for one account within 10 minutes. */
$stmt = $pdo->prepare(
    'SELECT user_id, FLOOR(UNIX_TIMESTAMP(created_at) / 600) AS window_id,
            COUNT(*) AS failures, MIN(created_at) AS first_at
     FROM activity_log
     WHERE event_type = ? AND created_at >= ? AND user_id IS NOT NULL
     GROUP BY user_id, window_id
     HAVING failures >= 5
     ORDER BY failures DESC'
);
$stmt->execute(['OTP_FAILED', $since]);
$userLookup = $pdo->prepare('SELECT username FROM users WHERE id_number = ? LIMIT 1');
foreach ($stmt->fetchAll() as $row) {
    $userLookup->execute([$row['user_id']]);
    $username = $userLookup->fetchColumn();
    $findings[] = [
        'severity' => 'MEDIUM',
        'pattern'  => 'OTP guessing',
        'target'   => $username !== false ? (string) $username : (string) $row['user_id'],
        'details'  => $row['failures'] . ' wrong OTPs in 10 min (from ' . pht_format($row['first_at'], 'g:i A') . ')',
    ];
}

/* 4. A LOGIN_SUCCESS between 12:00 AM and 5:00 AM Philippine time. */
$stmt = $pdo->prepare(
    "SELECT user_id, username_typed, created_at
     FROM activity_log
     WHERE event_type = ? AND created_at >= ? AND HOUR(created_at) BETWEEN 0 AND 4
     ORDER BY created_at DESC"
);
$stmt->execute(['LOGIN_SUCCESS', $since]);
$seenOffHours = [];
foreach ($stmt->fetchAll() as $row) {
    $target = (string) ($row['username_typed'] ?: $row['user_id']);
    if (isset($seenOffHours[$target])) {
        continue;
    }
    $seenOffHours[$target] = true;
    $findings[] = [
        'severity' => 'MEDIUM',
        'pattern'  => 'Off-hours log-in',
        'target'   => $target,
        'details'  => 'successful log-in at ' . pht_format($row['created_at'], 'g:i A'),
    ];
}

$insert = $pdo->prepare(
    'INSERT INTO security_flags (pattern, target, severity, details, flag_date, created_at)
     VALUES (?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE id = id'
);

$newFlags = 0;
$already = 0;
foreach ($findings as $finding) {
    $insert->execute([
        $finding['pattern'],
        substr($finding['target'], 0, 100),
        $finding['severity'],
        $finding['details'],
        $today,
        db_now(),
    ]);
    if ($insert->rowCount() > 0) {
        $newFlags++;
    } else {
        $already++;
    }
}

echo 'IT 107 Monitoring Report  -  ' . pht_format(db_now(), 'Y-m-d H:i') . " PHT\n";
echo 'Scanned: ' . number_format($scanned) . " events (last 24 hours)\n";

if (!$findings) {
    echo "No findings.\n";
} else {
    foreach ($findings as $finding) {
        $severity = $finding['severity'] === 'HIGH' ? '[HIGH]' : '[MED ]';
        echo $severity . ' '
            . str_pad($finding['pattern'], 24, ' ', STR_PAD_RIGHT) . ' '
            . str_pad(substr($finding['target'], 0, 18), 18, ' ', STR_PAD_RIGHT) . ' '
            . $finding['details'] . "\n";
    }
}

echo 'New flags written: ' . $newFlags . '      Already flagged today: ' . $already . "\n";

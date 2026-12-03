<?php
declare(strict_types=1);

/**
 * php scripts/seed_demo.php
 * Creates one admin and two verified test users with known passwords,
 * plus a couple of bookings. Safe to run more than once.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../src/bootstrap.php';

$s = seed_params();
$answers = ['Bantay', 'Maria', 'Rizal'];

function demo_user_exists(string $idNumber): bool
{
    $stmt = db()->prepare('SELECT 1 FROM users WHERE id_number = ? LIMIT 1');
    $stmt->execute([$idNumber]);
    return (bool) $stmt->fetchColumn();
}

function create_demo_user(array $u, array $questions, array $answers): void
{
    if (demo_user_exists($u['id_number'])) {
        echo "Exists, skipped: {$u['username']}\n";
        return;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO users
             (id_number, first_name, middle_name, family_name, name_extension, birthdate, age,
              purok_street, barangay, municipality, province, country, zip_code,
              email, username, password_hash, role, emergency_contact, skill_level, years_playing,
              preferred_court, medical_notes_enc, email_verified_at, consent_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $u['id_number'], $u['first_name'], $u['middle_name'], $u['family_name'], $u['name_extension'],
            $u['birthdate'], $u['age'], $u['purok_street'], $u['barangay'], $u['municipality'],
            $u['province'], $u['country'], $u['zip_code'], $u['email'], $u['username'],
            hash_password($u['password']), $u['role'], $u['emergency_contact'], $u['skill_level'],
            $u['years_playing'], $u['preferred_court'],
            encrypt_sensitive($u['medical_notes'] ?? null), db_now(), db_now(), db_now(),
        ]);

        $answerStmt = $pdo->prepare(
            'INSERT INTO auth_answers (id_number, question_code, question_text, answer_hash, created_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($questions as $i => $question) {
            $answerStmt->execute([
                $u['id_number'], $question['code'], $question['text'], hash_answer($answers[$i]), db_now(),
            ]);
        }

        $pdo->prepare('INSERT INTO password_history (id_number, password_hash, created_at) VALUES (?, ?, ?)')
            ->execute([$u['id_number'], hash_password($u['password']), db_now()]);
        $pdo->commit();
        echo "Created: {$u['username']} ({$u['role']})\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

create_demo_user([
    'id_number'        => '0000-0001',
    'first_name'       => 'System',
    'middle_name'      => null,
    'family_name'      => 'Administrator',
    'name_extension'   => null,
    'birthdate'        => '1990-01-01',
    'age'              => 36,
    'purok_street'     => 'Main Street',
    'barangay'         => 'Barangay Poblacion',
    'municipality'     => 'Butuan City',
    'province'         => 'Agusan del Norte',
    'country'          => 'Philippines',
    'zip_code'         => '8600',
    'email'            => 'jonard.osa@csucc.edu.ph',
    'username'         => 'jonardosa',
    'password'         => 'Admin#Pickleball2026',
    'role'             => 'admin',
    'emergency_contact'=> '09171234567',
    'skill_level'      => 'Advanced',
    'years_playing'    => 5,
    'preferred_court'  => 'Court 1',
    'medical_notes'    => null,
], $s['questions'], $answers);

create_demo_user([
    'id_number'        => '2023-0147',
    'first_name'       => 'Juan',
    'middle_name'      => 'Santos',
    'family_name'      => 'Dela Cruz',
    'name_extension'   => 'Jr.',
    'birthdate'        => '1998-05-14',
    'age'              => 28,
    'purok_street'     => '12 Mabini Street',
    'barangay'         => 'Barangay San Jose',
    'municipality'     => 'Butuan City',
    'province'         => 'Agusan del Norte',
    'country'          => 'Philippines',
    'zip_code'         => '8600',
    'email'            => 'jdelacruz@example.com',
    'username'         => 'jdelacruz',
    'password'         => 'Player#Pickleball1',
    'role'             => 'user',
    'emergency_contact'=> '09181234567',
    'skill_level'      => 'Intermediate',
    'years_playing'    => 3,
    'preferred_court'  => 'Court 2',
    'medical_notes'    => 'Penicillin allergy',
], $s['questions'], $answers);

create_demo_user([
    'id_number'        => '2023-0148',
    'first_name'       => 'Maria',
    'middle_name'      => null,
    'family_name'      => 'Reyes',
    'name_extension'   => null,
    'birthdate'        => '1995-09-02',
    'age'              => 31,
    'purok_street'     => '45 Rizal Avenue',
    'barangay'         => 'Barangay Libertad',
    'municipality'     => 'Butuan City',
    'province'         => 'Agusan del Norte',
    'country'          => 'Philippines',
    'zip_code'         => '8600',
    'email'            => 'mreyes@example.com',
    'username'         => 'mreyes',
    'password'         => 'Player#Pickleball2',
    'role'             => 'user',
    'emergency_contact'=> '09191234567',
    'skill_level'      => 'Beginner',
    'years_playing'    => 1,
    'preferred_court'  => 'Court 3',
    'medical_notes'    => null,
], $s['questions'], $answers);

// One sample booking for the first user, if the slot is still free.
$date = date('Y-m-d', strtotime('+2 days'));
$existing = db()->prepare('SELECT 1 FROM booking_slots WHERE court_id = 1 AND booking_date = ? AND hour = 18 LIMIT 1');
$existing->execute([$date]);
if (!$existing->fetchColumn()) {
    $result = booking_create('2023-0147', 1, $date, 18, 2, 4);
    echo $result['ok'] ? "Sample booking created for jdelacruz on {$date}.\n" : "Sample booking skipped: {$result['error']}\n";
}

/*
 * Sample security events, so the dashboard chart, the top-IP table and
 * scripts/monitor.php all have something to show on demo day.
 * Everything is an INSERT (the log is append-only) and is guarded so the
 * script can be run more than once.
 */
$demoExists = db()->prepare("SELECT COUNT(*) FROM activity_log WHERE details LIKE 'demo:%'");
$demoExists->execute();
if ((int) $demoExists->fetchColumn() === 0) {
    $now = time();
    $log = db()->prepare(
        'INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) DemoBrowser/1.0';

    // Pattern 1: 16 failures from one IP (threshold is 10).
    $targets = [
        ['2023-0147', 'jdelacruz'],
        ['2023-0148', 'mreyes'],
        ['0000-0001', 'jonardosa'],
    ];
    for ($i = 0; $i < 16; $i++) {
        [$uid, $uname] = $targets[$i % 3];
        $when = date('Y-m-d H:i:s', $now - ((16 - $i) * 3600));
        $log->execute(['LOGIN_FAILED', $uname, $uid, '192.168.50.7', $agent, 'demo: password guessing', $when]);
    }

    // Pattern 2: the same account attacked from three different IPs.
    foreach ([['192.168.50.8', 4], ['192.168.50.9', 4]] as [$ip, $count]) {
        for ($i = 0; $i < $count; $i++) {
            $when = date('Y-m-d H:i:s', $now - (7200 + ($i * 600)));
            $log->execute(['LOGIN_FAILED', 'mreyes', '2023-0148', $ip, $agent, 'demo: targeted attack', $when]);
        }
    }

    // Pattern 3: five wrong one-time codes inside one 10-minute window.
    $bucket = intdiv($now, 600) * 600;
    $otpBase = $bucket - 600;
    for ($i = 0; $i < 5; $i++) {
        $when = date('Y-m-d H:i:s', $otpBase + ($i * 60));
        $log->execute(['OTP_FAILED', null, '2023-0148', '192.168.50.9', $agent, 'demo: wrong login OTP (attempt ' . ($i + 1) . ')', $when]);
    }

    // Pattern 4: a successful log-in between 12:00 AM and 5:00 AM.
    $offHour = strtotime('today 02:15:00');
    if ($offHour > $now) {
        $offHour -= 86400;
    }
    $log->execute(['LOGIN_SUCCESS', 'mreyes', '2023-0148', '192.168.50.9', $agent, 'demo: off-hours log-in', date('Y-m-d H:i:s', $offHour)]);

    // A few ordinary successes so the summary cards are not empty.
    foreach ([9, 12, 15] as $hour) {
        $when = date('Y-m-d ') . str_pad((string) $hour, 2, '0', STR_PAD_LEFT) . ':20:00';
        if (strtotime($when) > $now) {
            $when = date('Y-m-d H:i:s', $now - 3600);
        }
        $log->execute(['LOGIN_SUCCESS', 'jdelacruz', '2023-0147', '192.168.50.20', $agent, 'demo: normal log-in', $when]);
    }
    echo "Sample security events added for the dashboard and monitoring script.\n";
}

echo "\nTest accounts (passwords are case-sensitive):\n";
echo "  jonardosa  jonard.osa@csucc.edu.ph  Admin#Pickleball2026  (admin)\n";
echo "  jdelacruz  jdelacruz@example.com  Player#Pickleball1    (user)\n";
echo "  mreyes     mreyes@example.com     Player#Pickleball2    (user)\n";
echo "Auth answers for all: Bantay / Maria / Rizal\n";
echo "OTP emails: see logs/mail/ or logs/mail.log (driver=log).\n";

<?php
declare(strict_types=1);

/**
 * Create or reset the administrator account from the command line.
 *
 *   php scripts/create_admin.php <username> <email> <password> [id_number] [first_name] [family_name]
 *
 * The admin account is never created through the registration form.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../src/bootstrap.php';

$username = $argv[1] ?? 'admin';
$email = $argv[2] ?? 'admin@example.com';
$password = $argv[3] ?? '';
$idNumber = $argv[4] ?? '0000-0001';
$firstName = $argv[5] ?? 'System';
$familyName = $argv[6] ?? 'Administrator';

if ($password === '') {
    fwrite(STDERR, "Usage: php scripts/create_admin.php <username> <email> <password> [id_number] [first_name] [family_name]\n");
    exit(1);
}

$usernameError = validate_username($username, false);
if ($usernameError !== '') {
    fwrite(STDERR, "Username: {$usernameError}\n");
    exit(1);
}
$emailError = validate_email($email, false);
if ($emailError !== '') {
    fwrite(STDERR, "Email: {$emailError}\n");
    exit(1);
}
$idError = validate_id_number($idNumber, false);
if ($idError !== '') {
    fwrite(STDERR, "ID Number: {$idError}\n");
    exit(1);
}
$pw = validate_new_password($password, $password);
if ($pw['error'] !== '') {
    fwrite(STDERR, "Password: {$pw['error']}\n");
    exit(1);
}

$stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? OR id_number = ? LIMIT 1');
$stmt->execute([$username, strtolower($email), $idNumber]);
$existing = $stmt->fetch();

if ($existing) {
    db()->prepare('UPDATE users SET password_hash = ?, role = "admin", email_verified_at = COALESCE(email_verified_at, ?) WHERE id_number = ?')
        ->execute([hash_password($password), db_now(), $existing['id_number']]);
    db()->prepare('INSERT INTO password_history (id_number, password_hash, created_at) VALUES (?, ?, ?)')
        ->execute([$existing['id_number'], hash_password($password), db_now()]);
    echo "Admin password reset for {$existing['username']} ({$existing['id_number']}).\n";
    exit(0);
}

$s = seed_params();
$pdo = db();
$pdo->beginTransaction();
try {
    $pdo->prepare(
        'INSERT INTO users
         (id_number, first_name, middle_name, family_name, name_extension, birthdate, age,
          purok_street, barangay, municipality, province, country, zip_code,
          email, username, password_hash, role, emergency_contact, skill_level, years_playing,
          preferred_court, medical_notes_enc, email_verified_at, consent_at, created_at)
         VALUES (?, ?, NULL, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "admin", ?, ?, ?, ?, NULL, ?, ?, ?)'
    )->execute([
        $idNumber, $firstName, $familyName, '1990-01-01', 36,
        'Main Street', 'Barangay Poblacion', 'Butuan City', 'Agusan del Norte', 'Philippines', '8600',
        strtolower($email), $username, hash_password($password),
        '09171234567', 'Advanced', 5, 'Court 1',
        db_now(), db_now(), db_now(),
    ]);

    $answerStmt = $pdo->prepare(
        'INSERT INTO auth_answers (id_number, question_code, question_text, answer_hash, created_at)
         VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($s['questions'] as $question) {
        $answerStmt->execute([$idNumber, $question['code'], $question['text'], hash_answer('Administrator'), db_now()]);
    }
    $pdo->prepare('INSERT INTO password_history (id_number, password_hash, created_at) VALUES (?, ?, ?)')
        ->execute([$idNumber, hash_password($password), db_now()]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

echo "Admin created: {$username} ({$idNumber}) / {$email}\n";
echo "Security answers are all: Administrator\n";

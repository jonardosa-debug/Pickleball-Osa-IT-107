<?php
declare(strict_types=1);

/**
 * src/validation.php — server-side rules. Every message here is also
 * listed in docs/ERROR_MESSAGE_MAPPING.md.
 */

function validate_name(string $value, string $label, bool $required, int $max): string
{
    $value = trim($value);
    if ($value === '') {
        return $required ? $label . ' is required.' : '';
    }
    if (mb_strlen($value) < 2) {
        return $label . ' must be at least 2 characters.';
    }
    if (mb_strlen($value) > $max) {
        return $label . ' must be at most ' . $max . ' characters.';
    }
    if (preg_match('/\d/', $value)) {
        return 'Numbers are not allowed in ' . $label . '.';
    }
    if (preg_match('/[^\p{L} ]/u', $value)) {
        return 'Special characters are not allowed in ' . $label . '.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    if (preg_match('/\p{L}/u', $value) && mb_strtoupper($value, 'UTF-8') === $value) {
        return 'Do not use all capital letters.';
    }
    if (preg_match('/(\p{L})\1{2}/iu', $value)) {
        return 'Three consecutive identical letters are not allowed.';
    }

    $words = preg_split('/\s+/', $value) ?: [];
    foreach ($words as $word) {
        if ($word === '') {
            continue;
        }
        $first = mb_substr($word, 0, 1, 'UTF-8');
        $rest = mb_substr($word, 1, null, 'UTF-8');
        if ($first !== mb_strtoupper($first, 'UTF-8')) {
            return 'First letter of your name must be capital.';
        }
        if ($rest !== mb_strtolower($rest, 'UTF-8')) {
            return 'Each word must start with a capital letter and the rest small.';
        }
    }

    return '';
}

function validate_id_number(string $value, bool $checkUnique = true): string
{
    $value = trim($value);
    if ($value === '') {
        return 'ID Number is required.';
    }
    if (!preg_match('/^\d{4}-\d{4}$/', $value)) {
        return 'ID Number must follow the format xxxx-xxxx.';
    }
    if ($checkUnique && id_number_taken($value)) {
        return 'This ID Number is already registered.';
    }
    return '';
}

function validate_birthdate(string $value): array
{
    $value = trim($value);
    if ($value === '') {
        return ['error' => 'Birthdate is required.', 'age' => null];
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return ['error' => 'Please enter a valid birthdate.', 'age' => null];
    }
    $today = new DateTimeImmutable('today');
    if ($date > $today) {
        return ['error' => 'Birthdate cannot be in the future.', 'age' => null];
    }
    $age = (int) $date->diff($today)->y;
    if ($age < 18) {
        return ['error' => 'You must be at least 18 years old to register.', 'age' => $age];
    }
    if ($age > 120) {
        return ['error' => 'Please enter a valid birthdate.', 'age' => $age];
    }
    return ['error' => '', 'age' => $age];
}

function validate_address_street(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return 'Purok / Street is required.';
    }
    if (mb_strlen($value) < 3 || mb_strlen($value) > 50) {
        return 'Purok / Street must be 3–50 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9 ]+$/', $value)) {
        return 'Purok / Street may contain letters, digits and spaces only.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    return '';
}

function validate_address_word(string $value, string $label, int $min = 2, int $max = 50): string
{
    $value = trim($value);
    if ($value === '') {
        return $label . ' is required.';
    }
    if (mb_strlen($value) < $min || mb_strlen($value) > $max) {
        return $label . ' must be ' . $min . '–' . $max . ' characters.';
    }
    if (!preg_match('/^[\p{L} ]+$/u', $value)) {
        return $label . ' may contain letters and spaces only.';
    }
    if (str_contains($value, '  ')) {
        return 'Double space is not allowed.';
    }
    $words = preg_split('/\s+/', $value) ?: [];
    foreach ($words as $word) {
        if ($word === '') {
            continue;
        }
        $first = mb_substr($word, 0, 1, 'UTF-8');
        $rest = mb_substr($word, 1, null, 'UTF-8');
        if ($first !== mb_strtoupper($first, 'UTF-8') || $rest !== mb_strtolower($rest, 'UTF-8')) {
            return 'Each word in ' . $label . ' must start with a capital letter and the rest small.';
        }
    }
    return '';
}

function validate_zip(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return 'ZIP Code is required.';
    }
    if (!preg_match('/^\d{4}$/', $value)) {
        return 'ZIP Code must be exactly 4 digits.';
    }
    return '';
}

function validate_email(string $value, bool $checkUnique = true): string
{
    $value = trim($value);
    if ($value === '') {
        return 'Email is required.';
    }
    if (preg_match('/\s/', $value)) {
        return 'Email must not contain spaces.';
    }
    if (mb_strlen($value) > 100) {
        return 'Email must be at most 100 characters.';
    }
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    if ($checkUnique && email_taken($value)) {
        return 'This email is already registered.';
    }
    return '';
}

function validate_username(string $value, bool $checkUnique = true): string
{
    $s = seed_params();
    $value = trim($value);
    if ($value === '') {
        return 'Username is required.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $value)) {
        if (!preg_match('/^[A-Za-z]/', $value)) {
            return 'Username must start with a letter.';
        }
        return 'Username may contain letters and digits only.';
    }
    if (strlen($value) < $s['username_min']) {
        return 'Username must be at least ' . $s['username_min'] . ' characters.';
    }
    if (strlen($value) > $s['username_max']) {
        return 'Username must be at most ' . $s['username_max'] . ' characters.';
    }
    if ($checkUnique && username_taken($value)) {
        return 'This username is already taken.';
    }
    return '';
}

function validate_password(string $password, string $confirm): array
{
    $s = seed_params();
    if ($password === '') {
        return ['error' => 'Password is required.', 'strength' => null];
    }
    if (mb_strlen($password) < $s['password_min']) {
        return ['error' => 'Password must be at least ' . $s['password_min'] . ' characters.', 'strength' => password_strength($password)];
    }
    if (mb_strlen($password) > $s['password_max']) {
        return ['error' => 'Password must be at most ' . $s['password_max'] . ' characters.', 'strength' => password_strength($password)];
    }
    $strength = password_strength($password);
    if ($strength['label'] === 'Weak') {
        return ['error' => 'Password is too weak. Mix uppercase letters, lowercase letters, numbers and symbols.', 'strength' => $strength];
    }
    if ($password !== $confirm) {
        return ['error' => 'Passwords do not match.', 'strength' => $strength];
    }
    return ['error' => '', 'strength' => $strength];
}

function validate_security_questions(array $codes): array
{
    $errors = [];
    $labels = ['A', 'B', 'C'];
    $seen = [];
    foreach ([1, 2, 3] as $i) {
        $code = strtoupper(trim((string) ($codes[$i] ?? '')));
        $label = 'Question ' . $labels[$i - 1];
        if ($code === '') {
            $errors[$i] = $label . ' is required.';
            continue;
        }
        if (question_by_code($code) === null) {
            $errors[$i] = $label . ' must be one of the listed security questions.';
            continue;
        }
        if (isset($seen[$code])) {
            $errors[$i] = $label . ' must be different from question ' . $labels[$seen[$code] - 1] . '.';
            continue;
        }
        $seen[$code] = $i;
    }
    return $errors;
}

function validate_security_answers(array $answers): array
{
    $errors = [];
    $labels = ['A', 'B', 'C'];
    foreach ([1, 2, 3] as $i) {
        $value = trim((string) ($answers[$i] ?? ''));
        $label = 'Answer to question ' . $labels[$i - 1];
        if ($value === '') {
            $errors[$i] = $label . ' is required.';
            continue;
        }
        if (mb_strlen($value) < 2 || mb_strlen($value) > 50) {
            $errors[$i] = $label . ' must be 2–50 characters.';
            continue;
        }
        if (!preg_match('/^[\p{L} ]+$/u', $value)) {
            $errors[$i] = $label . ' may contain letters and spaces only.';
            continue;
        }
        if (str_contains($value, '  ')) {
            $errors[$i] = 'Double space is not allowed.';
        }
    }
    return $errors;
}

function validate_name_extension(string $choice, string $other): array
{
    $choice = trim($choice);
    $other = trim($other);
    if ($choice === '') {
        return ['error' => '', 'value' => null];
    }
    if (in_array($choice, ['Jr.', 'Sr.'], true)) {
        return ['error' => '', 'value' => $choice];
    }
    if ($choice !== 'Other') {
        return ['error' => 'Please select a valid name extension.', 'value' => null];
    }
    if ($other === '') {
        return ['error' => 'Please type your name extension.', 'value' => null];
    }
    if (!in_array($other, ['I', 'II', 'III', 'IV', 'IX', 'X'], true)) {
        return ['error' => 'Name extension must be one of I, II, III, IV, IX or X.', 'value' => null];
    }
    return ['error' => '', 'value' => $other];
}

function validate_system_fields(array $in): array
{
    $errors = [];

    $contact = trim((string) ($in['emergency_contact'] ?? ''));
    if ($contact === '') {
        $errors['emergency_contact'] = 'Emergency Contact Number is required.';
    } elseif (!preg_match('/^09\d{9}$/', $contact)) {
        $errors['emergency_contact'] = 'Contact number must be 11 digits and start with 09.';
    }

    $skill = (string) ($in['skill_level'] ?? '');
    if ($skill === '') {
        $errors['skill_level'] = 'Skill Level is required.';
    } elseif (!in_array($skill, ['Beginner', 'Intermediate', 'Advanced', 'Pro'], true)) {
        $errors['skill_level'] = 'Please select a valid skill level.';
    }

    $years = trim((string) ($in['years_playing'] ?? ''));
    if ($years === '') {
        $errors['years_playing'] = 'Years Playing is required.';
    } elseif (!preg_match('/^\d{1,2}$/', $years) || (int) $years > 60) {
        $errors['years_playing'] = 'Years playing must be a whole number between 0 and 60.';
    }

    $court = (string) ($in['preferred_court'] ?? '');
    if ($court === '') {
        $errors['preferred_court'] = 'Preferred Court is required.';
    } elseif (!in_array($court, ['Court 1', 'Court 2', 'Court 3', 'Court 4'], true)) {
        $errors['preferred_court'] = 'Please select a valid court.';
    }

    $notes = trim((string) ($in['medical_notes'] ?? ''));
    if ($notes !== '') {
        if (mb_strlen($notes) > 500) {
            $errors['medical_notes'] = 'Medical notes must be at most 500 characters.';
        } elseif (!preg_match('/^[\p{L}0-9 ,.\-]+$/u', $notes)) {
            $errors['medical_notes'] = 'Medical notes may contain letters, numbers, commas, periods, hyphens and spaces only.';
        } elseif (str_contains($notes, '  ')) {
            $errors['medical_notes'] = 'Double space is not allowed.';
        }
    }

    return $errors;
}

/**
 * Validate the whole registration form. Returns errors, clean values,
 * the server-calculated age and the resolved name extension.
 */
function validate_registration(array $in): array
{
    $s = seed_params();
    $errors = [];

    $id = trim((string) ($in['id_number'] ?? ''));
    $errors['id_number'] = validate_id_number($id);

    $first = trim((string) ($in['first_name'] ?? ''));
    $errors['first_name'] = validate_name($first, 'First Name', true, $s['name_max']);

    $middle = trim((string) ($in['middle_name'] ?? ''));
    $errors['middle_name'] = validate_name($middle, 'Middle Name', false, $s['name_max']);

    $family = trim((string) ($in['family_name'] ?? ''));
    $errors['family_name'] = validate_name($family, 'Family Name', true, $s['name_max']);

    $ext = validate_name_extension((string) ($in['extension'] ?? ''), (string) ($in['extension_other'] ?? ''));
    $errors['extension'] = $ext['error'];

    $birth = validate_birthdate((string) ($in['birthdate'] ?? ''));
    $errors['birthdate'] = $birth['error'];
    $age = $birth['age'];

    $errors['purok_street'] = validate_address_street((string) ($in['purok_street'] ?? ''));
    $errors['barangay'] = validate_address_word((string) ($in['barangay'] ?? ''), 'Barangay');
    $errors['municipality'] = validate_address_word((string) ($in['municipality'] ?? ''), 'Municipality / City');
    $errors['province'] = validate_address_word((string) ($in['province'] ?? ''), 'Province');
    $errors['country'] = validate_address_word((string) ($in['country'] ?? ''), 'Country');
    $errors['zip_code'] = validate_zip((string) ($in['zip_code'] ?? ''));

    $email = strtolower(trim((string) ($in['email'] ?? '')));
    $errors['email'] = validate_email($email);

    $username = trim((string) ($in['username'] ?? ''));
    $errors['username'] = validate_username($username);

    $password = (string) ($in['password'] ?? '');
    $confirm = (string) ($in['password_confirm'] ?? '');
    $pw = validate_password($password, $confirm);
    $errors['password'] = $pw['error'];

    $questions = [
        1 => (string) ($in['auth_question_1'] ?? ''),
        2 => (string) ($in['auth_question_2'] ?? ''),
        3 => (string) ($in['auth_question_3'] ?? ''),
    ];
    foreach (validate_security_questions($questions) as $i => $message) {
        $errors['auth_question_' . $i] = $message;
    }

    $answers = [
        1 => (string) ($in['auth_answer_1'] ?? ''),
        2 => (string) ($in['auth_answer_2'] ?? ''),
        3 => (string) ($in['auth_answer_3'] ?? ''),
    ];
    foreach (validate_security_answers($answers) as $i => $message) {
        $errors['auth_answer_' . $i] = $message;
    }

    $errors = array_merge($errors, validate_system_fields($in));

    if (!isset($in['consent']) || $in['consent'] !== '1') {
        $errors['consent'] = 'You must agree to the Privacy Notice to register.';
    }

    $errors = array_filter($errors, static fn ($v) => $v !== '' && $v !== null);

    return [
        'errors'   => $errors,
        'age'      => $age,
        'extension'=> $ext['value'],
        'strength' => $pw['strength'],
        'questions'=> array_map(static fn ($code) => strtoupper(trim($code)), $questions),
        'values'   => [
            'id_number'        => $id,
            'first_name'       => $first,
            'middle_name'      => $middle,
            'family_name'      => $family,
            'birthdate'        => trim((string) ($in['birthdate'] ?? '')),
            'purok_street'     => trim((string) ($in['purok_street'] ?? '')),
            'barangay'         => trim((string) ($in['barangay'] ?? '')),
            'municipality'     => trim((string) ($in['municipality'] ?? '')),
            'province'         => trim((string) ($in['province'] ?? '')),
            'country'          => trim((string) ($in['country'] ?? '')),
            'zip_code'         => trim((string) ($in['zip_code'] ?? '')),
            'email'            => $email,
            'username'         => $username,
            'emergency_contact'=> trim((string) ($in['emergency_contact'] ?? '')),
            'skill_level'      => (string) ($in['skill_level'] ?? ''),
            'years_playing'    => trim((string) ($in['years_playing'] ?? '')),
            'preferred_court'  => (string) ($in['preferred_court'] ?? ''),
            'medical_notes'    => trim((string) ($in['medical_notes'] ?? '')),
        ],
    ];
}

function validate_new_password(string $password, string $confirm): array
{
    $s = seed_params();
    if ($password === '') {
        return ['error' => 'Password is required.', 'strength' => null];
    }
    if (mb_strlen($password) < $s['password_min']) {
        return ['error' => 'Password must be at least ' . $s['password_min'] . ' characters.', 'strength' => password_strength($password)];
    }
    if (mb_strlen($password) > $s['password_max']) {
        return ['error' => 'Password must be at most ' . $s['password_max'] . ' characters.', 'strength' => password_strength($password)];
    }
    $strength = password_strength($password);
    if ($strength['label'] === 'Weak') {
        return ['error' => 'Password is too weak. Mix uppercase letters, lowercase letters, numbers and symbols.', 'strength' => $strength];
    }
    if ($password !== $confirm) {
        return ['error' => 'Mismatch Password.', 'strength' => $strength];
    }
    return ['error' => '', 'strength' => $strength];
}

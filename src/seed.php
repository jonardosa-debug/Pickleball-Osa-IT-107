<?php
declare(strict_types=1);

/**
 * src/seed.php — the fixed security settings from the updated handout
 * (section 2.3). Every value is defined once, here, and read everywhere
 * else through seed_params(); there is no student-number seed anymore.
 */

function question_bank(): array
{
    return [
        1 => 'What was the name of your first pet?',
        2 => 'Who was your best friend in elementary school?',
        3 => 'Who was your favorite teacher in high school?',
        4 => "What is your mother's maiden first name?",
        5 => 'What street did you live on in Grade 1?',
        6 => 'What was the first song you learned by heart?',
        7 => 'What was the name of your elementary school?',
        8 => 'What dish did you cook for the first time?',
    ];
}

/**
 * The whole bank as selectable options (code => text), used by registration.
 */
function question_options(): array
{
    $options = [];
    foreach (question_bank() as $n => $text) {
        $options['Q' . $n] = $text;
    }
    return $options;
}

/**
 * Look up one question by its code (Q1–Q8). Returns null for anything else.
 */
function question_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if (!preg_match('/^Q([1-8])$/', $code, $m)) {
        return null;
    }
    $bank = question_bank();
    $n = (int) $m[1];
    if (!isset($bank[$n])) {
        return null;
    }
    return ['code' => 'Q' . $n, 'text' => $bank[$n]];
}

/**
 * The fixed values everyone now uses (updated handout, section 2.3).
 *
 * The player picks any three different questions from the bank, so the
 * 'questions' entry below is only the default pre-selection shown on the
 * registration form; registration stores whatever three codes were chosen.
 */
function seed_params(): array
{
    static $params = null;
    if ($params !== null) {
        return $params;
    }

    $bank = question_bank();

    $q = static function (int $n) use ($bank): array {
        return ['code' => 'Q' . $n, 'text' => $bank[$n]];
    };

    $params = [
        'username_min'         => 6,
        'username_max'         => 20,
        'password_min'         => 8,
        'password_max'         => 64,
        'name_max'             => 50,
        'forgot_after'         => 2,
        // Progressive lockout (handout 8.3): after 3 consecutive failures
        // the account is locked 15 seconds, after 6 failures 30 seconds,
        // and after 9 failures 60 seconds.
        'lockout_tiers'        => [15, 30, 60],
        'otp_expiry_minutes'   => 5,
        'idle_minutes'         => 10,
        // DEMO override: when set, the warning appears after this many seconds
        // (counted even while the user is using the dashboard), then a
        // countdown of the same length runs and logs the user out. Only the
        // "Stay logged in" button restarts it. Set to null for the real
        // 10-minute idle timeout.
        'idle_seconds'         => 10,
        'ip_threshold'         => 10,
        'questions'            => [$q(8), $q(3), $q(5)],
    ];

    return $params;
}

function lockout_seconds_for_tier(int $tier): int
{
    $tiers = seed_params()['lockout_tiers'];
    return $tiers[max(0, min(2, $tier - 1))];
}

function age_from_birthdate(string $birthdate): ?int
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate);
    if (!$date) {
        return null;
    }
    $today = new DateTimeImmutable('today');
    if ($date > $today) {
        return -1;
    }
    return (int) $date->diff($today)->y;
}

<?php
declare(strict_types=1);

/**
 * src/seed.php — all numbers come from D1 and D2, the last two digits
 * of the student number. Change them in config.php only.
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

function seed_params(): array
{
    static $params = null;
    if ($params !== null) {
        return $params;
    }

    $d1 = ((int) config('seed.d1', 4)) % 10;
    $d2 = ((int) config('seed.d2', 7)) % 10;
    $bank = question_bank();

    $q = static function (int $n) use ($bank): array {
        return ['code' => 'Q' . $n, 'text' => $bank[$n]];
    };

    $params = [
        'd1'                   => $d1,
        'd2'                   => $d2,
        'username_min'         => 6 + ($d1 % 3),
        'username_max'         => 16 + ($d2 % 5),
        'password_min'         => 8 + ($d2 % 4),
        'password_max'         => 64,
        'name_max'             => 20 + $d2,
        'forgot_after'         => 2 + ($d1 % 2),
        'lockout_tiers'        => [15 + $d1, 30 + (2 * $d1), 60 + (4 * $d1)],
        'otp_expiry_minutes'   => 3 + ($d2 % 3),
        'idle_minutes'         => 5 + ($d1 % 5),
        'ip_threshold'         => 8 + $d2,
        'questions'            => [
            $q((($d2) % 8) + 1),
            $q((($d2 + 3) % 8) + 1),
            $q((($d2 + 5) % 8) + 1),
        ],
    ];

    return $params;
}

/**
 * The table printed on the first page of the documentation.
 */
function seed_table_rows(): array
{
    $s = seed_params();
    return [
        ['Min username length', '6 + (D1 mod 3)', 6 + ($s['d1'] % 3), $s['username_min']],
        ['Max username length', '16 + (D2 mod 5)', 16 + ($s['d2'] % 5), $s['username_max']],
        ['Min password length', '8 + (D2 mod 4)', 8 + ($s['d2'] % 4), $s['password_min']],
        ['Max length of each name field', '20 + D2', 20 + $s['d2'], $s['name_max']],
        ['Failed log-ins before "Forgot Password?"', '2 + (D1 mod 2)', 2 + ($s['d1'] % 2), $s['forgot_after']],
        ['Lockout tier 1 (seconds)', '15 + D1', 15 + $s['d1'], $s['lockout_tiers'][0]],
        ['Lockout tier 2 (seconds)', '30 + (2 × D1)', 30 + (2 * $s['d1']), $s['lockout_tiers'][1]],
        ['Lockout tier 3 (seconds)', '60 + (4 × D1)', 60 + (4 * $s['d1']), $s['lockout_tiers'][2]],
        ['OTP expiry (minutes)', '3 + (D2 mod 3)', 3 + ($s['d2'] % 3), $s['otp_expiry_minutes']],
        ['Idle session timeout (minutes)', '5 + (D1 mod 5)', 5 + ($s['d1'] % 5), $s['idle_minutes']],
        ['IP block threshold (failures / 10 min)', '8 + D2', 8 + $s['d2'], $s['ip_threshold']],
        ['Auth question A', 'Q[(D2 mod 8) + 1]', 'Q' . ((($s['d2']) % 8) + 1), $s['questions'][0]['code']],
        ['Auth question B', 'Q[((D2 + 3) mod 8) + 1]', 'Q' . ((($s['d2'] + 3) % 8) + 1), $s['questions'][1]['code']],
        ['Auth question C', 'Q[((D2 + 5) mod 8) + 1]', 'Q' . ((($s['d2'] + 5) % 8) + 1), $s['questions'][2]['code']],
    ];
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

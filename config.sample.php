<?php
/**
 * config.sample.php — COMMITTED template.
 * Copy this file to config.php and fill in the real values.
 * config.php is listed in .gitignore and must never be committed.
 */
return [
    'app' => [
        // Your approved prospect name. It is printed ABOVE the header on every page.
        'name'        => 'Pickleball Court Booking System',
        'short_name'  => 'Pickleball',
        // Used in the footer: © 2026 <owner>. All rights reserved.
        'owner'       => 'Your Full Name',
        'timezone'    => 'Asia/Manila',
        // Leave empty to auto-detect. Set it when Apache serves the app from a subfolder.
        'base_url'    => '',
        'debug'       => false,
    ],

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'pickleball_secure',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // Your personal seed: D1 = second-to-last digit, D2 = last digit of your student number.
    'seed' => [
        'd1' => 4,
        'd2' => 7,
    ],

    'security' => [
        'session_name'          => 'PB_SESSID',
        'ip_window_minutes'     => 10,
        'ip_block_minutes'      => 10,
        'otp_resend_cooldown'   => 60,   // seconds
        'otp_resend_limit'      => 3,    // per window
        'otp_resend_window'     => 15,   // minutes
        'max_otp_attempts'      => 3,
        'password_history'      => 3,
        'reset_verified_minutes'=> 10,
        'max_username_checks'   => 30,   // per session per 10 minutes
    ],

    'encryption' => [
        // 32 random bytes, base64 encoded. Generate with:
        // php -r "echo base64_encode(random_bytes(32));"
        'key' => 'REPLACE_WITH_A_REAL_32_BYTE_BASE64_KEY',
    ],

    'mail' => [
        // 'smtp' for PHPMailer + SMTP (Gmail App Password or Mailpit).
        // 'log' writes .eml files to logs/mail/ so the project works offline.
        'driver'     => 'log',
        'from_email' => 'no-reply@pickleball.local',
        'from_name'  => 'Pickleball Court Booking System',
        'smtp' => [
            'host'     => '127.0.0.1',
            'port'     => 1025,
            'username' => '',
            'password' => '',
            'secure'   => '', // '', 'tls' or 'ssl'
        ],
        'log_dir' => __DIR__ . '/logs/mail',
    ],

    'captcha' => [
        'length' => 6,
    ],

    'booking' => [
        'open_hour'          => 6,
        'close_hour'         => 22,
        'max_hours'          => 3,
        'days_ahead'         => 7,
        'cancel_before_hours'=> 2,
        'peak_from_hour'     => 17,
    ],
];

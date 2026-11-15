<?php
declare(strict_types=1);

/**
 * php scripts/send_test_email.php            -> sends to the address in config.php
 * php scripts/send_test_email.php you@example.com
 *
 * Checkpoint 1 asks for one test email. This sends a real OTP-style message
 * through the same send_mail() path the application uses, so it proves the
 * PHPMailer wiring, the template and the transport all work.
 *
 * With mail.driver = 'log' (default) the message is written to logs/mail/ as a
 * .eml file you can open in any mail client; switch to 'smtp' in config.php to
 * send through Gmail (App Password) or Mailpit.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../src/bootstrap.php';

$to = $argv[1] ?? (string) config('mail.test_to', 'admin@example.com');
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid address: {$to}\n");
    exit(1);
}

$code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$app = (string) config('app.name');
$expires = config('security.otp_minutes');

$html = '<p>Hello,</p>'
    . '<p>This is a test message from <strong>' . e($app) . '</strong> sent by '
    . '<code>scripts/send_test_email.php</code>.</p>'
    . '<p>Your test code is <strong style="font-size:24px;letter-spacing:4px;">' . $code . '</strong>.</p>'
    . '<p>It expires in ' . (int) $expires . ' minutes.</p>'
    . '<p>If you did not request this code, ignore this email and consider changing your password.</p>';

$text = "Hello,\n\nThis is a test message from {$app}.\n"
    . "Your test code is {$code}.\n"
    . "It expires in {$expires} minutes.\n\n"
    . "If you did not request this code, ignore this email and consider changing your password.\n";

$ok = send_mail($to, 'Test email from ' . $app, $html, $text);

if ($ok) {
    echo "Test email accepted by the mailer.\n";
    echo "  To      : {$to}\n";
    echo "  Driver  : " . config('mail.driver', 'log') . "\n";
    if (config('mail.driver', 'log') === 'log') {
        echo "  Saved as: " . config('mail.log_dir', LOG_DIR . '/mail') . "/*.eml (open it to read the code)\n";
    }
    echo "  Code    : {$code}\n";
    exit(0);
}

fwrite(STDERR, "The mailer reported a failure. Check logs/error.log and your mail settings in config.php.\n");
exit(1);

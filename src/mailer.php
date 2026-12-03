<?php
declare(strict_types=1);

/**
 * src/mailer.php — PHPMailer wrapper.
 *
 * driver = 'smtp' : real SMTP (Gmail App Password, Mailpit, MailHog).
 * driver = 'log'  : writes .eml files to logs/mail/ and a readable logs/mail.log.
 *                   This keeps the whole project testable without a mail server.
 */

function mail_html_template(string $title, string $bodyHtml): string
{
    $app = e((string) config('app.name'));
    return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#f3f6f3;font-family:Arial,Helvetica,sans-serif;color:#1c2a22;">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f3f6f3;padding:24px 12px;">'
        . '<tr><td align="center"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" '
        . 'style="max-width:560px;background:#ffffff;border:1px solid #dfe8e1;border-radius:12px;overflow:hidden;">'
        . '<tr><td style="background:#14532d;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:bold;">'
        . $app . '</td></tr>'
        . '<tr><td style="padding:24px;">'
        . '<h1 style="font-size:20px;margin:0 0 14px;color:#14532d;">' . e($title) . '</h1>'
        . $bodyHtml
        . '</td></tr>'
        . '<tr><td style="padding:16px 24px;background:#f7faf7;color:#5b6b60;font-size:12px;border-top:1px solid #dfe8e1;">'
        . 'This is an automated message from ' . $app . '. Never reply with your password or code.'
        . '</td></tr></table></td></tr></table></body></html>';
}

function send_mail(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
{
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log('send_mail: invalid recipient ' . $to);
        return false;
    }

    $fromEmail = (string) config('mail.from_email', 'no-reply@pickleball.local');
    $fromName  = (string) config('mail.from_name', (string) config('app.name'));
    $htmlBody  = mail_html_template($subject, $htmlBody);
    $textBody  = $textBody !== '' ? $textBody : trim(strip_tags(str_replace(['<br>', '</p>'], "\n", $htmlBody)));

    try {
        if (config('mail.driver', 'log') === 'smtp' && class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = (string) config('mail.smtp.host', '127.0.0.1');
            $mail->Port       = (int) config('mail.smtp.port', 1025);
            $mail->SMTPAuth   = (string) config('mail.smtp.username', '') !== '';
            $mail->Username   = (string) config('mail.smtp.username', '');
            $mail->Password   = (string) config('mail.smtp.password', '');
            $mail->SMTPSecure = (string) config('mail.smtp.secure', '');
            $mail->SMTPAutoTLS = (string) config('mail.smtp.secure', '') !== '';
            $mail->Timeout    = 15;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            // The system owner receives a silent copy of registration-related
            // notifications (never the member's own OTP codes).
            $notifyEmail = (string) config('mail.notify_email', '');
            if ($notifyEmail !== '' && filter_var($notifyEmail, FILTER_VALIDATE_EMAIL)
                && strcasecmp($notifyEmail, $to) !== 0) {
                $mail->addBCC($notifyEmail);
            }
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody;
            if ($mail->send()) {
                return true;
            }
            error_log('SMTP send failed: ' . $mail->ErrorInfo);
        }
    } catch (Throwable $e) {
        error_log('SMTP send failed: ' . $e->getMessage());
        // Fall through to the file driver so a failed SMTP server never loses the code.
    }

    return write_mail_file($to, $subject, $htmlBody, $textBody);
}

function write_mail_file(string $to, string $subject, string $htmlBody, string $textBody): bool
{
    $dir = (string) config('mail.log_dir', LOG_DIR . '/mail');
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        error_log('Cannot create mail log directory: ' . $dir);
        return false;
    }

    $fromEmail = (string) config('mail.from_email', 'no-reply@pickleball.local');
    $fromName  = (string) config('mail.from_name', (string) config('app.name'));
    $notifyEmail = (string) config('mail.notify_email', '');
    $safeTo    = preg_replace('/[^a-zA-Z0-9@._-]/', '_', $to) ?: 'recipient';
    $file      = $dir . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '_' . $safeTo . '.eml';
    $boundary  = 'pb-' . bin2hex(random_bytes(8));

    $headers = [
        'Date: ' . date('r'),
        'From: ' . sprintf('%s <%s>', $fromName, $fromEmail),
        'To: ' . $to,
    ];
    if ($notifyEmail !== '' && filter_var($notifyEmail, FILTER_VALIDATE_EMAIL)
        && strcasecmp($notifyEmail, $to) !== 0) {
        $headers[] = 'Bcc: ' . $notifyEmail;
    }
    $headers = array_merge($headers, [
        'Subject: ' . $subject,
        'Message-ID: <' . bin2hex(random_bytes(8)) . '@pickleball.local>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ]);

    $body = implode("\r\n", $headers) . "\r\n\r\n"
        . '--' . $boundary . "\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $textBody . "\r\n\r\n"
        . '--' . $boundary . "\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $htmlBody . "\r\n\r\n"
        . '--' . $boundary . "--\r\n";

    $ok = @file_put_contents($file, $body) !== false;
    @file_put_contents(
        $dir . '/../mail.log',
        sprintf(
            "[%s] To: %s | Subject: %s | File: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            basename($file),
            str_repeat('-', 70),
            $textBody
        ),
        FILE_APPEND
    );

    return $ok;
}

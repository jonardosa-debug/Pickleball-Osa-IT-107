<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$pending = $_SESSION['pending_register'] ?? null;
if (!$pending) {
    flash('error', 'Please register first. The verification step cannot be opened directly.');
    redirect('register.php');
}

$s = seed_params();
$error = '';
$notice = '';
$isFake = !empty($pending['fake']);

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'verify');

    if ($action === 'resend') {
        if ($isFake) {
            $wait = 60 - (time() - (int) ($pending['last_sent'] ?? 0));
            if ($wait > 0) {
                $error = 'Please wait ' . $wait . ' seconds before requesting another code.';
            } else {
                $_SESSION['pending_register']['last_sent'] = time();
                $notice = 'A new code has been sent.';
            }
        } else {
            $can = otp_can_resend((string) $pending['id_number'], 'register');
            if (!$can['ok']) {
                $error = $can['message'];
            } else {
                $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ? LIMIT 1');
                $stmt->execute([(string) $pending['id_number']]);
                $user = $stmt->fetch();
                if (!$user) {
                    unset($_SESSION['pending_register']);
                    flash('error', 'Please register again.');
                    redirect('register.php');
                }
                $otp = otp_create((string) $pending['id_number'], 'register');
                $sent = otp_send_email($user, 'register', $otp['code'], $otp['expires_at']);
                $_SESSION['pending_register']['last_sent'] = time();
                $notice = $sent
                    ? 'A new code has been sent. The previous code no longer works.'
                    : 'The email could not be sent. Check the mail log or try again.';
            }
        }
    } else {
        if ($isFake) {
            $error = 'The code is incorrect or has expired.';
        } else {
            $check = otp_verify((string) $pending['id_number'], 'register', (string) ($_POST['otp'] ?? ''));
            if ($check['ok']) {
                $stmt = db()->prepare('UPDATE users SET email_verified_at = ? WHERE id_number = ? AND email_verified_at IS NULL');
                $stmt->execute([db_now(), (string) $pending['id_number']]);
                log_activity('ACCOUNT_VERIFIED', (string) $pending['username'], 'Registration OTP accepted.', (string) $pending['id_number']);
                unset($_SESSION['pending_register']);
                flash('success', 'Your account is verified. You can now log in with your password and a new OTP.');
                redirect('login.php');
            }
            $error = $check['message'];
        }
    }
}

$pending = $_SESSION['pending_register'] ?? null;
if (!$pending) {
    redirect('login.php');
}
$resendAt = (int) ($pending['last_sent'] ?? time()) + (int) config('security.otp_resend_cooldown', 60);
$expires = (new DateTimeImmutable('now'))->modify('+' . $s['otp_expiry_minutes'] . ' minutes');

page_header('Verify your email', 'verify', 'auth-page');
?>
<?php auth_card_open('Confirm your email to finish'); ?>
        <div class="eyebrow">Registration · Step 2 of 2</div>
        <h1>Verify your email</h1>
        <p>We sent a six-digit code to <strong><?= e(mask_email((string) $pending['email'])) ?></strong>.
            Enter it below to activate your account. Until the code is accepted, the account cannot log in.</p>
        <p class="field-hint">The code expires in <?= (int) $s['otp_expiry_minutes'] ?> minutes
            (<?= e(pht_format($expires->format('Y-m-d H:i:s'), 'g:i A')) ?> Philippine time).
            Three wrong entries cancel the code.</p>

        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert alert-success" role="status"><?= e($notice) ?></div><?php endif; ?>

        <form method="post" action="<?= e(url('verify.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">
            <div class="field">
                <label for="otp">Six-digit code<span class="req">*</span></label>
                <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                       autocomplete="one-time-code" placeholder="000000" required autofocus>
                <span class="field-hint">Check your inbox and spam folder.</span>
            </div>
            <div class="actions">
                <button type="submit" class="btn">Verify account</button>
            </div>
        </form>

        <hr class="divider">
        <form method="post" action="<?= e(url('verify.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resend">
            <p class="muted">Didn't receive the code?</p>
            <button type="submit" class="btn secondary" data-cooldown="<?= (int) $resendAt ?>">Resend OTP</button>
            <p class="field-hint mt-10">A new code cancels the previous one. You may request at most
                <?= (int) config('security.otp_resend_limit', 3) ?> codes every
                <?= (int) config('security.otp_resend_window', 15) ?> minutes.</p>
        </form>

        <p class="small muted mt-20">Wrong email address?
            <a href="<?= e(url('register.php')) ?>">Start the registration again</a>.</p>
<?php auth_card_close(); ?>
<?php page_footer(); ?>

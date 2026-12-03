<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$pending = $_SESSION['pending_login'] ?? null;
if (!$pending) {
    flash('error', 'Please log in with your username and password first.');
    redirect('login.php');
}

$s = seed_params();
$error = '';
$notice = '';

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'verify');

    if ($action === 'resend') {
        $can = otp_can_resend((string) $pending['id_number'], 'login');
        if (!$can['ok']) {
            $error = $can['message'];
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ? LIMIT 1');
            $stmt->execute([(string) $pending['id_number']]);
            $user = $stmt->fetch();
            if (!$user) {
                unset($_SESSION['pending_login']);
                redirect('login.php');
            }
            $otp = otp_create((string) $pending['id_number'], 'login');
            $sent = otp_send_email($user, 'login', $otp['code'], $otp['expires_at']);
            $_SESSION['pending_login']['last_sent'] = time();
            $notice = $sent
                ? 'A new code has been sent. The previous code no longer works.'
                : 'The email could not be sent. Check the mail log or try again.';
        }
    } else {
        $check = otp_verify((string) $pending['id_number'], 'login', (string) ($_POST['otp'] ?? ''));
        if ($check['ok']) {
            $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ? LIMIT 1');
            $stmt->execute([(string) $pending['id_number']]);
            $user = $stmt->fetch();
            if (!$user || empty($user['email_verified_at'])) {
                unset($_SESSION['pending_login']);
                flash('error', 'The account is no longer available. Please log in again.');
                redirect('login.php');
            }
            session_login_user($user);
            reset_login_failures((string) $user['id_number']);
            clear_login_failure_counter((string) $user['username']);
            unset($_SESSION['lockout_notice']);
            log_activity('LOGIN_SUCCESS', (string) $user['username'], 'Password and log-in OTP accepted.', (string) $user['id_number']);
            flash('success', 'Welcome back, ' . $user['first_name'] . '.');
            redirect('index.php');
        }
        $error = $check['message'];
    }
}

$pending = $_SESSION['pending_login'] ?? null;
if (!$pending) {
    redirect('login.php');
}
$resendAt = (int) ($pending['last_sent'] ?? time()) + (int) config('security.otp_resend_cooldown', 60);
$expires = (new DateTimeImmutable('now'))->modify('+' . $s['otp_expiry_minutes'] . ' minutes');

page_header('Log-in code', 'login', 'auth-page');
?>
<?php auth_card_open('Check your inbox for the code'); ?>
        <div class="eyebrow">Log-in · Step 2 of 2</div>
        <h1>Enter your log-in code</h1>
        <p>We sent a six-digit code to <strong><?= e(mask_email((string) $pending['email'])) ?></strong>.
            No session exists until this code is accepted.</p>
        <p class="field-hint">The code expires in <?= (int) $s['otp_expiry_minutes'] ?> minutes
            (<?= e(pht_format($expires->format('Y-m-d H:i:s'), 'g:i A')) ?> Philippine time).
            Three wrong entries cancel the code.</p>

        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert alert-success" role="status"><?= e($notice) ?></div><?php endif; ?>

        <form method="post" action="<?= e(url('login_otp.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify">
            <div class="field">
                <label for="otp">Six-digit code<span class="req">*</span></label>
                <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                       autocomplete="one-time-code" placeholder="000000" required autofocus>
                <span class="field-hint">Check your inbox and spam folder.</span>
            </div>
            <div class="actions">
                <button type="submit" class="btn">Create session</button>
            </div>
        </form>

        <hr class="divider">
        <form method="post" action="<?= e(url('login_otp.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="resend">
            <p class="muted">Didn't receive the code?</p>
            <button type="submit" class="btn secondary" data-cooldown="<?= (int) $resendAt ?>">Resend OTP</button>
            <p class="field-hint mt-10">A new code cancels the previous one. At most
                <?= (int) config('security.otp_resend_limit', 3) ?> codes every
                <?= (int) config('security.otp_resend_window', 15) ?> minutes.</p>
        </form>

        <p class="small muted mt-20"><a href="<?= e(url('login.php')) ?>">Back to log-in</a></p>
<?php auth_card_close(); ?>
<?php page_footer(); ?>

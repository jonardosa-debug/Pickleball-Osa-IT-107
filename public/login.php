<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$s = seed_params();
$errors = [];
$username = '';
$lockUntil = 0;
$ipUntil = 0;
$showForgot = login_failure_counter() >= $s['forgot_after'];

$notice = $_SESSION['lockout_notice'] ?? null;
if ($notice && (int) $notice['until'] > time()) {
    $username = (string) $notice['username'];
    $lockUntil = (int) $notice['until'];
    $showForgot = true;
} elseif ($notice) {
    unset($_SESSION['lockout_notice']);
}

$ipRemaining = ip_block_remaining(client_ip());
if ($ipRemaining > 0) {
    $ipUntil = time() + $ipRemaining;
}

if (is_post()) {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $ipRemaining = ip_block_remaining(client_ip());
    if ($ipRemaining > 0) {
        $ipUntil = time() + $ipRemaining;
        $errors['general'] = 'Too many failed attempts from this network. Try again later.';
    } elseif (!captcha_verify((string) ($_POST['captcha'] ?? ''))) {
        $errors['captcha'] = 'Please solve the CAPTCHA.';
        log_activity('CAPTCHA_FAILED', $username, 'Log-in CAPTCHA failed.');
    } elseif ($username === '' || $password === '') {
        $errors['general'] = 'Please enter your username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch() ?: null;

        // Do the same expensive hash check whether or not the username exists.
        $dummyHash = '$2y$10$kyA7BeL0mjd3rXVFrJNsd.9xIVAxBO8Lu3F9j.tAlTMHevlVxP3ee';
        $passwordOk = verify_password($password, $user['password_hash'] ?? $dummyHash);

        if ($user !== null) {
            $remaining = account_lock_remaining($user);
            if ($remaining > 0) {
                $lockUntil = time() + $remaining;
                $showForgot = true;
                $errors['general'] = 'This account is temporarily locked.';
            }
        }

        if (!$errors && ($user === null || !$passwordOk)) {
            $result = record_login_failure($username, $user, 'password');
            bump_login_failure_counter();
            log_activity('LOGIN_FAILED', $username, 'Wrong username or password.', $user['id_number'] ?? null);
            $showForgot = login_failure_counter() >= $s['forgot_after'];
            $errors['general'] = 'Invalid username or password.';
            if (!empty($result['locked'])) {
                $lockUntil = time() + (int) $result['remaining'];
                $_SESSION['lockout_notice'] = ['username' => $username, 'until' => $lockUntil];
                $showForgot = true;
            }
            if (!empty($result['ip_blocked'])) {
                $ipUntil = time() + (int) ($result['ip_remaining'] ?? config('security.ip_block_minutes', 10) * 60);
                $errors['general'] = 'Too many failed attempts from this network. Try again later.';
            }
        } elseif (!$errors && $user !== null && $passwordOk) {
            if (empty($user['email_verified_at'])) {
                $_SESSION['pending_register'] = [
                    'fake'      => false,
                    'id_number' => (string) $user['id_number'],
                    'email'     => (string) $user['email'],
                    'username'  => (string) $user['username'],
                    'started'   => time(),
                    'last_sent' => 0,
                ];
                flash('error', 'Your email is not verified yet. Enter the code sent to your inbox, or resend it.');
                redirect('verify.php');
            }

            unset($_SESSION['lockout_notice']);
            $otp = otp_create((string) $user['id_number'], 'login');
            $sent = otp_send_email($user, 'login', $otp['code'], $otp['expires_at']);
            $_SESSION['pending_login'] = [
                'id_number' => (string) $user['id_number'],
                'username'  => (string) $user['username'],
                'email'     => (string) $user['email'],
                'started'   => time(),
                'last_sent' => time(),
            ];
            if (!$sent) {
                flash('info', 'A log-in code was generated, but the email could not be sent. Use Resend OTP below.');
            }
            redirect('login_otp.php');
        }
    }
}

$lockRemaining = max(0, $lockUntil - time());
$ipRemaining = max(0, $ipUntil - time());
$loginBlocked = $lockRemaining > 0 || $ipRemaining > 0;

page_header('Log-in', 'login', 'auth-page');
?>
<?php auth_card_open('Sign in to your account'); ?>
        <div class="eyebrow">Player log-in</div>
        <h1>Log in</h1>
        <p class="muted">Enter your username and password. A six-digit code will be sent to your email
            before the session is created.</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <?php if ($lockRemaining > 0): ?>
            <div class="alert alert-error" role="alert">
                <strong>Account temporarily locked.</strong>
                <span class="countdown" data-countdown-until="<?= (int) $lockUntil ?>"
                      data-label="Try again in" data-disable-selector="#login-btn,#register-link"
                      data-reload-on-zero="1">Try again in <?= (int) $lockRemaining ?>s</span>
            </div>
        <?php endif; ?>

        <?php if ($ipRemaining > 0): ?>
            <div class="alert alert-error" role="alert">
                <strong>Too many failures from this network.</strong>
                <span class="countdown" data-countdown-until="<?= (int) $ipUntil ?>"
                      data-label="Try again in" data-disable-selector="#login-btn,#register-link"
                      data-reload-on-zero="1">Try again in <?= (int) $ipRemaining ?>s</span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php')) ?>" id="login-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Username<span class="req">*</span></label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>"
                       maxlength="<?= (int) $s['username_max'] ?>" autocomplete="username" required>
                <span class="field-hint">Letters and digits only; starts with a letter.</span>
            </div>

            <div class="field mt-10">
                <label for="password">Password<span class="req">*</span></label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" maxlength="64"
                           autocomplete="current-password" required>
                    <button type="button" class="show-password" data-toggle-password="password" aria-pressed="false">Show</button>
                </div>
            </div>

            <div class="field mt-10">
                <label for="captcha">CAPTCHA<span class="req">*</span></label>
                <div class="captcha-row">
                    <img id="captcha-image" src="<?= e(url('captcha.php')) ?>" data-src="<?= e(url('captcha.php')) ?>"
                         alt="CAPTCHA image. Type the characters shown." width="230" height="74">
                    <button type="button" class="btn secondary small" data-captcha-refresh="captcha-image">New image</button>
                    <input type="text" id="captcha" name="captcha" maxlength="6" autocomplete="off"
                           placeholder="Type the characters" required>
                </div>
                <?php if (!empty($errors['captcha'])): ?>
                    <span class="field-error"><?= e($errors['captcha']) ?></span>
                <?php endif; ?>
            </div>

            <div class="actions">
                <button type="submit" class="btn" id="login-btn"<?= $loginBlocked ? ' disabled aria-disabled="true"' : '' ?>>Log in</button>
                <?php if ($loginBlocked): ?>
                    <span class="btn secondary disabled-link" id="register-link" aria-disabled="true">Please register here</span>
                <?php else: ?>
                    <a class="btn secondary" id="register-link" href="<?= e(url('register.php')) ?>">Please register here</a>
                <?php endif; ?>
            </div>
        </form>

        <hr class="divider">
        <p class="muted">After <?= (int) $s['forgot_after'] ?> consecutive failures, the recovery link appears.</p>
        <p>
            <?php if ($showForgot): ?>
                <a href="<?= e(url('forgot_password.php')) ?>"><strong>Forgot Password? Reset Here</strong></a>
            <?php else: ?>
                <span class="muted">Forgot Password? Reset Here</span>
            <?php endif; ?>
        </p>
        <p class="small muted">A failed CAPTCHA does not count as a failed log-in. A wrong username and a
            wrong password always show the same message.</p>
<?php auth_card_close(); ?>
<?php page_footer(); ?>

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
$lastFailedUser = (string) ($_SESSION['last_failed_username'] ?? '');
$showForgot = login_failure_counter($lastFailedUser) >= $s['forgot_after'];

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
            bump_login_failure_counter($username);
            log_activity('LOGIN_FAILED', $username, 'Wrong username or password.', $user['id_number'] ?? null);
            $showForgot = login_failure_counter($username) >= $s['forgot_after'];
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

page_header('Log-in', 'login');
$brand = (string) config('app.short_name', 'Pickleball');
$brandSplit = strripos($brand, 'ball');
$brandLight = $brandSplit !== false && $brandSplit > 0 ? substr($brand, 0, $brandSplit) : $brand;
$brandGold = $brandSplit !== false && $brandSplit > 0 ? substr($brand, $brandSplit) : '';
?>
<section class="landing-hero">
    <div class="landing-inner">
        <div class="landing-copy">
            <h1>Play<br>Connect<br><span>Compete</span></h1>
            <p>Join the pickleball community, book courts, and be part of something bigger.</p>

            <ul class="landing-perks" aria-label="What you can do">
                <li>
                    <span class="perk-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.2"/><path d="M5 20c.9-4 3.5-6 7-6s6.1 2 7 6"/></svg>
                    </span>
                    Find Players
                </li>
                <li>
                    <span class="perk-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M7.5 3v4M16.5 3v4M3.5 9.5h17M8 13h3M8 16.5h6"/></svg>
                    </span>
                    Book Courts
                </li>
                <li>
                    <span class="perk-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4h8v4a4 4 0 0 1-8 0V4Z"/><path d="M8 6H5v2a3 3 0 0 0 3 3M16 6h3v2a3 3 0 0 1-3 3M12 12v5M8.5 20h7M9.5 17h5"/></svg>
                    </span>
                    Track Your Progress
                </li>
            </ul>

            <p class="landing-script">More Than Just a Game</p>
        </div>

        <div class="landing-card-col">
            <section class="auth-card landing-auth-card" aria-labelledby="login-title">
                <div class="auth-card-head">
                    <img class="auth-logo" src="<?= e(asset('img/ball-logo.svg')) ?>" alt="" width="58" height="44">
                    <p class="auth-brand"><?= e($brandLight) ?><span class="gold"><?= e($brandGold) ?></span></p>
                    <p class="auth-tagline">Sign in to your account</p>
                </div>
                <div class="auth-card-body">
                    <h1 id="login-title" class="landing-card-title">Welcome back</h1>
                    <p class="landing-card-sub">Password first, then a six-digit code from your inbox.</p>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
                    <?php endif; ?>

                    <?php $failCount = login_failure_counter((string) ($_SESSION['last_failed_username'] ?? '')); ?>
                    <?php if ($failCount > 0 && $lockRemaining === 0 && $ipRemaining === 0): ?>
                        <?php
                        // Visible progress toward the next lockout tier (3 / 6 / 9 failures).
                        $tiers = $s['lockout_tiers'];
                        $nextTier = $failCount < 3 ? 3 : ($failCount < 6 ? 6 : 9);
                        $remaining = max(0, $nextTier - $failCount);
                        $nextLockSeconds = (int) ($tiers[$failCount < 3 ? 0 : ($failCount < 6 ? 1 : 2)] ?? 60);
                        ?>
                        <div class="alert alert-info attempt-counter" role="status">
                            Failed log-in attempts: <strong><?= (int) $failCount ?></strong>
                            — <?= $remaining > 0
                                ? $remaining . ' more before a temporary lockout (' . $nextLockSeconds . 's).'
                                : 'the account is locked again on the next failure (' . $nextLockSeconds . 's).' ?>
                        </div>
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

                    <form method="post" action="<?= e(url('login.php')) ?>" id="login-form" autocomplete="off">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="username">Username<span class="req">*</span></label>
                            <input type="text" id="username" name="username" value="<?= e($username) ?>"<?= $username !== '' ? ' data-server-filled="1"' : '' ?>
                                   placeholder="juandelacruz"
                                   maxlength="<?= (int) $s['username_max'] ?>" autocomplete="off" spellcheck="false"
                                   autocapitalize="off" autocorrect="off" required>
                            <span class="field-hint">Letters and digits only; starts with a letter.</span>
                        </div>

                        <div class="field mt-10">
                            <label for="password">Password<span class="req">*</span></label>
                            <div class="password-wrap">
                                <input type="password" id="password" name="password" maxlength="64"
                                       placeholder="At least <?= (int) $s['password_min'] ?> characters"
                                       autocomplete="new-password" required>
                                <button type="button" class="show-password" data-toggle-password="password" aria-pressed="false">Show</button>
                            </div>
                        </div>

                        <div class="field mt-10">
                            <label for="captcha">Security check<span class="req">*</span></label>
                            <div class="captcha-row landing-captcha">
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

                        <div class="landing-form-row">
                            <span class="landing-secure-note">Two-step verification</span>
                            <?php if ($showForgot): ?>
                                <a href="<?= e(url('forgot_password.php')) ?>"><strong>Forgot password?</strong></a>
                            <?php else: ?>
                                <span class="muted">Forgot password?</span>
                            <?php endif; ?>
                        </div>

                        <div class="actions">
                            <button type="submit" class="btn landing-signin" id="login-btn"<?= $loginBlocked ? ' disabled aria-disabled="true"' : '' ?>>Sign In &rarr;</button>
                        </div>
                        <p class="small muted mt-10">
                            <?php if ($loginBlocked): ?>
                                <span class="btn secondary disabled-link" id="register-link" aria-disabled="true">Please register here</span>
                            <?php else: ?>
                                <a id="register-link" href="<?= e(url('register.php')) ?>">Don't have an account? <strong>Register</strong></a>
                            <?php endif; ?>
                        </p>
                    </form>

                    <hr class="divider">
                    <p class="small muted">After <?= (int) $s['forgot_after'] ?> consecutive failures, the recovery link appears.
                        A failed CAPTCHA does not count as a failed log-in. A wrong username and a wrong
                        password always show the same message.</p>
                </div>
            </section>
        </div>
    </div>
</section>
<?php page_footer(['login-clear.js']); ?>

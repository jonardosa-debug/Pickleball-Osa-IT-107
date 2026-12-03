<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$s = seed_params();
$error = '';
$notice = '';

if (isset($_GET['restart'])) {
    unset($_SESSION['reset']);
    redirect('forgot_password.php');
}

$reset = $_SESSION['reset'] ?? null;

// Expire a stale recovery session after 30 minutes.
if ($reset && time() - (int) ($reset['started'] ?? 0) > 1800 && empty($reset['verified'])) {
    unset($_SESSION['reset']);
    $reset = null;
    $error = 'The recovery session expired. Please start again.';
}

if ($reset && !empty($reset['verified'])) {
    redirect('change_password.php?token=' . rawurlencode((string) $reset['token']));
}

// Rebuild the question list from the database on every request, so a recovery
// session created before a registration change can never hide real questions.
if ($reset && (int) ($reset['step'] ?? 0) === 2 && !empty($reset['id_number'])) {
    $freshQuestions = [];
    $qStmt = db()->prepare('SELECT question_code FROM auth_answers WHERE id_number = ? ORDER BY id');
    $qStmt->execute([(string) $reset['id_number']]);
    foreach ($qStmt->fetchAll() as $row) {
        $q = question_by_code((string) $row['question_code']);
        if ($q !== null) {
            $freshQuestions[$q['code']] = $q['text'];
        }
    }
    if ($freshQuestions) {
        $reset['questions'] = $freshQuestions;
        $_SESSION['reset']['questions'] = $freshQuestions;
    }
}

$ipRemaining = ip_block_remaining(client_ip());

if (is_post()) {
    verify_csrf();
    $step = (string) ($_POST['step'] ?? '1');
    $ipRemaining = ip_block_remaining(client_ip());

    if ($ipRemaining > 0) {
        $error = 'Too many failed attempts from this network. Try again later.';
    } elseif ($step === '1') {
        if (!captcha_verify((string) ($_POST['captcha'] ?? ''))) {
            $error = 'Please solve the CAPTCHA.';
            log_activity('CAPTCHA_FAILED', (string) ($_POST['username'] ?? ''), 'Forgot-password CAPTCHA failed.');
        } else {
            $username = trim((string) ($_POST['username'] ?? ''));
            if ($username === '') {
                $error = 'Username is required.';
            } else {
                $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
                $stmt->execute([$username]);
                $user = $stmt->fetch() ?: null;

                $questions = [];
                if ($user) {
                    $qStmt = db()->prepare('SELECT question_code FROM auth_answers WHERE id_number = ? ORDER BY id');
                    $qStmt->execute([(string) $user['id_number']]);
                    foreach ($qStmt->fetchAll() as $row) {
                        // Show exactly the questions this account chose at registration.
                        $q = question_by_code((string) $row['question_code']);
                        if ($q !== null) {
                            $questions[$q['code']] = $q['text'];
                        }
                    }
                }
                if (!$questions) {
                    foreach ($s['questions'] as $q) {
                        $questions[$q['code']] = $q['text'];
                    }
                }

                $_SESSION['reset'] = [
                    'step'       => 2,
                    'username'   => $username,
                    'id_number'  => $user['id_number'] ?? null,
                    'exists'     => $user !== null,
                    'questions'  => $questions,
                    'started'    => time(),
                    'last_sent'  => 0,
                    'verified'   => false,
                ];
                log_activity('RESET_REQUESTED', $username, 'Forgot-password flow started.', $user['id_number'] ?? null);
                redirect('forgot_password.php');
            }
        }
    } elseif ($step === '2' && $reset && (int) $reset['step'] === 2) {
        $username = (string) $reset['username'];
        $questionCode = (string) ($_POST['question_code'] ?? '');
        $answer = trim((string) ($_POST['answer'] ?? ''));
        $answerConfirm = trim((string) ($_POST['answer_confirm'] ?? ''));

        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch() ?: null;

        if (!isset($reset['questions'][$questionCode])) {
            $error = 'Please choose one of your registered questions.';
        } elseif ($answer === '' || $answerConfirm === '') {
            $error = 'Your Answer and Re-enter Answer are both required.';
        } elseif ($answer !== $answerConfirm) {
            $error = 'Answers do not match.';
        } elseif (mb_strlen($answer) < 2 || mb_strlen($answer) > 50) {
            $error = 'Answer must be 2–50 characters.';
        } elseif (!preg_match('/^[\p{L} ]+$/u', $answer)) {
            $error = 'Answer may contain letters and spaces only.';
        } elseif (str_contains($answer, '  ')) {
            $error = 'Double space is not allowed.';
        } else {
            $remaining = account_lock_remaining($user);
            if ($user && $remaining > 0) {
                $error = 'This account is temporarily locked. Try again later.';
                $notice = 'LOCK:' . (time() + $remaining);
            } else {
                $correct = false;
                if ($user) {
                    $aStmt = db()->prepare('SELECT answer_hash FROM auth_answers WHERE id_number = ? AND question_code = ? LIMIT 1');
                    $aStmt->execute([(string) $user['id_number'], $questionCode]);
                    $hash = (string) ($aStmt->fetchColumn() ?: '');
                    $correct = $hash !== '' && verify_answer($answer, $hash);
                } else {
                    // Same expensive check for a username that does not exist.
                    verify_answer($answer, '$2y$10$kyA7BeL0mjd3rXVFrJNsd.9xIVAxBO8Lu3F9j.tAlTMHevlVxP3ee');
                }

                if (!$correct) {
                    if ($user) {
                        $result = record_login_failure($username, $user, 'recovery_answer');
                        log_activity('LOGIN_FAILED', $username, 'Wrong recovery answer.', (string) $user['id_number']);
                        if (!empty($result['locked'])) {
                            $notice = 'LOCK:' . (time() + (int) $result['remaining']);
                        }
                    } else {
                        log_activity('LOGIN_FAILED', $username, 'Wrong recovery answer for unknown username.');
                    }
                    $error = 'Incorrect answer.';
                } else {
                    $otp = otp_create((string) $user['id_number'], 'reset');
                    $sent = otp_send_email($user, 'reset', $otp['code'], $otp['expires_at']);
                    $_SESSION['reset']['step'] = 3;
                    $_SESSION['reset']['last_sent'] = time();
                    $_SESSION['reset']['otp_expires'] = $otp['expires_at'];
                    if (!$sent) {
                        flash('info', 'A reset code was generated, but the email could not be sent. Use Resend OTP below.');
                    }
                    redirect('forgot_password.php');
                }
            }
        }
    } elseif ($step === 'resend' && $reset && (int) $reset['step'] === 3) {
        $can = otp_can_resend((string) $reset['id_number'], 'reset');
        if (!$can['ok']) {
            $error = $can['message'];
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ? LIMIT 1');
            $stmt->execute([(string) $reset['id_number']]);
            $user = $stmt->fetch();
            if ($user) {
                $otp = otp_create((string) $reset['id_number'], 'reset');
                $sent = otp_send_email($user, 'reset', $otp['code'], $otp['expires_at']);
                $_SESSION['reset']['last_sent'] = time();
                $_SESSION['reset']['otp_expires'] = $otp['expires_at'];
                $notice = $sent ? 'A new reset code has been sent.' : 'The email could not be sent.';
            }
        }
    } elseif ($step === 'verify_otp' && $reset && (int) $reset['step'] === 3) {
        $check = otp_verify((string) $reset['id_number'], 'reset', (string) ($_POST['otp'] ?? ''));
        if ($check['ok']) {
            $_SESSION['reset']['step'] = 4;
            $_SESSION['reset']['verified'] = true;
            $_SESSION['reset']['token'] = bin2hex(random_bytes(32));
            $_SESSION['reset']['verified_at'] = time();
            redirect('change_password.php?token=' . rawurlencode($_SESSION['reset']['token']));
        }
        $error = $check['message'];
    } else {
        $error = 'The recovery step is no longer valid. Please start again.';
        unset($_SESSION['reset']);
    }
}

$reset = $_SESSION['reset'] ?? null;
$step = $reset ? (int) $reset['step'] : 1;

page_header('Forgot Password', 'forgot', 'auth-page');
?>
<?php auth_card_open('Recover access to your account'); ?>
        <div class="eyebrow">Account recovery</div>
        <h1>Forgot Password</h1>

        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($notice && !str_starts_with($notice, 'LOCK:')): ?>
            <div class="alert alert-success" role="status"><?= e($notice) ?></div>
        <?php endif; ?>
        <?php if ($notice && str_starts_with($notice, 'LOCK:')): ?>
            <div class="alert alert-error" role="alert">
                <strong>Account temporarily locked.</strong>
                <span class="countdown" data-countdown-until="<?= (int) substr($notice, 5) ?>"
                      data-label="Try again in" data-reload-on-zero="1">Try again in a moment</span>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <p class="muted">Enter your username and solve the CAPTCHA. The same message is shown whether
                or not the username exists.</p>
            <form method="post" action="<?= e(url('forgot_password.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="1">
                <div class="field">
                    <label for="username">Username<span class="req">*</span></label>
                    <input type="text" id="username" name="username" maxlength="<?= (int) $s['username_max'] ?>"
                           placeholder="Enter your username" autocomplete="off" spellcheck="false"
                           autocapitalize="off" autocorrect="off" required>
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
                </div>
                <div class="actions">
                    <button type="submit" class="btn">Continue</button>
                    <a class="btn secondary" href="<?= e(url('login.php')) ?>">Back to log-in</a>
                </div>
            </form>

        <?php elseif ($step === 2): ?>
            <p class="muted">Choose one of the questions registered to
                <strong><?= e((string) $reset['username']) ?></strong>, then enter your answer twice.</p>
            <form method="post" action="<?= e(url('forgot_password.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="2">
                <div class="field">
                    <label for="question_code">Choose the following question<span class="req">*</span></label>
                    <select id="question_code" name="question_code" required>
                        <option value="">Select one</option>
                        <?php foreach ($reset['questions'] as $code => $text): ?>
                            <option value="<?= e($code) ?>"><?= e($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field mt-10">
                    <label for="answer">Your Answer<span class="req">*</span></label>
                    <input type="text" id="answer" name="answer" maxlength="50" placeholder="Your answer" required>
                </div>
                <div class="field mt-10">
                    <label for="answer_confirm">Re-enter Answer<span class="req">*</span></label>
                    <input type="text" id="answer_confirm" name="answer_confirm" maxlength="50"
                           placeholder="Re-enter your answer" required>
                    <span class="field-hint">The two answers must match before the server checks the hash.</span>
                </div>
                <div class="actions">
                    <button type="submit" class="btn">Check answer</button>
                    <a class="btn secondary" href="<?= e(url('forgot_password.php?restart=1')) ?>">Start over</a>
                </div>
            </form>

        <?php elseif ($step === 3): ?>
            <p>We sent a six-digit reset code to the email registered to
                <strong><?= e((string) $reset['username']) ?></strong>.</p>
            <p class="field-hint">The code expires in <?= (int) $s['otp_expiry_minutes'] ?> minutes.
                Three wrong entries cancel it. The Change Password page opens only after the correct code.</p>
            <form method="post" action="<?= e(url('forgot_password.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="verify_otp">
                <div class="field">
                    <label for="otp">Six-digit code<span class="req">*</span></label>
                    <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                           autocomplete="one-time-code" placeholder="000000" required autofocus>
                </div>
                <div class="actions">
                    <button type="submit" class="btn">Verify code</button>
                </div>
            </form>
            <hr class="divider">
            <form method="post" action="<?= e(url('forgot_password.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="resend">
                <button type="submit" class="btn secondary"
                        data-cooldown="<?= (int) (($reset['last_sent'] ?? time()) + (int) config('security.otp_resend_cooldown', 60)) ?>">Resend OTP</button>
            </form>

        <?php else: ?>
            <p class="muted">Your code was accepted. Continue to change your password.</p>
            <div class="actions">
                <a class="btn" href="<?= e(url('change_password.php?token=' . rawurlencode($reset['token'] ?? ''))) ?>">Change Password</a>
            </div>
        <?php endif; ?>

        <p class="small muted mt-20"><a href="<?= e(url('login.php')) ?>">Back to log-in</a></p>
<?php auth_card_close(); ?>
<?php page_footer(); ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

if (is_logged_in()) {
    redirect('index.php');
}

$reset = $_SESSION['reset'] ?? null;
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$verified = $reset
    && !empty($reset['verified'])
    && (int) ($reset['step'] ?? 0) === 4
    && !empty($reset['token'])
    && hash_equals((string) $reset['token'], $token)
    && (time() - (int) ($reset['verified_at'] ?? 0)) <= ((int) config('security.reset_verified_minutes', 10) * 60);

if (!$verified) {
    unset($_SESSION['reset']);
    abort_request(403, 'Access denied', 'The Change Password page can only be opened after the security question and the reset OTP have both been verified. Start the Forgot Password flow again.');
}

$s = seed_params();
$error = '';
$notice = '';

if (is_post()) {
    verify_csrf();
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    $check = validate_new_password($password, $confirm);

    if ($check['error'] !== '') {
        $error = $check['error'];
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE id_number = ? LIMIT 1');
        $stmt->execute([(string) $reset['id_number']]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['reset']);
            flash('error', 'The account no longer exists.');
            redirect('login.php');
        }

        $hist = db()->prepare('SELECT password_hash FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT ?');
        $hist->bindValue(1, (string) $user['id_number']);
        $hist->bindValue(2, (int) config('security.password_history', 3), PDO::PARAM_INT);
        $hist->execute();
        $reused = false;
        foreach ($hist->fetchAll() as $row) {
            if (password_verify($password, (string) $row['password_hash'])) {
                $reused = true;
                break;
            }
        }

        if ($reused) {
            $error = 'You cannot reuse a recent password.';
        } else {
            $newHash = hash_password($password);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE users SET password_hash = ?, failed_attempts = 0, lockout_tier = 0, locked_until = NULL WHERE id_number = ?')
                    ->execute([$newHash, (string) $user['id_number']]);
                $pdo->prepare('INSERT INTO password_history (id_number, password_hash, created_at) VALUES (?, ?, ?)')
                    ->execute([(string) $user['id_number'], $newHash, db_now()]);

                // Keep only the newest 3 history rows for this account.
                $keep = (int) config('security.password_history', 3);
                $pdo->prepare(
                    'DELETE FROM password_history WHERE id_number = ? AND id NOT IN
                     (SELECT id FROM (SELECT id FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT ' . $keep . ') AS keep_rows)'
                )->execute([(string) $user['id_number'], (string) $user['id_number']]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            log_activity('PASSWORD_CHANGED', (string) $user['username'], 'Password reset completed.', (string) $user['id_number']);
            send_password_changed_alert($user);
            unset($_SESSION['reset']);
            flash('success', 'Successfully Change Password. You can now log in with your new password.');
            redirect('login.php');
        }
    }
}

$reset = $_SESSION['reset'] ?? null;
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');

page_header('Change Password', 'change', 'auth-page');
?>
<?php auth_card_open('Set a new password'); ?>
        <div class="eyebrow">Account recovery · Final step</div>
        <h1>Change Password</h1>
        <p>Your security answer and reset OTP were verified. Choose a new password. This page is
            single-use: after the password is changed, the link and this session can no longer be used.</p>

        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($notice): ?><div class="alert alert-success" role="status"><?= e($notice) ?></div><?php endif; ?>

        <form method="post" action="<?= e(url('change_password.php?token=' . rawurlencode($token))) ?>"
              data-password-min="<?= (int) $s['password_min'] ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="field">
                <label for="password">Enter Password<span class="req">*</span></label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" maxlength="64" required autofocus>
                    <button type="button" class="show-password" data-toggle-password="password" aria-pressed="false">Show</button>
                </div>
                <div class="strength">
                    <div class="strength-track"><div class="strength-fill" id="strength-fill"></div></div>
                    <span class="strength-label" id="strength-label">Strength: —</span>
                </div>
                <span class="field-hint">At least <?= (int) $s['password_min'] ?> characters, maximum 64.
                    Weak passwords are not accepted. The last
                    <?= (int) config('security.password_history', 3) ?> passwords cannot be reused.</span>
            </div>
            <div class="field mt-10">
                <label for="password_confirm">Re-enter Password<span class="req">*</span></label>
                <div class="password-wrap">
                    <input type="password" id="password_confirm" name="password_confirm" maxlength="64" required>
                    <button type="button" class="show-password" data-toggle-password="password_confirm" aria-pressed="false">Show</button>
                </div>
            </div>
            <div class="actions">
                <button type="submit" class="btn">Change Password</button>
                <a class="btn secondary" href="<?= e(url('login.php')) ?>">Cancel</a>
            </div>
        </form>
<?php auth_card_close(); ?>
<?php page_footer(['change-password.js']); ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

require_login();
$user = current_user();
$medical = decrypt_sensitive($user['medical_notes_enc'] ?? null);

$historyStmt = db()->prepare('SELECT created_at FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT 1');
$historyStmt->execute([(string) $user['id_number']]);
$lastPasswordChange = $historyStmt->fetchColumn();

$bookingStmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE id_number = ? AND status = "confirmed"');
$bookingStmt->execute([(string) $user['id_number']]);
$activeBookings = (int) $bookingStmt->fetchColumn();

page_header('My Account', 'profile');
?>
<main class="container">
    <div class="dashboard-head">
        <div>
            <div class="eyebrow">Player account</div>
            <h1>My Account</h1>
            <p class="muted">Signed in as <strong><?= e($user['username']) ?></strong>
                (<?= e(ucfirst($user['role'])) ?>). Only you can see this page and your decrypted medical notes.</p>
        </div>
        <div class="actions">
            <a class="btn" href="<?= e(url('bookings.php')) ?>">Book a Court</a>
            <?php if (is_admin()): ?>
                <a class="btn secondary" href="<?= e(url('dashboard.php')) ?>">Monitoring Dashboard</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="two-col">
        <section class="card">
            <h2>Identity</h2>
            <dl class="definition-list">
                <dt>ID Number</dt><dd><?= e($user['id_number']) ?></dd>
                <dt>Full name</dt><dd><?= e(trim($user['first_name'] . ' ' . ($user['middle_name'] ?? '') . ' ' . $user['family_name'] . ' ' . ($user['name_extension'] ?? ''))) ?></dd>
                <dt>Birthdate</dt><dd><?= e(pht_format($user['birthdate'], 'F j, Y')) ?></dd>
                <dt>Age</dt><dd><?= (int) $user['age'] ?></dd>
                <dt>Email</dt><dd><?= e($user['email']) ?></dd>
                <dt>Email verified</dt><dd><?= e(pht_format($user['email_verified_at'], 'M j, Y g:i A')) ?></dd>
                <dt>Consent recorded</dt><dd><?= e(pht_format($user['consent_at'], 'M j, Y g:i A')) ?></dd>
            </dl>
        </section>

        <section class="card">
            <h2>Address</h2>
            <dl class="definition-list">
                <dt>Purok / Street</dt><dd><?= e($user['purok_street']) ?></dd>
                <dt>Barangay</dt><dd><?= e($user['barangay']) ?></dd>
                <dt>Municipality / City</dt><dd><?= e($user['municipality']) ?></dd>
                <dt>Province</dt><dd><?= e($user['province']) ?></dd>
                <dt>Country</dt><dd><?= e($user['country']) ?></dd>
                <dt>ZIP Code</dt><dd><?= e($user['zip_code']) ?></dd>
            </dl>
        </section>
    </div>

    <div class="two-col mt-20">
        <section class="card">
            <h2>Pickleball profile</h2>
            <dl class="definition-list">
                <dt>Emergency contact</dt><dd><?= e($user['emergency_contact']) ?></dd>
                <dt>Skill level</dt><dd><?= e($user['skill_level']) ?></dd>
                <dt>Years playing</dt><dd><?= (int) $user['years_playing'] ?></dd>
                <dt>Preferred court</dt><dd><?= e($user['preferred_court']) ?></dd>
                <dt>Medical notes</dt><dd><?= $medical !== null && $medical !== '' ? e($medical) : '<span class="muted">Not provided</span>' ?></dd>
            </dl>
            <p class="field-hint mt-10">Medical notes are encrypted with AES-256-GCM in the database and
                decrypted only for this owner view.</p>
        </section>

        <section class="card">
            <h2>Security</h2>
            <dl class="definition-list">
                <dt>Last log-in</dt><dd><?= e(pht_format($user['last_login_at'], 'M j, Y g:i A')) ?></dd>
                <dt>Password changed</dt><dd><?= e(pht_format($lastPasswordChange ?: null, 'M j, Y g:i A')) ?></dd>
                <dt>Failed attempts</dt><dd><?= (int) $user['failed_attempts'] ?></dd>
                <dt>Lockout tier</dt><dd><?= (int) $user['lockout_tier'] ?></dd>
                <dt>Active bookings</dt><dd><?= $activeBookings ?></dd>
            </dl>
            <p class="field-hint mt-10">Idle timeout: <?= (int) seed_params()['idle_minutes'] ?> minutes.
                You are warned one minute before the session ends.</p>
            <div class="actions">
                <a class="btn secondary" href="<?= e(url('forgot_password.php')) ?>">Reset password</a>
            </div>
        </section>
    </div>
</main>
<?php page_footer(); ?>

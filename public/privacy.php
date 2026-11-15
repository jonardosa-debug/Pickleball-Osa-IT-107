<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

page_header('Privacy Notice', 'privacy');
?>
<main class="container narrow">
    <div class="card">
        <div class="eyebrow">Republic Act No. 10173 · Data Privacy Act of 2012</div>
        <h1>Privacy Notice</h1>
        <p class="muted">This notice explains what the <?= e((string) config('app.name')) ?> collects,
            why it is needed, how it is protected, how long it is kept, and how you can exercise
            your rights as a data subject.</p>

        <h2>1. What we collect</h2>
        <ul>
            <li><strong>Identity and contact data:</strong> ID Number, first name, middle name, family
                name, name extension, birthdate, age, email address and username.</li>
            <li><strong>Address data:</strong> Purok / Street, Barangay, Municipality / City, Province,
                Country and ZIP Code.</li>
            <li><strong>Account security data:</strong> password hash, three hashed security answers,
                one-time code hashes, log-in attempts, IP address and browser/device information.</li>
            <li><strong>Booking data:</strong> court, date, time, number of players and amount due.</li>
            <li><strong>System fields:</strong> emergency contact number, skill level, years playing,
                preferred court, and optional medical notes / known allergies.</li>
        </ul>

        <h2>2. Why we need each field</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Field</th><th>Why it is collected</th></tr></thead>
                <tbody>
                    <tr><td>ID Number</td><td>Primary identifier of your account and booking records.</td></tr>
                    <tr><td>Name and birthdate</td><td>Identify you, address you correctly and confirm you are at least 18.</td></tr>
                    <tr><td>Address</td><td>Contact and verification information for court operations.</td></tr>
                    <tr><td>Email address</td><td>Send OTPs and security alerts. It must be an inbox you can open.</td></tr>
                    <tr><td>Username and password</td><td>Authenticate you. Only the password hash is stored.</td></tr>
                    <tr><td>Security questions</td><td>Recover your account when you forget your password. Answers are hashed.</td></tr>
                    <tr><td>Emergency contact number</td><td>Reach someone if an urgent court-side incident involves you.</td></tr>
                    <tr><td>Skill level and years playing</td><td>Match you with suitable courts and playing groups.</td></tr>
                    <tr><td>Preferred court</td><td>Remember your usual booking preference.</td></tr>
                    <tr><td>Medical notes / allergies (optional)</td><td>Help staff respond to a medical emergency. This is sensitive personal information and is encrypted at rest.</td></tr>
                    <tr><td>IP address and user agent</td><td>Detect and investigate attacks, lockouts and suspicious log-ins.</td></tr>
                </tbody>
            </table>
        </div>

        <h2>3. How we protect your data</h2>
        <ul>
            <li>Passwords, security answers and one-time codes are stored as irreversible hashes.</li>
            <li>Medical notes are encrypted with AES-256-GCM and decrypted only for you (the owner).</li>
            <li>All database queries use prepared statements; output is escaped against cross-site scripting.</li>
            <li>Sessions are HttpOnly, SameSite and expire after <?= (int) seed_params()['idle_minutes'] ?> minutes of inactivity.</li>
            <li>Log-in attempts are limited by a progressive lockout and by IP blocking.</li>
            <li>Security events are recorded in an append-only activity log.</li>
        </ul>

        <h2>4. How long we keep it</h2>
        <p>Account and booking records are kept for the current school year and the period required by
            the institution for audit and grading. Activity logs are kept for the duration of the
            project and are never edited or deleted through the application. One-time codes expire
            after <?= (int) seed_params()['otp_expiry_minutes'] ?> minutes and are marked used after a
            successful verification.</p>

        <h2>5. Who can see it</h2>
        <p>Only you can see your own account details and decrypted medical notes. The administrator can
            see account and booking records and the security activity log, but the dashboard never
            shows passwords, answers or one-time codes. We do not sell or share your data with third
            parties.</p>

        <h2>6. Your rights</h2>
        <p>Under RA 10173 you have the right to be informed, to object, to access, to rectify, to erase
            or block, to damages, to file a complaint, and to data portability. To exercise these
            rights, contact the system administrator using the details below.</p>

        <h2>7. Consent</h2>
        <p>Registration is refused unless you tick the consent checkbox. The date and time of your
            consent is stored with your account so the system can show that consent was given.</p>

        <h2>8. Contact</h2>
        <p><strong>Data Protection Contact:</strong> <?= e((string) config('app.owner')) ?><br>
            <strong>System:</strong> <?= e((string) config('app.name')) ?><br>
            <strong>Email:</strong> <?= e((string) config('mail.from_email')) ?></p>

        <div class="actions">
            <a class="btn" href="<?= e(url('register.php')) ?>">Back to Registration</a>
            <a class="btn secondary" href="<?= e(url('index.php')) ?>">Home</a>
        </div>
    </div>
</main>
<?php page_footer(); ?>

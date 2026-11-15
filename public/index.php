<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

$user = current_user();
page_header('Home', 'home');
?>
<?php if ($user): ?>
    <section class="hero">
        <div class="hero-inner">
            <div>
                <div class="eyebrow">Secure player portal</div>
                <h1>Welcome back, <span><?= e($user['first_name']) ?></span>.</h1>
                <p>Your account is verified and protected by two-step log-in, a server-side lockout,
                    hashed credentials and an append-only activity log.</p>
                <div class="actions">
                    <a class="btn gold" href="<?= e(url('bookings.php')) ?>">Book a Court</a>
                    <a class="btn secondary" href="<?= e(url('profile.php')) ?>">My Account</a>
                    <?php if (is_admin()): ?>
                        <a class="btn" href="<?= e(url('dashboard.php')) ?>">Monitoring Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="hero-card">
                <h2>Your session</h2>
                <ul>
                    <li>Idle timeout: <?= (int) seed_params()['idle_minutes'] ?> minutes</li>
                    <li>You will be warned one minute before logout</li>
                    <li>Log-out destroys the session on the server</li>
                    <li>Role: <?= e(ucfirst($user['role'])) ?></li>
                </ul>
            </div>
        </div>
    </section>
<?php else: ?>
    <section class="hero">
        <div class="hero-inner">
            <div>
                <div class="eyebrow">IT 107 · Information Assurance and Security 1</div>
                <h1>Book your court.<br><span>Keep your account safe.</span></h1>
                <p>A working pickleball court booking system built around secure registration,
                    email verification, two-step log-in, progressive lockout and a monitoring dashboard.</p>
                <div class="actions">
                    <a class="btn gold" href="<?= e(url('register.php')) ?>">Create an account</a>
                    <a class="btn secondary" href="<?= e(url('login.php')) ?>">Log in</a>
                </div>
            </div>
            <div class="hero-card">
                <h2>Every account is protected</h2>
                <ul>
                    <li>6-digit email OTP on register, log-in and reset</li>
                    <li>Hashed passwords, answers and one-time codes</li>
                    <li>Seeded lockout and IP blocking</li>
                    <li>Alert emails when an account is attacked</li>
                </ul>
            </div>
        </div>
    </section>
<?php endif; ?>

<main class="container">
    <div class="grid three">
        <div class="feature-card">
            <div class="feature-icon" aria-hidden="true">🏟️</div>
            <h3>Book a court</h3>
            <p>Choose a court, date and time. The database prevents double booking at the slot level,
                not only in the browser.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon" aria-hidden="true">🔐</div>
            <h3>Two-step log-in</h3>
            <p>Your password is only the first step. A six-digit code sent to your inbox creates the
                session, and no session exists before it is accepted.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon" aria-hidden="true">📊</div>
            <h3>Accountability</h3>
            <p>Registration, log-ins, lockouts, OTP failures and admin views are written to an
                append-only activity log.</p>
        </div>
    </div>

    <div class="card mt-20">
        <div class="two-col">
            <div>
                <div class="eyebrow">How it works</div>
                <h2>Secure from the first form</h2>
                <p>Registration validates every core and system field on the server, requires consent
                    under RA 10173, and refuses bots with a honeypot and a server-checked CAPTCHA.</p>
                <p>Your medical notes are encrypted with AES-256-GCM at rest. Passwords, security
                    answers and OTPs are hashed and can never be read from the database.</p>
            </div>
            <div>
                <div class="eyebrow">Built for the demo</div>
                <h2>What you can show live</h2>
                <ul>
                    <li>Bad input rejected with JavaScript turned off</li>
                    <li>OTP delivered to a real inbox (or local mail log)</li>
                    <li>Three failed log-ins produce a lockout and an alert email</li>
                    <li>Forgot and Change Password end to end</li>
                    <li>Monitoring script and read-only dashboard</li>
                </ul>
            </div>
        </div>
    </div>
</main>
<?php page_footer(); ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

page_header('About & Contact', 'about');
?>
<?php auth_card_open('The club behind the courts', true); ?>
        <div class="eyebrow">About the club</div>
        <h1>About PickleBall</h1>
        <p class="muted">The <?= e((string) config('app.name')) ?> is the official court reservation
            platform of the club. Members register once, verify their e-mail, and reserve courts with a
            two-step log-in that keeps every booking authenticated and every reservation recorded.</p>

        <div class="card mt-20">
            <h2>What we offer</h2>
            <ul class="feature-list">
                <li><strong>Four competition courts</strong> open daily from 6:00 AM to 9:00 PM.</li>
                <li><strong>Real-time availability</strong> — the database prevents double booking at
                    the slot level, not just in the browser.</li>
                <li><strong>Secure accounts</strong> — hashed credentials, one-time codes, lockouts and
                    an append-only activity log.</li>
                <li><strong>Instant e-mail confirmation</strong> with every reservation and security event.</li>
            </ul>
        </div>

        <div class="card mt-20" id="contact">
            <h2>Contact us</h2>
            <div class="definition-list">
                <dt>Club manager</dt><dd><?= e((string) config('app.owner', '')) ?></dd>
                <dt>E-mail</dt><dd><a href="mailto:jonardosa@gmail.com">jonardosa@gmail.com</a></dd>
                <dt>Location</dt><dd>Butuan City, Agusan del Norte, Philippines</dd>
                <dt>Court hours</dt><dd>6:00 AM – 9:00 PM, every day</dd>
            </div>
            <p class="muted mt-10">For reservation problems, include your username and the booking
                reference so we can find it in the activity log.</p>
            <div class="actions">
                <a class="btn" href="<?= e(url('bookings.php')) ?>">Reserve a court</a>
                <a class="btn secondary" href="<?= e(url('index.php')) ?>">Back to Home</a>
            </div>
        </div>
<?php auth_card_close(); ?>
<?php page_footer(); ?>

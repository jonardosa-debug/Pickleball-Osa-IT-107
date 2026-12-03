<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

$user = current_user();
$brand = (string) config('app.short_name', 'Pickleball');
$brandSplit = strripos($brand, 'ball');
$brandLight = $brandSplit !== false && $brandSplit > 0 ? substr($brand, 0, $brandSplit) : $brand;
$brandGold = $brandSplit !== false && $brandSplit > 0 ? substr($brand, $brandSplit) : '';
page_header('Home', 'home');
?>
<?php if ($user): ?>
<?php
$firstName = (string) $user['first_name'];

// Read-only dashboard statistics.
$totalBookings = (int) db()->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$courtCount = (int) db()->query('SELECT COUNT(*) FROM courts WHERE active = 1')->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE booking_date >= ? AND status = "confirmed"');
$stmt->execute([date('Y-m-d')]);
$pendingCount = (int) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE booking_date < ? OR (booking_date = ? AND status = "paid")');
$stmt->execute([date('Y-m-d'), date('Y-m-d')]);
$completedCount = (int) $stmt->fetchColumn();

// Week-over-week growth for the stat arrows.
$weekAgo = date('Y-m-d', strtotime('-7 days'));
$twoWeeksAgo = date('Y-m-d', strtotime('-14 days'));
$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE created_at >= ?');
$stmt->execute([$weekAgo . ' 00:00:00']);
$thisWeek = (int) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE created_at >= ? AND created_at < ?');
$stmt->execute([$twoWeeksAgo . ' 00:00:00', $weekAgo . ' 00:00:00']);
$lastWeek = (int) $stmt->fetchColumn();
$growth = $lastWeek > 0 ? (int) round((($thisWeek - $lastWeek) / $lastWeek) * 100) : ($thisWeek > 0 ? 100 : 0);

// Courts with live occupancy for today.
$courtsToday = [];
$stmt = db()->prepare('SELECT court_id FROM bookings WHERE booking_date = ? AND status IN ("confirmed","paid")');
$stmt->execute([date('Y-m-d')]);
foreach ($stmt->fetchAll() as $row) {
    $courtsToday[(int) $row['court_id']] = true;
}

// Recent booking activity across the club (latest six).
$recent = db()->query(
    'SELECT b.ref, b.booking_date, b.start_hour, b.hours, b.status, u.first_name, u.family_name, c.name AS court_name
     FROM bookings b
     JOIN users u ON u.id_number = b.id_number
     JOIN courts c ON c.id = b.court_id
     ORDER BY b.created_at DESC
     LIMIT 6'
)->fetchAll();

$hourLabel = static function (int $h): string {
    $suffix = $h < 12 ? 'AM' : 'PM';
    $hour = $h % 12 === 0 ? 12 : $h % 12;
    return $hour . ':00 ' . $suffix;
};
$statusLabel = static function (array $b): array {
    if ($b['status'] === 'paid') { return ['Completed', 'pill completed']; }
    if ($b['booking_date'] > date('Y-m-d')) { return ['Pending', 'pill pending']; }
    return ['Confirmed', 'pill confirmed'];
};
?>
    <section class="hero hero-dash">
        <span class="dash-ball b1" aria-hidden="true"></span>
        <span class="dash-ball b2" aria-hidden="true"></span>
        <span class="dash-ball b3" aria-hidden="true"></span>
        <div class="hero-inner dash-hero-grid">
            <div class="dash-copy">
                <div class="eyebrow">Secure player portal</div>
                <h1>Welcome back, <span><?= e($firstName) ?></span>.</h1>
                <p>Your account is verified and protected by two-step log-in, a server-side lockout,
                    hashed credentials and an append-only activity log.</p>
                <div class="actions">
                    <a class="btn gold btn-glow" href="<?= e(url('bookings.php')) ?>">Book a Court</a>
                    <a class="btn secondary" href="<?= e(url('profile.php')) ?>">My Account</a>
                </div>
            </div>
            <div class="dash-visual">
                <img class="dash-player" src="<?= e(asset('img/player-swing.svg')) ?>" alt="Pickleball player mid-swing with a glowing pickleball" width="380" height="320">
                <p class="dash-script">Let's Play Pickleball!</p>
            </div>
        </div>

        <div class="stat-row dash-stats">
            <div class="stat">
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M7.5 3v4M16.5 3v4M3.5 9.5h17"/></svg>
                </span>
                <div class="stat-num"><span class="value"><?= $totalBookings ?>+</span><span class="trend <?= $growth >= 0 ? 'up' : 'down' ?>"><?= $growth >= 0 ? '&#9650;' : '&#9660;' ?> <?= abs($growth) ?>%</span></div>
                <div class="label">Total Bookings</div>
            </div>
            <div class="stat">
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><path d="M12 4.5v15M3.5 12h17"/></svg>
                </span>
                <div class="stat-num"><span class="value"><?= $courtCount ?></span><span class="trend up">&#9650; live</span></div>
                <div class="label">Available Courts</div>
            </div>
            <div class="stat">
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/></svg>
                </span>
                <div class="stat-num"><span class="value"><?= $pendingCount ?></span><span class="trend up">&#9650; today</span></div>
                <div class="label">Pending Reservations</div>
            </div>
            <div class="stat">
                <span class="stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4h8v4a4 4 0 0 1-8 0V4Z"/><path d="M8 6H5v2a3 3 0 0 0 3 3M16 6h3v2a3 3 0 0 1-3 3M12 12v5M8.5 20h7"/></svg>
                </span>
                <div class="stat-num"><span class="value"><?= $completedCount ?>+</span><span class="trend up">&#9650; played</span></div>
                <div class="label">Completed Games</div>
            </div>
        </div>

        <div class="dash-panels">
            <section class="card dash-panel">
                <h2>Court Availability</h2>
                <div class="court-cards">
                    <?php
                    $courtStmt = db()->query('SELECT id, name FROM courts WHERE active = 1 ORDER BY id');
                    foreach ($courtStmt->fetchAll() as $court):
                        $occupied = !empty($courtsToday[(int) $court['id']]);
                        ?>
                        <div class="court-card <?= $occupied ? 'occupied' : 'available' ?>">
                            <div class="court-visual" aria-hidden="true">
                                <span class="court-net"></span>
                            </div>
                            <h3><?= e($court['name']) ?></h3>
                            <span class="pill <?= $occupied ? 'pill-taken' : 'pill-open' ?>"><?= $occupied ? 'Occupied' : 'Available' ?></span>
                            <a class="btn small btn-glow" href="<?= e(url('bookings.php')) ?>">Book Now</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="card dash-panel">
                <h2>Recent Booking Activity</h2>
                <?php if ($recent): ?>
                    <ul class="activity-list">
                        <?php foreach ($recent as $b): [$statusText, $statusClass] = $statusLabel($b); ?>
                            <li class="activity-row">
                                <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $b['first_name'], 0, 1))) ?></span>
                                <span class="activity-who">
                                    <strong><?= e(trim($b['first_name'] . ' ' . $b['family_name'])) ?></strong>
                                    <small><?= e($b['court_name']) ?> · <?= e($hourLabel((int) $b['start_hour'])) ?> · <?= e(pht_format($b['booking_date'], 'M j')) ?></small>
                                </span>
                                <span class="pill <?= e($statusClass) ?>"><?= e($statusText) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted">No reservations yet — be the first to book a court.</p>
                <?php endif; ?>
            </section>
        </div>
    </section>
<?php else: ?>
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
                <section class="auth-card landing-auth-card" aria-labelledby="home-login-title">
                    <div class="auth-card-head">
                        <img class="auth-logo" src="<?= e(asset('img/ball-logo.svg')) ?>" alt="" width="58" height="44">
                        <p class="auth-brand"><?= e($brandLight) ?><span class="gold"><?= e($brandGold) ?></span></p>
                        <p class="auth-tagline">Sign in to your account</p>
                    </div>
                    <div class="auth-card-body">
                        <h1 id="home-login-title" class="landing-card-title">Welcome back</h1>
                        <p class="landing-card-sub">Password first, then a six-digit code from your inbox.</p>

                        <form method="post" action="<?= e(url('login.php')) ?>" id="landing-login-form">
                            <?= csrf_field() ?>
                            <div class="field">
                                <label for="home_username">Username<span class="req">*</span></label>
                                <input type="text" id="home_username" name="username"
                                       maxlength="<?= (int) seed_params()['username_max'] ?>" placeholder="juandelacruz"
                                       autocomplete="off" spellcheck="false" autocapitalize="off" autocorrect="off" required>
                            </div>
                            <div class="field mt-10">
                                <label for="home_password">Password<span class="req">*</span></label>
                                <div class="password-wrap">
                                    <input type="password" id="home_password" name="password"
                                           maxlength="64" placeholder="At least 8 characters"
                                           autocomplete="new-password" required>
                                    <button type="button" class="show-password" data-toggle-password="home_password" aria-pressed="false">Show</button>
                                </div>
                            </div>
                            <div class="field mt-10">
                                <label for="home_captcha">Security check<span class="req">*</span></label>
                                <div class="captcha-row landing-captcha">
                                    <img id="captcha-image" src="<?= e(url('captcha.php')) ?>" data-src="<?= e(url('captcha.php')) ?>"
                                         alt="CAPTCHA image. Type the characters shown." width="230" height="74">
                                    <button type="button" class="btn secondary small" data-captcha-refresh="captcha-image">New image</button>
                                    <input type="text" id="home_captcha" name="captcha" maxlength="6" autocomplete="off"
                                           placeholder="Type the characters" required>
                                </div>
                            </div>
                            <div class="landing-form-row">
                                <span class="landing-secure-note">Two-step verification</span>
                                <a href="<?= e(url('forgot_password.php')) ?>">Forgot password?</a>
                            </div>
                            <button type="submit" class="btn landing-signin">
                                Sign In
                                <span aria-hidden="true">→</span>
                            </button>
                        </form>

                        <p class="landing-register">Don't have an account?
                            <a href="<?= e(url('register.php')) ?>">Register</a>
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php page_footer(['login-clear.js']); ?>

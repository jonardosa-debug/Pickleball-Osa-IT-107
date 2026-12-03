<?php
declare(strict_types=1);

/**
 * src/layout.php — the header, prospect name, footer and page shell.
 * Every page uses these two functions, so the layout never drifts.
 */

function page_header(string $title, string $active = '', string $bodyClass = ''): void
{
    $app = (string) config('app.name');
    $user = current_user();
    $loggedIn = $user !== null;
    $owner = (string) config('app.owner', '');
    $year = date('Y');

    // Center navigation — minimal, per the system owner.
    $links = [
        ['label' => 'Home', 'href' => url('index.php'), 'key' => 'home'],
    ];
    // Right side of the header: account controls when signed in, auth buttons otherwise.
    $headerActions = $loggedIn
        ? [
            ['label' => 'My Account', 'href' => url('profile.php'), 'class' => 'btn secondary small'],
            ['label' => 'Log Out', 'href' => url('logout.php?csrf_token=' . rawurlencode(csrf_token())), 'class' => 'btn small'],
        ]
        : [
            ['label' => 'Log in', 'href' => url('login.php'), 'class' => 'btn secondary small'],
            ['label' => 'Register', 'href' => url('register.php'), 'class' => 'btn gold small'],
        ];
    // Idle session end: quiet seconds before the warning + the countdown
    // length. Demo override: 10s + 10s countdown — the countdown runs even
    // while the user is touching the dashboard (20s total ends the session).
    // Standard: 10 minutes idle, warned one minute before.
    $warnAfter = 0;
    $warnFor = 0;
    if ($loggedIn) {
        $override = seed_params()['idle_seconds'] ?? null;
        if ($override !== null) {
            $warnAfter = (int) $override;
            $warnFor = (int) $override;
        } else {
            $warnFor = 60;
            $warnAfter = max(10, seed_params()['idle_minutes'] * 60 - $warnFor);
        }
    }
    $idleSeconds = $warnAfter + $warnFor;
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($app) ?> — secure registration, authentication and monitoring.">
    <title><?= e($title) ?> · <?= e($app) ?></title>
    <?php $cssVersion = is_file(PUBLIC_DIR . '/assets/css/styles.css') ? (string) filemtime(PUBLIC_DIR . '/assets/css/styles.css') : ''; ?>
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?><?= $cssVersion !== '' ? '?v=' . e($cssVersion) : '' ?>">
    <?php $glassVersion = is_file(PUBLIC_DIR . '/assets/css/glass.css') ? (string) filemtime(PUBLIC_DIR . '/assets/css/glass.css') : ''; ?>
    <link rel="stylesheet" href="<?= e(asset('css/glass.css')) ?><?= $glassVersion !== '' ? '?v=' . e($glassVersion) : '' ?>">
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>
      data-warn-after="<?= (int) $warnAfter ?>" data-warn-for="<?= (int) $warnFor ?>"
      data-login-url="<?= e(url('login.php?timeout=1')) ?>"
      data-logout-url="<?= e(url('logout.php?csrf_token=' . rawurlencode(csrf_token()) . '&reason=timeout')) ?>"
      data-ping-url="<?= e(url('api/ping.php')) ?>">
<div class="prospect-name"><?= e($app) ?></div>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <img class="brand-mark" src="<?= e(asset('img/ball-logo.svg')) ?>" alt="" width="34" height="26" aria-hidden="true">
            <span><?= e((string) config('app.short_name', 'Pickleball')) ?></span>
        </a>
        <nav class="site-nav" aria-label="Main navigation">
            <?php foreach ($links as $link): ?>
                <a class="<?= $active === $link['key'] ? 'active' : '' ?>"
                   href="<?= e($link['href']) ?>"><?= e($link['label']) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <?php foreach ($headerActions as $action): ?>
                <a class="<?= e($action['class']) ?>" href="<?= e($action['href']) ?>"><?= e($action['label']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</header>
<?php
    $error = flash('error');
    $success = flash('success');
    $info = flash('info');
    if ($error || $success || $info):
        ?>
<div class="container">
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= e($success) ?></div><?php endif; ?>
    <?php if ($info): ?><div class="alert alert-info" role="status"><?= e($info) ?></div><?php endif; ?>
</div>
<?php endif; ?>
<?php
}

function page_footer(array $scripts = []): void
{
    $year = date('Y');
    $owner = (string) config('app.owner', '');
    ?>
<footer class="site-footer">
    <div class="footer-inner">
        <p>© <?= e($year) ?> <?= e($owner) ?>. All rights reserved.</p>
        <p class="footer-links">
            <a href="<?= e(url('privacy.php')) ?>">Privacy Notice</a>
            <span aria-hidden="true">·</span>
            <a href="<?= e(url('index.php')) ?>">Home</a>
        </p>
    </div>
</footer>
<div class="idle-modal" id="idle-modal" hidden>
    <div class="idle-box" role="dialog" aria-modal="true" aria-labelledby="idle-title">
        <h2 id="idle-title">Session ending</h2>
        <p>You will be logged out in <strong id="idle-count">60</strong> seconds because your session is about to end. Log in again to continue.</p>
        <button type="button" class="btn" id="idle-stay">Stay logged in</button>
    </div>
</div>
<?php $mainVersion = is_file(PUBLIC_DIR . '/assets/js/main.js') ? (string) filemtime(PUBLIC_DIR . '/assets/js/main.js') : ''; ?>
<script src="<?= e(asset('js/main.js')) ?><?= $mainVersion !== '' ? '?v=' . e($mainVersion) : '' ?>"></script>
<?php foreach ($scripts as $script): ?>
    <?php $scriptFile = PUBLIC_DIR . '/assets/js/' . $script; ?>
    <?php $scriptVersion = is_file($scriptFile) ? (string) filemtime($scriptFile) : ''; ?>
    <script src="<?= e(asset('js/' . $script)) ?><?= $scriptVersion !== '' ? '?v=' . e($scriptVersion) : '' ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/**
 * Opens the auth card used by log-in, registration, OTP, verification and
 * password-recovery pages: a blurred court background with a centred card
 * that has a dark-green brand head and a curved gold edge.
 *
 * @param string $tagline Short line shown under the brand inside the head.
 * @param bool   $wide    Wider card for the long registration form.
 */
function auth_card_open(string $tagline, bool $wide = false): void
{
    $brand = (string) config('app.short_name', 'Pickleball');
    $split = strripos($brand, 'ball');
    $light = $split !== false && $split > 0 ? substr($brand, 0, $split) : $brand;
    $gold = $split !== false && $split > 0 ? substr($brand, $split) : '';
    ?>
<main class="auth-shell">
    <section class="auth-card<?= $wide ? ' wide' : '' ?>">
        <div class="auth-card-head">
            <img class="auth-logo" src="<?= e(asset('img/ball-logo.svg')) ?>" alt="" width="58" height="44">
            <p class="auth-brand"><?= e($light) ?><span class="gold"><?= e($gold) ?></span></p>
            <p class="auth-tagline"><?= e($tagline) ?></p>
        </div>
        <div class="auth-card-body">
<?php
}

/** Closes the card opened by auth_card_open(). */
function auth_card_close(): void
{
    ?>
        </div>
    </section>
</main>
<?php
}

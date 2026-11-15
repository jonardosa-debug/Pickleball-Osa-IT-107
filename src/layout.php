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

    if ($loggedIn) {
        $links = [
            ['label' => 'Home', 'href' => url('index.php'), 'key' => 'home'],
            ['label' => 'Log-out', 'href' => url('logout.php?csrf_token=' . rawurlencode(csrf_token())), 'key' => 'logout'],
        ];
    } elseif ($active === 'login') {
        $links = [
            ['label' => 'Home', 'href' => url('index.php'), 'key' => 'home'],
            ['label' => 'Register', 'href' => url('register.php'), 'key' => 'register'],
        ];
    } elseif ($active === 'register') {
        $links = [
            ['label' => 'Home', 'href' => url('index.php'), 'key' => 'home'],
            ['label' => 'Log-in', 'href' => url('login.php'), 'key' => 'login'],
        ];
    } else {
        $links = [
            ['label' => 'Home', 'href' => url('index.php'), 'key' => 'home'],
            ['label' => 'Register', 'href' => url('register.php'), 'key' => 'register'],
            ['label' => 'Log-in', 'href' => url('login.php'), 'key' => 'login'],
        ];
    }

    $idleSeconds = $loggedIn ? seed_params()['idle_minutes'] * 60 : 0;
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($app) ?> — secure registration, authentication and monitoring.">
    <title><?= e($title) ?> · <?= e($app) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>
      data-idle-seconds="<?= (int) $idleSeconds ?>" data-idle-warning="60"
      data-login-url="<?= e(url('login.php?timeout=1')) ?>"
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
        <h2 id="idle-title">Still there?</h2>
        <p>You will be logged out in <strong id="idle-count">60</strong> seconds because the page has been idle.</p>
        <button type="button" class="btn" id="idle-stay">Stay logged in</button>
    </div>
</div>
<script src="<?= e(asset('js/main.js')) ?>"></script>
<?php foreach ($scripts as $script): ?>
    <script src="<?= e(asset('js/' . $script)) ?>"></script>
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

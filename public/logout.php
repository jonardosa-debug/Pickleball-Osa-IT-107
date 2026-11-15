<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

if (!is_logged_in()) {
    redirect('index.php');
}

verify_csrf();
log_activity('LOGOUT', (string) (current_user()['username'] ?? ''), 'User logged out.');
session_logout_user();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$_SESSION['flash']['success'] = 'You have been logged out.';
redirect('index.php');

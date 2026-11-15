<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';

$username = trim((string) ($_GET['username'] ?? ''));

// Simple per-session rate limit so the endpoint cannot be used as a free oracle.
$now = time();
$checks = array_values(array_filter(
    (array) ($_SESSION['username_checks'] ?? []),
    static fn ($t) => is_int($t) && $now - $t < 600
));
if (count($checks) >= (int) config('security.max_username_checks', 30)) {
    json_response(['available' => false, 'message' => 'Too many checks. Wait a few minutes.'], 429);
}
$checks[] = $now;
$_SESSION['username_checks'] = $checks;

$error = validate_username($username, false);
if ($error !== '') {
    json_response(['available' => false, 'message' => $error]);
}

if (username_taken($username)) {
    json_response(['available' => false, 'message' => 'This username is already taken.']);
}

json_response(['available' => true, 'message' => 'Username is available.']);

<?php
/**
 * Router for the PHP built-in server:
 *   php -S 127.0.0.1:8080 router.php
 *
 * Only public/ is reachable. Anything else returns a generic 404, so
 * config.php, src/, scripts/ and the database schema cannot be read.
 */
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = urldecode($path);
$path = str_replace("\0", '', $path);

if ($path === '/' || $path === '') {
    require __DIR__ . '/public/index.php';
    return true;
}

$candidate = __DIR__ . '/public' . $path;
$realPublic = realpath(__DIR__ . '/public');
$realCandidate = realpath($candidate);

if ($realCandidate !== false && $realPublic !== false && str_starts_with($realCandidate, $realPublic) && is_file($realCandidate)) {
    return false; // let the built-in server serve the static file or execute the PHP page
}

http_response_code(404);
header('Content-Type: text/html; charset=UTF-8');
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Page Not Found</title>'
    . '<link rel="stylesheet" href="/assets/css/styles.css"></head><body>'
    . '<main class="container narrow"><div class="card"><h1>Page Not Found</h1>'
    . '<p>The page you requested does not exist.</p>'
    . '<p><a class="btn" href="/">Back to Home</a></p></div></main></body></html>';
return true;

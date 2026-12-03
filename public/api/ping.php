<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';

if (!is_logged_in()) {
    json_response(['error' => 'Not logged in'], 401);
}

/* "Stay logged in" explicitly renews the session. */
$_SESSION['last_activity'] = time();

json_response([
    'ok'           => true,
    'idle_minutes' => seed_params()['idle_minutes'],
    'server_time'  => pht_format(db_now(), 'M j, Y g:i:s A'),
]);

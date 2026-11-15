<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/dashboard_data.php';

$user = current_user();
if (!$user) {
    json_response(['error' => 'Not logged in'], 401);
}
if ($user['role'] !== 'admin') {
    log_activity('ADMIN_ACCESS_DENIED', (string) $user['username'], 'Non-admin tried to open the dashboard JSON endpoint.');
    json_response(['error' => 'Access denied'], 403);
}

$filters = [
    'date_from'  => trim((string) ($_GET['date_from'] ?? '')),
    'date_to'    => trim((string) ($_GET['date_to'] ?? '')),
    'event_type' => trim((string) ($_GET['event_type'] ?? '')),
    'username'   => trim((string) ($_GET['username'] ?? '')),
    'ip'         => trim((string) ($_GET['ip'] ?? '')),
];
if ($filters['date_from'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
    $filters['date_from'] = '';
}
if ($filters['date_to'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
    $filters['date_to'] = '';
}
if ($filters['event_type'] !== '' && !in_array($filters['event_type'], activity_event_types(), true)) {
    $filters['event_type'] = '';
}
$filters['username'] = substr($filters['username'], 0, 100);
$filters['ip'] = substr($filters['ip'], 0, 45);

json_response(dashboard_payload($filters));

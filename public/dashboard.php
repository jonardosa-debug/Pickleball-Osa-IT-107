<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/dashboard_data.php';

require_admin();
log_activity('ADMIN_VIEWED_DASHBOARD', (string) (current_user()['username'] ?? ''), 'Admin opened the monitoring dashboard.');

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

$data = dashboard_payload($filters);
$query = http_build_query(array_filter($filters, static fn ($v) => $v !== ''));
$endpoint = url('api/dashboard_data.php' . ($query !== '' ? '?' . $query : ''));

page_header('Monitoring Dashboard', 'dashboard');
?>
<main class="container">
    <div class="dashboard-head">
        <div>
            <div class="eyebrow">Admin only · Read-only</div>
            <h1>Security Monitoring Dashboard</h1>
            <p class="muted">Live view of the append-only activity log. Auto-refreshes every 60 seconds.
                <span class="live-dot" aria-hidden="true"></span>Last updated:
                <span id="last-updated"><?= e($data['generated_at']) ?></span></p>
        </div>
        <div class="read-only-note">No edit, delete or clear-log controls exist on this page.</div>
    </div>

    <section aria-labelledby="summary-title">
        <h2 id="summary-title">Today's summary</h2>
        <div class="stat-grid">
            <div class="stat"><div class="value" id="sum-logins-ok"><?= (int) $data['summary']['logins_ok'] ?></div><div class="label">Successful log-ins</div></div>
            <div class="stat"><div class="value" id="sum-logins-failed"><?= (int) $data['summary']['logins_failed'] ?></div><div class="label">Failed log-ins</div></div>
            <div class="stat"><div class="value" id="sum-accounts-locked"><?= (int) $data['summary']['accounts_locked'] ?></div><div class="label">Accounts locked now</div></div>
            <div class="stat"><div class="value" id="sum-ips-blocked"><?= (int) $data['summary']['ips_blocked'] ?></div><div class="label">IPs blocked now</div></div>
            <div class="stat"><div class="value" id="sum-otp-sent"><?= (int) $data['summary']['otp_sent'] ?></div><div class="label">OTPs sent</div></div>
            <div class="stat"><div class="value" id="sum-otp-failed"><?= (int) $data['summary']['otp_failed'] ?></div><div class="label">OTP failures</div></div>
            <div class="stat"><div class="value" id="sum-alerts"><?= (int) $data['summary']['alerts'] ?></div><div class="label">Alert emails sent</div></div>
        </div>
    </section>

    <div class="dashboard-grid wide mt-20">
        <section class="card" aria-labelledby="chart-title">
            <h2 id="chart-title">Failed log-ins per hour</h2>
            <p class="field-hint">Last 24 hours, Philippine time.</p>
            <div class="chart-box">
                <canvas id="failed-chart" width="720" height="240"
                        data-chart="<?= e(json_encode($data['hourly'], JSON_UNESCAPED_UNICODE)) ?>"
                        data-endpoint="<?= e($endpoint) ?>"
                        aria-label="Bar chart of failed log-ins per hour for the last 24 hours"></canvas>
            </div>
        </section>

        <section class="card" aria-labelledby="top-ip-title">
            <h2 id="top-ip-title">Top IP addresses</h2>
            <p class="field-hint">Five IPs with the most failures in 24 hours.</p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>IP address</th><th>Failures</th><th>Status</th></tr></thead>
                    <tbody id="top-ips-body">
                    <?php if (!$data['top_ips']): ?>
                        <tr><td colspan="3" class="muted">No failures in the last 24 hours.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data['top_ips'] as $row): ?>
                            <tr>
                                <td class="wrap"><?= e($row['ip_address']) ?></td>
                                <td><?= (int) $row['failures'] ?></td>
                                <td>
                                    <?php if (!empty($row['blocked'])): ?>
                                        <span class="badge high">Blocked</span>
                                    <?php else: ?>
                                        <span class="badge neutral">Not blocked</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="card mt-20" aria-labelledby="flags-title">
        <h2 id="flags-title">Flags from the monitoring script</h2>
        <p class="field-hint">Findings written by <code>php scripts/monitor.php</code>.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Severity</th><th>Pattern</th><th>Target</th><th>Details</th><th>Date</th></tr></thead>
                <tbody id="flags-body">
                <?php if (!$data['flags']): ?>
                    <tr><td colspan="5" class="muted">No flags yet. Run the monitoring script.</td></tr>
                <?php else: ?>
                    <?php foreach ($data['flags'] as $flag): ?>
                        <tr>
                            <td><span class="badge <?= e(strtolower($flag['severity'])) ?>"><?= e($flag['severity']) ?></span></td>
                            <td><?= e($flag['pattern']) ?></td>
                            <td class="wrap"><?= e($flag['target']) ?></td>
                            <td class="wrap"><?= e($flag['details']) ?></td>
                            <td><?= e(pht_format($flag['flag_date'], 'M j, Y')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card mt-20" aria-labelledby="events-title">
        <h2 id="events-title">Recent events</h2>
        <form method="get" action="<?= e(url('dashboard.php')) ?>" class="filters">
            <div class="field">
                <label for="date_from">From date</label>
                <input type="date" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="field">
                <label for="date_to">To date</label>
                <input type="date" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="field">
                <label for="event_type">Event type</label>
                <select id="event_type" name="event_type">
                    <option value="">All events</option>
                    <?php foreach (activity_event_types() as $type): ?>
                        <option value="<?= e($type) ?>" <?= $filters['event_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($filters['username']) ?>" maxlength="100">
            </div>
            <div class="field">
                <label for="ip">IP address</label>
                <input type="text" id="ip" name="ip" value="<?= e($filters['ip']) ?>" maxlength="45">
            </div>
            <div class="field">
                <button type="submit" class="btn">Filter</button>
            </div>
        </form>

        <div class="table-wrap mt-10">
            <table>
                <thead>
                    <tr><th>Time (PHT)</th><th>Event</th><th>Username typed</th><th>User ID</th><th>IP</th><th>Details</th></tr>
                </thead>
                <tbody id="events-body">
                <?php if (!$data['events']): ?>
                    <tr><td colspan="6" class="muted">No events match the filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($data['events'] as $event): ?>
                        <tr>
                            <td><?= e(pht_format($event['created_at'], 'M j, g:i:s A')) ?></td>
                            <td><span class="badge neutral"><?= e($event['event_type']) ?></span></td>
                            <td class="wrap"><?= e($event['username_typed'] ?? '—') ?></td>
                            <td class="wrap"><?= e($event['user_id'] ?? '—') ?></td>
                            <td class="wrap"><?= e($event['ip_address']) ?></td>
                            <td class="wrap"><?= e($event['details'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="field-hint mt-10">Latest 50 events. Usernames and details come from attackers, so every value is escaped.</p>
    </section>
</main>
<?php page_footer(['dashboard.js']); ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';

require_login();
$user = current_user();
$s = seed_params();

if (is_post()) {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'book') {
        $result = booking_create(
            (string) $user['id_number'],
            (int) ($_POST['court_id'] ?? 0),
            (string) ($_POST['booking_date'] ?? ''),
            (int) ($_POST['start_hour'] ?? 0),
            (int) ($_POST['hours'] ?? 0),
            (int) ($_POST['players'] ?? 0)
        );
        if ($result['ok']) {
            flash('success', 'Booking confirmed. Reference: ' . $result['ref']);
        } else {
            flash('error', $result['error']);
        }
    } elseif ($action === 'cancel') {
        $result = booking_cancel((int) ($_POST['booking_id'] ?? 0), (string) $user['id_number']);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Booking cancelled.' : $result['error']);
    }
    redirect('bookings.php');
}

$today = date('Y-m-d');
$maxDate = date('Y-m-d', strtotime('+' . booking_window_days() . ' days'));
$selectedDate = (string) ($_GET['date'] ?? $today);
if (!valid_booking_date($selectedDate)) {
    $selectedDate = $today;
}

$courts = court_list();
$availability = booking_availability($selectedDate);
$bookings = booking_list_for((string) $user['id_number']);
$open = (int) config('booking.open_hour', 6);
$close = (int) config('booking.close_hour', 22);
$maxHours = (int) config('booking.max_hours', 3);

$hourLabel = static function (int $h): string {
    $suffix = $h >= 12 ? 'PM' : 'AM';
    $display = $h % 12;
    if ($display === 0) {
        $display = 12;
    }
    return $display . ':00 ' . $suffix;
};

page_header('Book a Court', 'bookings');
?>
<main class="container">
    <div class="dashboard-head">
        <div>
            <div class="eyebrow">Player area</div>
            <h1>Book a Court</h1>
            <p class="muted">Prices are calculated on the server. A database primary key makes double booking
                impossible even if two people submit at the same time.</p>
        </div>
        <div class="actions">
            <a class="btn secondary" href="<?= e(url('profile.php')) ?>">My Account</a>
            <?php if (is_admin()): ?>
                <a class="btn secondary" href="<?= e(url('dashboard.php')) ?>">Monitoring Dashboard</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="two-col">
        <section class="card">
            <h2>New booking</h2>
            <form method="post" action="<?= e(url('bookings.php')) ?>" id="booking-form"
                  data-peak-from="<?= (int) config('booking.peak_from_hour', 17) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="book">

                <div class="field">
                    <label for="court_id">Court<span class="req">*</span></label>
                    <select id="court_id" name="court_id" required>
                        <option value="">Select a court</option>
                        <?php foreach ($courts as $court): ?>
                            <option value="<?= (int) $court['id'] ?>"
                                    data-hourly="<?= (int) $court['hourly_rate'] ?>"
                                    data-peak="<?= (int) $court['peak_rate'] ?>">
                                <?= e($court['name']) ?> — ₱<?= (int) $court['hourly_rate'] ?>/hour
                                (peak ₱<?= (int) $court['peak_rate'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field mt-10">
                    <label for="booking_date">Date<span class="req">*</span></label>
                    <input type="date" id="booking_date" name="booking_date" min="<?= e($today) ?>"
                           max="<?= e($maxDate) ?>" value="<?= e($selectedDate) ?>" required>
                </div>

                <div class="field mt-10">
                    <label for="start_hour">Start time<span class="req">*</span></label>
                    <select id="start_hour" name="start_hour" required>
                        <?php for ($h = $open; $h < $close; $h++): ?>
                            <option value="<?= $h ?>"><?= e($hourLabel($h)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="field mt-10">
                    <label for="hours">Hours<span class="req">*</span></label>
                    <select id="hours" name="hours" required>
                        <?php for ($h = 1; $h <= $maxHours; $h++): ?>
                            <option value="<?= $h ?>"><?= $h ?> hour<?= $h === 1 ? '' : 's' ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="field mt-10">
                    <label for="players">Players<span class="req">*</span></label>
                    <select id="players" name="players" required>
                        <?php for ($p = 2; $p <= 4; $p++): ?>
                            <option value="<?= $p ?>"><?= $p ?> players</option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="notice mt-10">
                    Estimated total: <strong id="quote">Select a court and time</strong>.
                    The server recalculates the final amount before saving.
                </div>

                <div class="actions">
                    <button type="submit" class="btn">Book this slot</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Availability on <?= e(pht_format($selectedDate, 'F j, Y')) ?></h2>
            <form method="get" action="<?= e(url('bookings.php')) ?>" class="filters">
                <div class="field">
                    <label for="date">Choose a date</label>
                    <input type="date" id="date" name="date" min="<?= e($today) ?>" max="<?= e($maxDate) ?>"
                           value="<?= e($selectedDate) ?>">
                </div>
                <div class="field"><button type="submit" class="btn small">Show</button></div>
            </form>

            <div class="table-wrap mt-10">
                <table>
                    <thead>
                        <tr>
                            <th>Court</th>
                            <?php for ($h = $open; $h < $close; $h++): ?>
                                <th><?= e($hourLabel($h)) ?></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($courts as $court): ?>
                        <tr>
                            <td><strong><?= e($court['name']) ?></strong></td>
                            <?php for ($h = $open; $h < $close; $h++):
                                $slot = $availability[$court['id'] . '-' . $h] ?? null;
                                $class = '';
                                $text = 'Open';
                                if ($slot) {
                                    if ((string) $slot['id_number'] === (string) $user['id_number']) {
                                        $class = 'mine';
                                        $text = 'Mine';
                                    } else {
                                        $class = 'taken';
                                        $text = 'Taken';
                                    }
                                }
                                ?>
                                <td><span class="slot <?= e($class) ?>"><?= e($text) ?></span></td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="field-hint mt-10">Green “Mine” slots belong to your account. Grey “Taken” slots are
                already booked or unavailable.</p>
        </section>
    </div>

    <section class="card mt-20">
        <h2>My bookings</h2>
        <?php if (!$bookings): ?>
            <p class="muted">You have no bookings yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Reference</th><th>Court</th><th>Date</th><th>Time</th><th>Hours</th><th>Players</th><th>Total</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?= e($booking['ref']) ?></td>
                            <td><?= e($booking['court_name']) ?></td>
                            <td><?= e(pht_format($booking['booking_date'], 'M j, Y')) ?></td>
                            <td><?= e($hourLabel((int) $booking['start_hour'])) ?></td>
                            <td><?= (int) $booking['hours'] ?></td>
                            <td><?= (int) $booking['players'] ?></td>
                            <td>₱<?= number_format((float) $booking['total'], 2) ?></td>
                            <td><span class="badge <?= $booking['status'] === 'confirmed' ? 'ok' : 'neutral' ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
                            <td>
                                <?php if ($booking['status'] === 'confirmed'): ?>
                                    <form method="post" action="<?= e(url('bookings.php')) ?>"
                                          data-confirm="Cancel this booking?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                        <button type="submit" class="btn danger small">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php page_footer(['bookings.js']); ?>

<?php
declare(strict_types=1);

/**
 * src/bookings.php — small court-booking module for the protected user area.
 * The security project is the focus; this keeps the system real and usable.
 */

function court_list(): array
{
    return db()->query('SELECT * FROM courts ORDER BY id')->fetchAll();
}

function booking_window_days(): int
{
    return (int) config('booking.days_ahead', 7);
}

function valid_booking_date(string $date): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$d) {
        return false;
    }
    $today = new DateTimeImmutable('today');
    $last = $today->modify('+' . booking_window_days() . ' days');
    return $d >= $today && $d <= $last;
}

function booking_hour_price(array $court, int $hour): int
{
    $peakFrom = (int) config('booking.peak_from_hour', 17);
    return $hour >= $peakFrom ? (int) $court['peak_rate'] : (int) $court['hourly_rate'];
}

function booking_quote(int $courtId, int $startHour, int $hours): int
{
    $stmt = db()->prepare('SELECT * FROM courts WHERE id = ?');
    $stmt->execute([$courtId]);
    $court = $stmt->fetch();
    if (!$court) {
        return 0;
    }
    $total = 0;
    for ($h = $startHour; $h < $startHour + $hours; $h++) {
        $total += booking_hour_price($court, $h);
    }
    return $total;
}

function booking_new_ref(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < 6; $i++) {
        $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return 'PB-' . $s;
}

/**
 * @return array{ok:bool,error:string,id:int,ref:string}
 */
function booking_create(string $idNumber, int $courtId, string $date, int $startHour, int $hours, int $players): array
{
    $open = (int) config('booking.open_hour', 6);
    $close = (int) config('booking.close_hour', 22);
    $maxHours = (int) config('booking.max_hours', 3);

    if ($courtId <= 0) {
        return ['ok' => false, 'error' => 'Please select a valid court.', 'id' => 0, 'ref' => ''];
    }
    if (!valid_booking_date($date)) {
        return ['ok' => false, 'error' => 'Choose a date within the next ' . booking_window_days() . ' days.', 'id' => 0, 'ref' => ''];
    }
    if ($startHour < $open || $startHour >= $close) {
        return ['ok' => false, 'error' => 'Choose a start time between ' . $open . ':00 and ' . ($close - 1) . ':00.', 'id' => 0, 'ref' => ''];
    }
    if ($hours < 1 || $hours > $maxHours) {
        return ['ok' => false, 'error' => 'Book between 1 and ' . $maxHours . ' hours.', 'id' => 0, 'ref' => ''];
    }
    if ($startHour + $hours > $close) {
        return ['ok' => false, 'error' => 'The booking ends after closing time.', 'id' => 0, 'ref' => ''];
    }
    if ($players < 2 || $players > 4) {
        return ['ok' => false, 'error' => 'Players must be between 2 and 4.', 'id' => 0, 'ref' => ''];
    }

    $stmt = db()->prepare('SELECT * FROM courts WHERE id = ?');
    $stmt->execute([$courtId]);
    $court = $stmt->fetch();
    if (!$court) {
        return ['ok' => false, 'error' => 'Please select a valid court.', 'id' => 0, 'ref' => ''];
    }

    $total = booking_quote($courtId, $startHour, $hours);
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO bookings (ref, id_number, court_id, booking_date, start_hour, hours, players, total, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ref = booking_new_ref();
        $stmt->execute([
            $ref, $idNumber, $courtId, $date, $startHour, $hours, $players, $total, 'confirmed', db_now(),
        ]);
        $bookingId = (int) $pdo->lastInsertId();
        $slot = $pdo->prepare('INSERT INTO booking_slots (court_id, booking_date, hour, booking_id) VALUES (?, ?, ?, ?)');
        for ($h = $startHour; $h < $startHour + $hours; $h++) {
            $slot->execute([$courtId, $date, $h, $bookingId]);
        }
        $pdo->commit();
        return ['ok' => true, 'error' => '', 'id' => $bookingId, 'ref' => $ref];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'Someone just booked that time. Choose another slot.', 'id' => 0, 'ref' => ''];
        }
        throw $e;
    }
}

function booking_list_for(string $idNumber): array
{
    $stmt = db()->prepare(
        'SELECT b.*, c.name AS court_name FROM bookings b
         JOIN courts c ON c.id = b.court_id
         WHERE b.id_number = ? ORDER BY b.booking_date DESC, b.start_hour DESC'
    );
    $stmt->execute([$idNumber]);
    return $stmt->fetchAll();
}

function booking_cancel(int $bookingId, string $idNumber): array
{
    $stmt = db()->prepare('SELECT * FROM bookings WHERE id = ? AND id_number = ? LIMIT 1');
    $stmt->execute([$bookingId, $idNumber]);
    $booking = $stmt->fetch();
    if (!$booking) {
        return ['ok' => false, 'error' => 'Booking not found.'];
    }
    if ($booking['status'] !== 'confirmed') {
        return ['ok' => false, 'error' => 'Only confirmed bookings can be cancelled.'];
    }
    $start = new DateTimeImmutable($booking['booking_date'] . ' ' . str_pad((string) $booking['start_hour'], 2, '0', STR_PAD_LEFT) . ':00:00');
    $cutoff = (int) config('booking.cancel_before_hours', 2);
    if ($start->getTimestamp() - time() < $cutoff * 3600) {
        return ['ok' => false, 'error' => 'Bookings can only be cancelled at least ' . $cutoff . ' hours before the start.'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bookingId]);
        $pdo->prepare('DELETE FROM booking_slots WHERE booking_id = ?')->execute([$bookingId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return ['ok' => true, 'error' => ''];
}

function booking_availability(string $date): array
{
    $stmt = db()->prepare(
        'SELECT s.court_id, s.hour, b.id_number FROM booking_slots s
         LEFT JOIN bookings b ON b.id = s.booking_id
         WHERE s.booking_date = ?'
    );
    $stmt->execute([$date]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['court_id'] . '-' . $row['hour']] = $row;
    }
    return $out;
}

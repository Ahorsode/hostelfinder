<?php
// Feature 12: owner sees all bookings and confirms or cancels them
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$uid = (int) $me['id'];

if (is_post()) {
    csrf_check();
    $b = row('SELECT b.*, h.name AS hostel_name, r.name AS room_name, r.available_beds
        FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN room_types r ON r.id = b.room_type_id
        WHERE b.id = ? AND h.owner_id = ?', [(int) input('booking_id'), $uid]);
    $action = input('action');

    if (!$b) {
        flash('error', 'Booking not found.');
    } elseif ($action === 'confirm' && $b['status'] === 'pending') {
        if ((int) $b['available_beds'] <= 0) {
            flash('error', 'No free beds left in "' . $b['room_name'] . '". Add beds on the Rooms page or cancel the booking.');
        } else {
            db()->beginTransaction();
            q("UPDATE bookings SET status = 'confirmed' WHERE id = ?", [$b['id']]);
            q('UPDATE room_types SET available_beds = available_beds - 1 WHERE id = ? AND available_beds > 0', [$b['room_type_id']]);
            db()->commit();
            notify((int) $b['student_id'],
                "Your booking {$b['reference']} at {$b['hostel_name']} ({$b['room_name']}) is confirmed. Move-in: " . fmt_date($b['move_in_date']) . '.',
                'bookings.php', ['app', 'sms', 'email'], 'booking_status', (int) $b['id'],
                'booking-status:' . $b['id'] . ':confirmed');
            flash('success', 'Booking ' . $b['reference'] . ' confirmed. The student has been notified by SMS and e-mail.');
        }
    } elseif ($action === 'cancel' && ($b['status'] === 'pending' || ($b['status'] === 'confirmed' && $b['move_in_date'] >= date('Y-m-d')))) {
        db()->beginTransaction();
        q("UPDATE bookings SET status = 'cancelled', cancelled_by = 'owner' WHERE id = ?", [$b['id']]);
        if ($b['status'] === 'confirmed') {
            q('UPDATE room_types SET available_beds = available_beds + 1 WHERE id = ?', [$b['room_type_id']]);
        }
        db()->commit();
        notify((int) $b['student_id'],
            "Booking {$b['reference']} at {$b['hostel_name']} was declined by the owner. Your commitment fee of " . money($b['commitment_fee']) . ' will be refunded.',
            'bookings.php', ['app', 'sms', 'email'], 'booking_status', (int) $b['id'],
            'booking-status:' . $b['id'] . ':cancelled');
        flash('info', 'Booking ' . $b['reference'] . ' cancelled. Remember to refund the commitment fee.');
    }
    redirect('owner/bookings.php' . (input('status') !== '' ? '?status=' . urlencode(input('status')) : ''));
}

$statuses = ['' => 'All', 'pending' => 'To confirm', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'awaiting_payment' => 'Not paid yet'];
$status = input('status');
if (!isset($statuses[$status])) $status = '';
$hostelFilter = (int) input('hostel');

$where = 'h.owner_id = ?';
$params = [$uid];
if ($status !== '') { $where .= ' AND b.status = ?'; $params[] = $status; }
if ($hostelFilter)  { $where .= ' AND h.id = ?';     $params[] = $hostelFilter; }

$bookings = rows("SELECT b.*, h.name AS hostel_name, r.name AS room_name, u.full_name AS student_name, u.phone AS student_phone, u.email AS student_email,
        (SELECT CONCAT(p.method, '|', p.reference) FROM payments p WHERE p.booking_id = b.id AND p.status = 'successful' ORDER BY p.id DESC LIMIT 1) AS payment
    FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN room_types r ON r.id = b.room_type_id JOIN users u ON u.id = b.student_id
    WHERE $where ORDER BY FIELD(b.status, 'pending', 'confirmed', 'awaiting_payment', 'cancelled'), b.created_at DESC", $params);

$counts = [];
foreach (rows('SELECT b.status, COUNT(*) n FROM bookings b JOIN hostels h ON h.id = b.hostel_id WHERE h.owner_id = ? GROUP BY b.status', [$uid]) as $c) {
    $counts[$c['status']] = (int) $c['n'];
}
$my_hostels = rows('SELECT id, name FROM hostels WHERE owner_id = ? ORDER BY name', [$uid]);

$page_title = 'Bookings';
$nav = 'owner-bookings';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head">
    <h1>Bookings</h1>
    <p class="muted">Confirm a booking once you have a bed ready. Confirming takes one bed out of availability automatically.</p>
</section>

<section class="container">
    <div class="toolbar">
        <nav class="tabs" aria-label="Filter by status">
            <?php foreach ($statuses as $key => $label): $n = $key === '' ? array_sum($counts) : ($counts[$key] ?? 0); ?>
                <a href="<?= e(url('owner/bookings.php?' . http_build_query(array_filter(['status' => $key, 'hostel' => $hostelFilter ?: null])))) ?>"<?= $status === $key ? ' class="is-active"' : '' ?>><?= e($label) ?> <span class="count count--soft"><?= $n ?></span></a>
            <?php endforeach; ?>
        </nav>
        <?php if (count($my_hostels) > 1): ?>
            <form method="get" class="inline-form">
                <input type="hidden" name="status" value="<?= e($status) ?>">
                <label class="sr-only" for="hostel">Hostel</label>
                <select id="hostel" name="hostel">
                    <option value="">All hostels</option>
                    <?php foreach ($my_hostels as $mh): ?><option value="<?= $mh['id'] ?>"<?= selected($hostelFilter, $mh['id']) ?>><?= e($mh['name']) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn--sm" type="submit">Show</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$bookings): ?>
        <div class="empty-state card"><p>No bookings here yet.</p></div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table bookings-table">
                <thead><tr><th>Booking</th><th>Student</th><th>Room</th><th>Move-in</th><th>Fee paid</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $b): [$pm, $pref] = $b['payment'] ? explode('|', $b['payment']) : [null, null]; ?>
                    <tr>
                        <td data-label="Booking"><div><b><?= e($b['reference']) ?></b><br><span class="muted small"><?= e(time_ago($b['created_at'])) ?></span></div></td>
                        <td data-label="Student"><div><?= e($b['student_name']) ?><br><a class="small" href="tel:<?= e($b['student_phone']) ?>"><?= e($b['student_phone']) ?></a>
                            <?php if ($b['note']): ?><p class="note small">“<?= e($b['note']) ?>”</p><?php endif; ?></div></td>
                        <td data-label="Room"><div><?= e($b['hostel_name']) ?><br><span class="muted small"><?= e($b['room_name']) ?></span></div></td>
                        <td data-label="Move-in"><div><?= e(fmt_date($b['move_in_date'])) ?></div></td>
                        <td data-label="Fee"><div><?= $pm ? '<span class="nowrap">' . money($b['commitment_fee']) . '</span><br><span class="muted small">' . e(PAYMENT_METHODS[$pm] ?? $pm) . ' · ' . e($pref) . '</span>' : '<span class="muted">-</span>' ?></div></td>
                        <td data-label="Status"><div><?= status_badge($b['status']) ?><?= $b['status'] === 'cancelled' ? '<br><span class="muted small">by ' . e($b['cancelled_by']) . '</span>' : '' ?></div></td>
                        <td class="t-right nowrap">
                            <?php if ($b['status'] === 'pending'): ?>
                                <form method="post" class="inline">
                                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="status" value="<?= e($status) ?>">
                                    <button class="btn btn--sm" name="action" value="confirm" type="submit"><?= icon('check') ?>Confirm</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($b['status'] === 'pending' || ($b['status'] === 'confirmed' && $b['move_in_date'] >= date('Y-m-d'))): ?>
                                <form method="post" class="inline"><input type="hidden" name="confirm_question" value="Cancel booking <?= e($b['reference']) ?>? The student will be told the fee is refunded.">
                                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="status" value="<?= e($status) ?>">
                                    <button class="btn btn--danger-ghost btn--sm" name="action" value="cancel" type="submit"><?= $b['status'] === 'pending' ? 'Decline' : 'Cancel' ?></button>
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
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
// Feature 5: the student's bookings (pay, cancel, review)
require __DIR__ . '/includes/functions.php';

$me = require_login('student');

if (is_post()) {
    csrf_check();
    $b = row("SELECT b.*, h.owner_id, h.name AS hostel_name FROM bookings b JOIN hostels h ON h.id = b.hostel_id
        WHERE b.id = ? AND b.student_id = ?", [(int) input('booking_id'), $me['id']]);
    $cancellable = $b && (in_array($b['status'], ['awaiting_payment', 'pending'], true)
        || ($b['status'] === 'confirmed' && $b['move_in_date'] > date('Y-m-d')));
    if ($cancellable && input('action') === 'cancel') {
        db()->beginTransaction();
        q("UPDATE bookings SET status = 'cancelled', cancelled_by = 'student' WHERE id = ?", [$b['id']]);
        if ($b['status'] === 'confirmed') {
            q('UPDATE room_types SET available_beds = available_beds + 1 WHERE id = ?', [$b['room_type_id']]);
        }
        db()->commit();
        if ($b['status'] !== 'awaiting_payment') {
            notify((int) $b['owner_id'], "{$me['full_name']} cancelled booking {$b['reference']} at {$b['hostel_name']}.", 'owner/bookings.php', ['app', 'sms']);
        }
        flash('info', 'Booking ' . $b['reference'] . ' was cancelled.');
    }
    redirect('bookings.php');
}

$bookings = rows("SELECT b.*, h.name AS hostel_name, h.area, h.contact_phone, r.name AS room_name,
        (SELECT p.reference FROM payments p WHERE p.booking_id = b.id AND p.status = 'successful' ORDER BY p.id DESC LIMIT 1) AS pay_ref,
        (SELECT i.file_path FROM hostel_images i WHERE i.hostel_id = h.id AND i.kind = 'photo' ORDER BY i.id LIMIT 1) AS cover,
        (SELECT COUNT(*) FROM reviews v WHERE v.hostel_id = b.hostel_id AND v.student_id = b.student_id) AS reviewed
    FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN room_types r ON r.id = b.room_type_id
    WHERE b.student_id = ? ORDER BY b.created_at DESC", [$me['id']]);

$page_title = 'My bookings';
$nav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head">
    <h1>My bookings</h1>
    <p class="muted">Track your reservations and payments.</p>
</section>

<section class="container">
<?php if (!$bookings): ?>
    <div class="empty-state card">
        <h2>No bookings yet</h2>
        <p>Find a hostel you like and press <b>Reserve</b>.</p>
        <a class="btn" href="<?= e(url('hostels.php')) ?>">Find a hostel</a>
    </div>
<?php else: ?>
    <div class="booking-list">
        <?php foreach ($bookings as $b): ?>
            <article class="booking card">
                <img src="<?= e(img_url($b['cover'])) ?>" alt="" class="booking__img">
                <div class="booking__body">
                    <div class="booking__top">
                        <h2><a href="<?= e(url('hostel.php?id=' . $b['hostel_id'])) ?>"><?= e($b['hostel_name']) ?></a></h2>
                        <?= status_badge($b['status']) ?>
                    </div>
                    <p class="muted small"><?= e($b['reference']) ?> · <?= e($b['room_name']) ?> · <?= e($b['area']) ?></p>
                    <dl class="booking__facts">
                        <div><dt>Move-in</dt><dd><?= e(fmt_date($b['move_in_date'])) ?></dd></div>
                        <div><dt>Commitment fee</dt><dd><?= money($b['commitment_fee']) ?></dd></div>
                        <div><dt>Balance at move-in</dt><dd><?= money($b['room_price'] - $b['commitment_fee']) ?></dd></div>
                        <?php if ($b['pay_ref']): ?><div><dt>Payment ref</dt><dd><?= e($b['pay_ref']) ?></dd></div><?php endif; ?>
                    </dl>
                    <?php if ($b['status'] === 'cancelled'): ?>
                        <p class="muted small">Cancelled by <?= e($b['cancelled_by'] === 'owner' ? 'the owner' : 'you') ?>.<?= $b['pay_ref'] ? ' Contact the owner about refunding the commitment fee.' : '' ?></p>
                    <?php endif; ?>
                    <div class="booking__actions">
                        <?php if ($b['status'] === 'awaiting_payment'): ?>
                            <a class="btn btn--sm btn--gold" href="<?= e(url('pay.php?ref=' . urlencode($b['reference']))) ?>"><?= icon('wallet') ?>Pay <?= money($b['commitment_fee']) ?></a>
                        <?php endif; ?>
                        <?php if ($b['status'] === 'confirmed' && $b['move_in_date'] <= date('Y-m-d')): ?>
                            <a class="btn btn--sm" href="<?= e(url('hostel.php?id=' . $b['hostel_id'] . '#reviews')) ?>"><?= icon('star') ?><?= $b['reviewed'] ? 'Edit review' : 'Write a review' ?></a>
                        <?php endif; ?>
                        <?php if ($b['status'] !== 'cancelled'): ?>
                            <form method="post" action="<?= e(url('messages.php')) ?>" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="start_hostel" value="<?= (int) $b['hostel_id'] ?>">
                                <button class="btn btn--ghost btn--sm" type="submit"><?= icon('chat') ?>Message owner</button>
                            </form>
                        <?php endif; ?>
                        <?php if (in_array($b['status'], ['awaiting_payment', 'pending'], true) || ($b['status'] === 'confirmed' && $b['move_in_date'] > date('Y-m-d'))): ?>
                            <form method="post" class="inline"><input type="hidden" name="confirm_question" value="Cancel booking <?= e($b['reference']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button class="btn btn--danger-ghost btn--sm" type="submit">Cancel booking</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

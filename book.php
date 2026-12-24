<?php
// Feature 5: reserve a room (step 1 of 2 - choose move-in date)
require __DIR__ . '/includes/functions.php';

$me = require_login('student');
$roomId = (int) input('room');
$room = row("SELECT r.*, h.name AS hostel_name, h.id AS hostel_id, h.area, h.status, h.owner_id,
        (SELECT i.file_path FROM hostel_images i WHERE i.hostel_id = h.id AND i.kind = 'photo' ORDER BY i.id LIMIT 1) AS cover
    FROM room_types r JOIN hostels h ON h.id = r.hostel_id WHERE r.id = ?", [$roomId]);

if (!$room || $room['status'] !== 'verified') {
    abort(404, 'This room is not available.');
}

// One open booking per student per hostel (past stays don't count, so students can re-book for a new year)
$active = row("SELECT reference, status FROM bookings WHERE student_id = ? AND hostel_id = ?
        AND (status IN ('awaiting_payment','pending') OR (status = 'confirmed' AND move_in_date >= ?))",
    [$me['id'], $room['hostel_id'], date('Y-m-d')]);
if ($active) {
    if ($active['status'] === 'awaiting_payment') {
        flash('info', 'You already started a booking here. Finish the payment below.');
        redirect('pay.php?ref=' . urlencode($active['reference']));
    }
    flash('info', 'You already have booking ' . $active['reference'] . ' at this hostel.');
    redirect('bookings.php');
}
if ($room['available_beds'] <= 0) {
    flash('error', 'Sorry, this room type just became full.');
    redirect('hostel.php?id=' . $room['hostel_id'] . '#rooms');
}

$fee = commitment_fee((int) $room['price_per_year']);
$errors = [];
$min_date = date('Y-m-d');
$max_date = date('Y-m-d', strtotime('+1 year'));

if (is_post()) {
    csrf_check();
    $move_in = input('move_in_date');
    $note = mb_substr(input('note'), 0, 255);
    $d = DateTime::createFromFormat('Y-m-d', $move_in);
    if (!$d || $d->format('Y-m-d') !== $move_in || $move_in < $min_date || $move_in > $max_date) {
        $errors['move_in_date'] = 'Choose a move-in date between today and one year from now.';
    }
    if (!$errors) {
        do {
            $ref = 'HF-' . random_code(6);
        } while (val('SELECT id FROM bookings WHERE reference = ?', [$ref]));
        q('INSERT INTO bookings (reference, student_id, hostel_id, room_type_id, move_in_date, note, room_price, commitment_fee)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$ref, $me['id'], $room['hostel_id'], $room['id'], $move_in, $note !== '' ? $note : null, $room['price_per_year'], $fee]);
        redirect('pay.php?ref=' . urlencode($ref));
    }
}

$page_title = 'Reserve a room';
$nav = 'search';
require __DIR__ . '/includes/header.php';
?>
<section class="container narrow">
    <ol class="progress-steps"><li class="is-active">1. Booking details</li><li>2. Pay commitment fee</li><li>3. Booking confirmed</li></ol>
    <div class="checkout">
        <form method="post" class="card checkout__form">
            <?= csrf_field() ?>
            <h1>Reserve your bed</h1>
            <div class="field">
                <label for="move_in_date">Move-in date</label>
                <input type="date" id="move_in_date" name="move_in_date" min="<?= $min_date ?>" max="<?= $max_date ?>" value="<?= e(old('move_in_date', date('Y-m-d', strtotime('+14 days')))) ?>" required>
                <?php if (isset($errors['move_in_date'])): ?><p class="error"><?= e($errors['move_in_date']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="note">Message to the owner <span class="muted">(optional)</span></label>
                <textarea id="note" name="note" rows="3" maxlength="255" placeholder="e.g. I would like a room on the ground floor."><?= e(old('note')) ?></textarea>
            </div>
            <button class="btn btn--block" type="submit">Continue to payment <?= icon('arrow') ?></button>
            <p class="muted small">Your bed is confirmed as soon as you pay. If the owner has to cancel, the commitment fee is refunded.</p>
        </form>

        <aside class="card checkout__summary">
            <img src="<?= e(img_url($room['cover'])) ?>" alt="">
            <h2><?= e($room['hostel_name']) ?></h2>
            <p class="muted"><?= e($room['area']) ?></p>
            <dl class="summary-list">
                <div><dt>Room</dt><dd><?= e($room['name']) ?></dd></div>
                <div><dt>Price per year</dt><dd><?= money($room['price_per_year']) ?></dd></div>
                <div><dt>Pay now (<?= COMMITMENT_FEE_PERCENT ?>%)</dt><dd><b><?= money($fee) ?></b></dd></div>
                <div><dt>Pay at move-in</dt><dd><?= money($room['price_per_year'] - $fee) ?></dd></div>
            </dl>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

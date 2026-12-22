<?php
require __DIR__ . '/includes/functions.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$rawToken = input('token', input('t'));
if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
    abort(404, 'This SMS link is invalid or has expired.');
}
$tokenRow = row('SELECT * FROM sms_action_tokens
    WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()', [hash('sha256', $rawToken)]);
if (!$tokenRow) {
    abort(404, 'This SMS link is invalid or has expired.');
}
$me = require_login();
if ((int) $me['id'] !== (int) $tokenRow['user_id']) {
    abort(403, 'This SMS link belongs to a different account.');
}

$booking = null;
if ($tokenRow['action'] === 'booking_actions') {
    if ($me['role'] !== 'student') {
        abort(403, 'Only the student on this booking can use this link.');
    }
    $booking = row('SELECT b.*, h.name AS hostel_name, h.owner_id
        FROM bookings b JOIN hostels h ON h.id = b.hostel_id
        WHERE b.id = ? AND b.student_id = ?', [$tokenRow['booking_id'], $me['id']]);
    if (!$booking) {
        abort(404, 'This booking could not be found.');
    }
}
if ($tokenRow['action'] === 'promotional_opt_out' && $me['role'] !== 'student') {
    abort(403, 'Only students can change promotional SMS preferences.');
}

if (is_post()) {
    csrf_check();
    $action = input('action');
    if ($tokenRow['action'] === 'booking_actions' && $action === 'acknowledge') {
        flash('success', 'Thanks for confirming you saw the booking update.');
        redirect('bookings.php');
    }
    if ($tokenRow['action'] === 'booking_actions' && $action === 'cancel') {
        $reference = cancel_student_booking((int) $booking['id'], $me);
        flash($reference !== null ? 'success' : 'error',
            $reference !== null ? 'Booking ' . $reference . ' was cancelled.' : 'This booking can no longer be cancelled.');
        redirect('bookings.php');
    }
    if ($tokenRow['action'] === 'booking_actions' && $action === 'reply') {
        q('INSERT IGNORE INTO conversations (hostel_id, student_id, owner_id) VALUES (?, ?, ?)',
            [$booking['hostel_id'], $me['id'], $booking['owner_id']]);
        $conversationId = (int) val('SELECT id FROM conversations WHERE hostel_id = ? AND student_id = ?',
            [$booking['hostel_id'], $me['id']]);
        if (!$conversationId) {
            throw new RuntimeException('Could not open the booking conversation.');
        }
        redirect('messages.php?c=' . $conversationId . '#latest');
    }
    if ($tokenRow['action'] === 'promotional_opt_out' && $action === 'opt_out') {
        db()->beginTransaction();
        q('UPDATE users SET sms_promotional_opt_out = 1 WHERE id = ?', [$me['id']]);
        q("UPDATE notification_outbox SET status = 'failed', next_attempt_at = NULL,
            last_error = 'Recipient opted out of promotional SMS.'
            WHERE user_id = ? AND channel = 'sms' AND message_type = 'promotional' AND status = 'queued'",
            [$me['id']]);
        q('UPDATE sms_action_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ? AND used_at IS NULL', [$tokenRow['id']]);
        db()->commit();
        flash('success', 'You will no longer receive promotional SMS messages.');
        redirect('notifications.php');
    }
    if ($tokenRow['action'] === 'open_site' && $action === 'continue') {
        redirect(home_for($me));
    }
    abort(400, 'That action is not available for this link.');
}

$page_title = $tokenRow['action'] === 'booking_actions'
    ? 'Booking update'
    : ($tokenRow['action'] === 'promotional_opt_out' ? 'SMS preferences' : 'Continue to HostelFinder');
require __DIR__ . '/includes/header.php';
?>
<section class="container narrow">
    <div class="card pad">
        <?php if ($tokenRow['action'] === 'booking_actions'): ?>
            <h1>Booking update</h1>
            <p><?= e($booking['hostel_name']) ?> · <?= e($booking['reference']) ?> · <?= e(ucfirst($booking['status'])) ?></p>
            <p class="muted">Opening this link did not change your booking.</p>
            <div class="form-actions">
                <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($rawToken) ?>"><button class="btn" name="action" value="acknowledge" type="submit">Confirm I saw this update</button></form>
                <?php if (in_array($booking['status'], ['awaiting_payment', 'pending'], true)
                    || ($booking['status'] === 'confirmed' && $booking['move_in_date'] > date('Y-m-d'))): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($rawToken) ?>"><input type="hidden" name="confirm_question" value="Cancel booking <?= e($booking['reference']) ?>?"><button class="btn btn--danger-ghost" name="action" value="cancel" type="submit">Cancel booking</button></form>
                <?php endif; ?>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($rawToken) ?>"><button class="btn btn--ghost" name="action" value="reply" type="submit">Reply to the owner</button></form>
            </div>
        <?php elseif ($tokenRow['action'] === 'promotional_opt_out'): ?>
            <h1>Promotional SMS preferences</h1>
            <?php if ($tokenRow['used_at'] || $me['sms_promotional_opt_out']): ?>
                <p>You are already opted out of promotional SMS messages.</p>
            <?php else: ?>
                <p>Choose whether to stop promotional SMS messages. Booking and payment updates are not affected.</p>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($rawToken) ?>"><button class="btn" name="action" value="opt_out" type="submit">Opt out of promotional SMS</button></form>
            <?php endif; ?>
        <?php else: ?>
            <h1>Continue to HostelFinder</h1>
            <p>This secure link expires after seven days.</p>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($rawToken) ?>"><button class="btn" name="action" value="continue" type="submit">Open my account</button></form>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

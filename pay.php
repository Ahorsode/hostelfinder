<?php
/*
 * Features 5 + 10: pay the commitment fee with Mobile Money or card.
 *
 * PAYMENT_MODE = 'sandbox': no real money moves. The form checks the details, records the payment
 * and moves the booking on, exactly like a real gateway callback would.
 * Sandbox tip: a MoMo number ending in 0000 is "declined" so you can demo a failed payment.
 *
 * Going live: send the student to a Ghana payment gateway (for example Paystack or Hubtel, both
 * support MTN MoMo, Telecel Cash, AirtelTigo Money and cards) and run the success code below
 * from the gateway's verified callback instead of from this form.
 */
require __DIR__ . '/includes/functions.php';

$me = require_login('student');
$ref = input('ref');
$b = row("SELECT b.*, h.name AS hostel_name, h.owner_id, r.name AS room_name, r.available_beds
    FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN room_types r ON r.id = b.room_type_id
    WHERE b.reference = ? AND b.student_id = ?", [$ref, $me['id']]);

if (!$b) {
    abort(404, 'Booking not found.');
}
if ($b['status'] !== 'awaiting_payment') {
    flash('info', 'Booking ' . $b['reference'] . ' is already paid.');
    redirect('bookings.php');
}

$errors = [];
$method = input('method', 'mtn_momo');
if (!isset(PAYMENT_METHODS[$method])) {
    $method = 'mtn_momo';
}

if (is_post()) {
    csrf_check();
    $account = '';
    $payerPhone = null;
    $declined = false;

    if ($method === 'card') {
        $number = preg_replace('/\D/', '', input('card_number'));
        $expiry = input('card_expiry');
        $cvv = input('card_cvv');
        if (!luhn_valid($number)) {
            $errors['card_number'] = 'Enter a valid card number.';
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\s*\/?\s*(\d{2})$/', $expiry, $m) || (int) ('20' . $m[2] . $m[1]) < (int) date('Ym')) {
            $errors['card_expiry'] = 'Enter a valid expiry date (MM/YY).';
        }
        if (!preg_match('/^\d{3,4}$/', $cvv)) {
            $errors['card_cvv'] = 'Enter the 3-digit code on the back.';
        }
        // Only the last 4 digits are ever stored. CVV is never stored.
        $account = '**** ' . substr($number, -4);
    } else {
        $phone = normalize_phone(input('momo_number'));
        if (!$phone) {
            $errors['momo_number'] = 'Enter a valid Ghana mobile number, e.g. 024 123 4567.';
        } else {
            $account = mask_phone($phone);
            $payerPhone = $phone;
            $declined = substr($phone, -4) === '0000';
        }
    }

    if (!$errors && (int) $b['available_beds'] <= 0) {
        $errors['general'] = 'Sorry, this room type is now full. You have not been charged.';
    }

    if (!$errors) {
        $payRef = 'PAY-' . date('ymd') . random_code(6);
        if ($declined) {
            q('INSERT INTO payments (booking_id, method, payer_account, amount, reference, status) VALUES (?, ?, ?, ?, ?, ?)',
                [$b['id'], $method, $account, $b['commitment_fee'], $payRef, 'failed']);
            $errors['general'] = 'The payment was declined (insufficient balance or wrong PIN). You can try again.';
        } else {
            // The payment confirms the booking and takes one bed. If the last bed was just taken, the owner decides.
            db()->beginTransaction();
            $claimed = q("UPDATE bookings SET status = 'pending' WHERE id = ? AND status = 'awaiting_payment'", [$b['id']])->rowCount();
            if (!$claimed) {
                db()->rollBack();
                flash('info', 'Booking ' . $b['reference'] . ' is already paid.');
                redirect('bookings.php');
            }
            q('INSERT INTO payments (booking_id, method, payer_account, amount, reference, status) VALUES (?, ?, ?, ?, ?, ?)',
                [$b['id'], $method, $account, $b['commitment_fee'], $payRef, 'successful']);
            $confirmed = q('UPDATE room_types SET available_beds = available_beds - 1 WHERE id = ? AND available_beds > 0', [$b['room_type_id']])->rowCount() > 0;
            if ($confirmed) {
                q("UPDATE bookings SET status = 'confirmed' WHERE id = ?", [$b['id']]);
            }
            db()->commit();
            $bookingText = $confirmed
                ? "Booking {$b['reference']} is confirmed, move-in " . fmt_date($b['move_in_date']) . '.'
                : "Booking {$b['reference']} is waiting for the owner to confirm.";

            // Feature 13: notifications
            notify((int) $b['owner_id'],
                'New ' . ($confirmed ? 'confirmed booking' : 'booking to confirm:') . " {$b['reference']} at {$b['hostel_name']} ({$b['room_name']}). Commitment fee " . money($b['commitment_fee']) . ' paid.',
                'owner/bookings.php', ['app', 'sms', 'email']);
            notify((int) $me['id'],
                'Payment confirmed: ' . money($b['commitment_fee']) . " for {$b['hostel_name']}. Ref {$payRef}. {$bookingText}",
                'bookings.php', ['app', 'email']);
            // The SMS goes to the number that paid. It has no account link, because someone else may be paying.
            // Card payments have no phone number, so they use the student's own number.
            send_sms(null, $payerPhone ?? $me['phone'],
                APP_NAME . ': Payment confirmed. ' . money($b['commitment_fee']) . ", ref {$payRef}. {$bookingText}"
                    . (PAYMENT_MODE === 'sandbox' ? ' Demo: no real money charged.' : ''),
                'payment_received', 'payment-received:' . $payRef);

            flash('success', 'Payment confirmed (' . $payRef . '). ' . $bookingText);
            redirect('bookings.php');
        }
    }
}

function luhn_valid(string $number): bool
{
    if (!preg_match('/^\d{12,19}$/', $number)) {
        return false;
    }
    $sum = 0;
    $double = false;
    for ($i = strlen($number) - 1; $i >= 0; $i--) {
        $d = (int) $number[$i];
        if ($double) {
            $d *= 2;
            if ($d > 9) $d -= 9;
        }
        $sum += $d;
        $double = !$double;
    }
    return $sum % 10 === 0;
}

$page_title = 'Pay commitment fee';
$nav = 'bookings';
require __DIR__ . '/includes/header.php';
?>
<section class="container narrow">
    <ol class="progress-steps"><li class="is-done">1. Booking details</li><li class="is-active">2. Pay commitment fee</li><li>3. Booking confirmed</li></ol>
    <div class="checkout">
        <form method="post" class="card checkout__form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="ref" value="<?= e($b['reference']) ?>">
            <input type="hidden" name="method" value="<?= e($method) ?>">
            <h1>Pay <?= money($b['commitment_fee']) ?></h1>
            <?php if (PAYMENT_MODE === 'sandbox'): ?>
                <div class="alert alert--info">Sandbox mode: no real money is charged. Use any valid number. A MoMo number ending in <b>0000</b> is declined so you can test a failed payment. Test card: 4242 4242 4242 4242.</div>
            <?php endif; ?>
            <?php if (isset($errors['general'])): ?><div class="alert alert--error"><?= e($errors['general']) ?></div><?php endif; ?>

            <!-- Choosing a method reloads the page (pay.php?method=...) and shows the right fields -->
            <p class="label">Payment method</p>
            <div class="pay-methods" role="group" aria-label="Payment method">
                <?php foreach (PAYMENT_METHODS as $key => $label): ?>
                    <a class="pay-method pay-method--<?= e($key) ?><?= $method === $key ? ' is-active' : '' ?>"<?= $method === $key ? ' aria-current="true"' : '' ?>
                       href="<?= e(url('pay.php?ref=' . urlencode($b['reference']) . '&method=' . $key)) ?>">
                        <span class="pay-logo" aria-hidden="true"><?= $key === 'card' ? icon('wallet') : e(['mtn_momo' => 'MTN', 'telecel' => 'T', 'at_money' => 'AT'][$key]) ?></span>
                        <span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($method !== 'card'): ?>
                <div class="field">
                    <label for="momo_number">Mobile Money number</label>
                    <input id="momo_number" name="momo_number" inputmode="tel" placeholder="024 123 4567" value="<?= e(old('momo_number', $me['phone'])) ?>">
                    <?php if (isset($errors['momo_number'])): ?><p class="error"><?= e($errors['momo_number']) ?></p><?php else: ?><p class="hint">You will get a prompt on your phone to approve with your MoMo PIN.</p><?php endif; ?>
                </div>
            <?php else: ?>
                <div class="field">
                    <label for="card_number">Card number</label>
                    <input id="card_number" name="card_number" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456">
                    <?php if (isset($errors['card_number'])): ?><p class="error"><?= e($errors['card_number']) ?></p><?php endif; ?>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="card_expiry">Expiry (MM/YY)</label>
                        <input id="card_expiry" name="card_expiry" inputmode="numeric" autocomplete="cc-exp" placeholder="08/28" maxlength="7">
                        <?php if (isset($errors['card_expiry'])): ?><p class="error"><?= e($errors['card_expiry']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="card_cvv">CVV</label>
                        <input id="card_cvv" name="card_cvv" inputmode="numeric" autocomplete="cc-csc" placeholder="123" maxlength="4">
                        <?php if (isset($errors['card_cvv'])): ?><p class="error"><?= e($errors['card_cvv']) ?></p><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <button class="btn btn--block btn--gold" type="submit"><?= icon('wallet') ?>Pay <?= money($b['commitment_fee']) ?></button>
            <a class="btn btn--ghost btn--block" href="<?= e(url('bookings.php')) ?>">Pay later</a>
        </form>

        <aside class="card checkout__summary">
            <h2><?= e($b['hostel_name']) ?></h2>
            <dl class="summary-list">
                <div><dt>Booking</dt><dd><?= e($b['reference']) ?></dd></div>
                <div><dt>Room</dt><dd><?= e($b['room_name']) ?></dd></div>
                <div><dt>Move-in</dt><dd><?= e(fmt_date($b['move_in_date'])) ?></dd></div>
                <div><dt>Price per year</dt><dd><?= money($b['room_price']) ?></dd></div>
                <div><dt>Pay now</dt><dd><b><?= money($b['commitment_fee']) ?></b></dd></div>
            </dl>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

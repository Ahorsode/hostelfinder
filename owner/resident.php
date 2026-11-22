<?php
// Hostel management: one resident - details, rent payments, receipts, repairs, check-out
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$r = owner_resident_or_404((int) input('id'));

if (is_post()) {
    csrf_check();
    $action = input('action');

    if ($action === 'pay') {
        $amount = (int) input('amount');
        $method = input('method');
        $paidOn = input('paid_on');
        $d = DateTime::createFromFormat('Y-m-d', $paidOn);
        if ($amount < 1 || $amount > 500000) {
            flash('error', 'Enter the amount paid in cedis.');
        } elseif (!isset(RENT_METHODS[$method]) || $method === 'online_fee') {
            flash('error', 'Choose how the resident paid.');
        } elseif (!$d || $d->format('Y-m-d') !== $paidOn || $paidOn > date('Y-m-d')) {
            flash('error', 'Choose a payment date that is not in the future.');
        } else {
            if ($amount > max(0, (int) $r['balance'])) {
                flash('info', 'Note: this payment is more than the balance, so the resident is now in credit.');
            }
            $receipt = record_rent_payment($r, $amount, $method, mb_substr(input('reference'), 0, 40) ?: null, $paidOn, mb_substr(input('note'), 0, 255) ?: null);
            flash('success', money($amount) . ' recorded. Receipt ' . $receipt . ' was sent to the resident by SMS.');
        }
    } elseif ($action === 'delete_payment') {
        $p = row("SELECT * FROM rent_payments WHERE id = ? AND resident_id = ? AND method <> 'online_fee'", [(int) input('payment_id'), $r['id']]);
        if ($p) {
            q('DELETE FROM rent_payments WHERE id = ?', [$p['id']]);
            flash('info', 'Payment ' . $p['receipt_no'] . ' deleted.');
        }
    } elseif ($action === 'checkout' && $r['status'] === 'active') {
        $out = input('check_out') ?: date('Y-m-d');
        if ($out < $r['check_in']) {
            flash('error', 'The check-out date cannot be before the check-in date.');
        } else {
            db()->beginTransaction();
            q("UPDATE residents SET status = 'checked_out', check_out = ? WHERE id = ?", [$out, $r['id']]);
            q('UPDATE room_types SET available_beds = LEAST(total_beds, available_beds + 1) WHERE id = ?', [$r['room_type_id']]);
            db()->commit();
            if ($r['student_id']) {
                notify((int) $r['student_id'], "You have been checked out of {$r['hostel_name']}. Thank you for staying with us!", 'bookings.php');
            }
            flash('success', $r['full_name'] . ' is checked out and the bed is free again.' . ($r['balance'] > 0 ? ' They still owe ' . money($r['balance']) . '.' : ''));
        }
    } elseif ($action === 'remind' && $r['status'] === 'active' && $r['balance'] > 0) {
        $text = APP_NAME . ": Hello {$r['full_name']}, your rent balance at {$r['hostel_name']} is " . money($r['balance']) . '. Please pay at your earliest convenience.';
        send_sms($r['student_id'] ? (int) $r['student_id'] : null, $r['phone'], $text);
        if ($r['student_id']) notify((int) $r['student_id'], 'Rent balance reminder: ' . money($r['balance']) . ' left to pay.', 'my-hostel.php');
        flash('success', 'Balance reminder sent by SMS to ' . $r['phone'] . '.');
    }
    redirect('owner/resident.php?id=' . $r['id']);
}

$payments = rows('SELECT * FROM rent_payments WHERE resident_id = ? ORDER BY paid_on DESC, id DESC', [$r['id']]);
$paid = array_sum(array_column($payments, 'amount'));
$repairs = rows('SELECT m.*, rm.room_number FROM maintenance_requests m LEFT JOIN rooms rm ON rm.id = m.room_id WHERE m.resident_id = ? ORDER BY m.created_at DESC', [$r['id']]);
$roommates = $r['room_id'] ? rows("SELECT id, full_name FROM residents WHERE room_id = ? AND status = 'active' AND id <> ?", [$r['room_id'], $r['id']]) : [];
$pct = $r['rent_amount'] ? min(100, round($paid / $r['rent_amount'] * 100)) : 0;

$page_title = $r['full_name'];
$nav = 'manage';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head page-head--row">
    <div>
        <nav class="crumbs"><a href="<?= e(url('owner/manage.php')) ?>">Management</a> / <a href="<?= e(url('owner/residents.php?hostel=' . $r['hostel_id'])) ?>">Residents</a> / <?= e($r['full_name']) ?></nav>
        <h1><?= e($r['full_name']) ?> <?= $r['status'] === 'active' ? '<span class="badge badge--confirmed">Living here</span>' : '<span class="badge">Checked out</span>' ?></h1>
        <p class="muted"><?= e($r['hostel_name']) ?> · <?= $r['room_number'] ? 'Room ' . e($r['room_number']) : 'No room assigned' ?> · <?= e($r['room_type_name']) ?> · <?= e($r['academic_year']) ?></p>
    </div>
    <div class="quick-actions quick-actions--tight">
        <a class="btn btn--ghost btn--sm" href="<?= e(url('owner/resident_form.php?id=' . $r['id'])) ?>">Edit / change room</a>
        <?php if ($r['student_id']): ?>
            <a class="btn btn--ghost btn--sm" href="<?= e(url('messages.php')) ?>"><?= icon('chat') ?>Messages</a>
        <?php endif; ?>
    </div>
</section>

<section class="container two-col two-col--wide-left">
    <div>
        <div class="card pad">
            <div class="rent-summary">
                <div><span class="muted small">Rent for the year</span><b><?= money($r['rent_amount']) ?></b></div>
                <div><span class="muted small">Paid</span><b><?= money($paid) ?></b></div>
                <div><span class="muted small"><?= $r['balance'] < 0 ? 'In credit' : 'Balance' ?></span><b class="<?= $r['balance'] > 0 ? 'amount--owed' : 'amount--ok' ?>"><?= money(abs($r['balance'])) ?></b></div>
            </div>
            <div class="meter meter--lg"><span style="width: <?= $pct ?>%"></span></div>
            <p class="muted small"><?= $pct ?>% paid</p>

            <?php if ($r['status'] === 'active'): ?>
                <form method="post" class="pay-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="pay">
                    <h2>Record a payment</h2>
                    <div class="field-row field-row--4">
                        <div class="field">
                            <label for="amount">Amount (GH₵)</label>
                            <input id="amount" name="amount" type="number" min="1" value="<?= max(0, (int) $r['balance']) ?: '' ?>" required>
                        </div>
                        <div class="field">
                            <label for="method">Method</label>
                            <select id="method" name="method">
                                <?php foreach (RENT_METHODS as $k => $label): if ($k === 'online_fee') continue; ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="paid_on">Date</label>
                            <input id="paid_on" name="paid_on" type="date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="field">
                            <label for="reference">MoMo / bank ref <span class="muted">(optional)</span></label>
                            <input id="reference" name="reference" maxlength="40">
                        </div>
                    </div>
                    <div class="field">
                        <label for="note">Note <span class="muted">(optional)</span></label>
                        <input id="note" name="note" maxlength="255" placeholder="e.g. Second half of rent">
                    </div>
                    <button class="btn" type="submit"><?= icon('wallet') ?>Save payment &amp; send receipt</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2 class="pad pad--head">Payment history</h2>
            <?php if (!$payments): ?><p class="muted pad">No payments yet.</p><?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Date</th><th>Receipt</th><th>Method</th><th>Amount</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= e(fmt_date($p['paid_on'])) ?></td>
                                <td><?= e($p['receipt_no']) ?><?= $p['note'] ? '<br><span class="muted small">' . e($p['note']) . '</span>' : '' ?></td>
                                <td><?= e(RENT_METHODS[$p['method']] ?? $p['method']) ?><?= $p['reference'] ? '<br><span class="muted small">' . e($p['reference']) . '</span>' : '' ?></td>
                                <td class="nowrap"><b><?= money($p['amount']) ?></b></td>
                                <td class="t-right nowrap">
                                    <a class="btn btn--ghost btn--sm" href="<?= e(url('owner/receipt.php?id=' . $p['id'])) ?>" target="_blank" rel="noopener">Receipt</a>
                                    <?php if ($p['method'] !== 'online_fee'): ?>
                                        <form method="post" class="inline"><input type="hidden" name="confirm_question" value="Delete payment <?= e($p['receipt_no']) ?>? Only do this to fix a mistake.">
                                            <?= csrf_field() ?><input type="hidden" name="action" value="delete_payment"><input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                            <button class="link-btn link-btn--danger" type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($repairs): ?>
            <div class="card pad">
                <h2>Repairs reported</h2>
                <ul class="simple-list">
                    <?php foreach ($repairs as $m): ?>
                        <li><b><?= e($m['title']) ?></b><span class="muted small"><?= e(time_ago($m['created_at'])) ?></span><?= repair_badge($m['status']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <?php require APP_ROOT . '/includes/views/resident_side.php'; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

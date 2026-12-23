<?php
// Hostel management: printable rent receipt (owner, or the resident's own student account)
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner', 'student');
$p = row('SELECT p.*, r.full_name, r.phone, r.rent_amount, r.academic_year, r.student_id, r.id AS resident_id,
        h.name AS hostel_name, h.address, h.area, h.contact_phone, h.digital_address, h.owner_id, rm.room_number, t.name AS room_type_name
    FROM rent_payments p JOIN residents r ON r.id = p.resident_id JOIN hostels h ON h.id = r.hostel_id
    JOIN room_types t ON t.id = r.room_type_id LEFT JOIN rooms rm ON rm.id = r.room_id
    WHERE p.id = ?', [(int) input('id')]);

$allowed = $p && ((int) $p['owner_id'] === (int) $me['id'] || ((int) $p['student_id'] === (int) $me['id']));
if (!$allowed) {
    abort(404, 'Receipt not found.');
}
// Balance right after this payment
$paidUpTo = (int) val('SELECT COALESCE(SUM(amount), 0) FROM rent_payments WHERE resident_id = ? AND (paid_on < ? OR (paid_on = ? AND id <= ?))',
    [$p['resident_id'], $p['paid_on'], $p['paid_on'], $p['id']]);
$balance = (int) $p['rent_amount'] - $paidUpTo;

if (input('download') === '1') {
    download_receipt([
        'title'   => 'Rent receipt',
        'number'  => $p['receipt_no'],
        'date'    => fmt_date($p['paid_on']),
        'from'    => $p['hostel_name'],
        'address' => $p['address'] . ', ' . $p['area'] . ' - GPS ' . $p['digital_address'] . ' - ' . $p['contact_phone'],
        'amount'  => money($p['amount']),
        'payer'   => $p['full_name'],
        'rows'    => array_filter([
            'Payment for'                => 'Hostel rent, ' . $p['academic_year'],
            'Room'                       => ($p['room_number'] ? $p['room_number'] . ' - ' : '') . $p['room_type_name'],
            'Paid with'                  => (RENT_METHODS[$p['method']] ?? $p['method']) . ($p['reference'] ? ' (' . $p['reference'] . ')' : ''),
            'Note'                       => (string) $p['note'],
            'Rent for the year'          => money($p['rent_amount']),
            'Total paid so far'          => money($paidUpTo),
            'Balance after this payment' => $balance > 0 ? money($balance) : 'Fully paid',
        ], fn($v) => $v !== ''),
        'note'    => 'Issued through ' . APP_NAME . ' on ' . date('j M Y, H:i') . '. Keep this receipt as proof of payment.',
    ]);
}
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt <?= e($p['receipt_no']) ?></title>
    <?= stylesheet_links() ?>
</head>
<body class="receipt-page">
<main class="receipt card">
    <header class="receipt__head">
        <div>
            <h1><?= e($p['hostel_name']) ?></h1>
            <p class="muted small"><?= e($p['address']) ?>, <?= e($p['area']) ?> · GPS <?= e($p['digital_address']) ?> · <?= e($p['contact_phone']) ?></p>
        </div>
        <div class="receipt__no">
            <span class="muted small">Receipt</span>
            <b><?= e($p['receipt_no']) ?></b>
            <span class="muted small"><?= e(fmt_date($p['paid_on'])) ?></span>
        </div>
    </header>

    <p class="receipt__amount">Received <b><?= money($p['amount']) ?></b> from <b><?= e($p['full_name']) ?></b></p>

    <dl class="summary-list">
        <div><dt>Payment for</dt><dd>Hostel rent, <?= e($p['academic_year']) ?></dd></div>
        <div><dt>Room</dt><dd><?= $p['room_number'] ? e($p['room_number']) . ' · ' : '' ?><?= e($p['room_type_name']) ?></dd></div>
        <div><dt>Paid with</dt><dd><?= e(RENT_METHODS[$p['method']] ?? $p['method']) ?><?= $p['reference'] ? ' (' . e($p['reference']) . ')' : '' ?></dd></div>
        <?php if ($p['note']): ?><div><dt>Note</dt><dd><?= e($p['note']) ?></dd></div><?php endif; ?>
        <div><dt>Rent for the year</dt><dd><?= money($p['rent_amount']) ?></dd></div>
        <div><dt>Total paid so far</dt><dd><?= money($paidUpTo) ?></dd></div>
        <div><dt>Balance after this payment</dt><dd><b><?= $balance > 0 ? money($balance) : 'Fully paid' ?></b></dd></div>
    </dl>

    <footer class="receipt__foot">
        <p class="muted small">Issued through <?= e(APP_NAME) ?> on <?= e(date('j M Y, H:i')) ?>. Keep this receipt as proof of payment.</p>
        <a class="btn btn--sm no-print" href="<?= e(url('owner/receipt.php?id=' . $p['id'] . '&download=1')) ?>">Download PDF</a>
        <button class="btn btn--ghost btn--sm no-print" type="button" onclick="window.print()">Print receipt</button>
    </footer>
</main>
</body>
</html>

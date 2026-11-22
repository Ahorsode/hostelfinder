<?php
// Hostel management: rent collection - who has paid, who owes, recent payments
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hid = selected_hostel();
[$scope, $sp] = hostel_scope('r.hostel_id', $hid);

if (is_post()) {
    csrf_check();
    if (input('action') === 'remind_all') {
        $owing = rows('SELECT r.*, h.name AS hostel_name, ' . balance_sql() . " AS balance FROM residents r JOIN hostels h ON h.id = r.hostel_id
            WHERE $scope AND r.status = 'active' AND " . balance_sql() . ' > 0', $sp);
        foreach ($owing as $r) {
            $text = APP_NAME . ": Hello {$r['full_name']}, your rent balance at {$r['hostel_name']} is " . money($r['balance']) . '. Please pay at your earliest convenience.';
            send_sms($r['student_id'] ? (int) $r['student_id'] : null, $r['phone'], $text);
            if ($r['student_id']) notify((int) $r['student_id'], 'Rent balance reminder: ' . money($r['balance']) . ' left to pay.', 'my-hostel.php');
        }
        flash('success', count($owing) ? 'SMS reminders sent to ' . count($owing) . ' resident' . (count($owing) === 1 ? '' : 's') . '.' : 'Nobody owes rent.');
    }
    redirect('owner/rent.php' . ($hid ? '?hostel=' . $hid : ''));
}

$show = input('show') === 'owing' ? 'owing' : 'all';
$list = rows('SELECT r.id, r.full_name, r.phone, r.rent_amount, h.name AS hostel_name, rm.room_number, ' . balance_sql() . " AS balance,
        (SELECT MAX(p.paid_on) FROM rent_payments p WHERE p.resident_id = r.id) AS last_paid
    FROM residents r JOIN hostels h ON h.id = r.hostel_id LEFT JOIN rooms rm ON rm.id = r.room_id
    WHERE $scope AND r.status = 'active'" . ($show === 'owing' ? ' AND ' . balance_sql() . ' > 0' : '') . ' ORDER BY balance DESC, r.full_name', $sp);

$totals = ['expected' => 0, 'paid' => 0, 'owed' => 0, 'owing' => 0];
foreach (rows('SELECT r.rent_amount, ' . balance_sql() . " AS balance FROM residents r WHERE $scope AND r.status = 'active'", $sp) as $t) {
    $totals['expected'] += $t['rent_amount'];
    $totals['paid'] += $t['rent_amount'] - $t['balance'];
    if ($t['balance'] > 0) { $totals['owed'] += $t['balance']; $totals['owing']++; }
}
$recent = rows("SELECT p.*, r.full_name, r.id AS resident_id FROM rent_payments p JOIN residents r ON r.id = p.resident_id
    WHERE $scope ORDER BY p.paid_on DESC, p.id DESC LIMIT 12", $sp);

$page_title = 'Rent & balances';
$nav = 'manage';
$manage_tab = 'rent';
$manage_title = 'Rent & balances';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/manage_nav.php';
$hq = $hid ? ['hostel' => $hid] : [];
?>
<section class="container">
    <div class="stat-grid">
        <div class="stat card"><span>Rent due this year</span><b><?= money($totals['expected']) ?></b></div>
        <div class="stat card"><span>Collected</span><b><?= money($totals['paid']) ?></b>
            <span class="meter"><span style="width: <?= $totals['expected'] ? min(100, round($totals['paid'] / $totals['expected'] * 100)) : 0 ?>%"></span></span></div>
        <div class="stat card<?= $totals['owed'] ? ' stat--alert' : '' ?>"><span>Still owed</span><b><?= money($totals['owed']) ?></b><small class="muted"><?= $totals['owing'] ?> resident<?= $totals['owing'] === 1 ? '' : 's' ?></small></div>
    </div>

    <div class="toolbar">
        <nav class="tabs" aria-label="Filter">
            <a href="<?= e(url('owner/rent.php?' . http_build_query($hq))) ?>"<?= $show === 'all' ? ' class="is-active"' : '' ?>>All residents</a>
            <a href="<?= e(url('owner/rent.php?' . http_build_query($hq + ['show' => 'owing']))) ?>"<?= $show === 'owing' ? ' class="is-active"' : '' ?>>Owing only <span class="count count--soft"><?= $totals['owing'] ?></span></a>
        </nav>
        <?php if ($totals['owing']): ?>
            <form method="post"><input type="hidden" name="confirm_question" value="Send an SMS balance reminder to <?= $totals['owing'] ?> resident(s)?">
                <?= csrf_field() ?><input type="hidden" name="action" value="remind_all">
                <button class="btn btn--ghost btn--sm" type="submit"><?= icon('phone') ?>SMS everyone who owes</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$list): ?>
        <div class="empty-state card"><p><?= $show === 'owing' ? 'Nobody owes rent. Well done!' : 'No residents yet.' ?></p></div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table residents-table">
                <thead><tr><th>Resident</th><th>Room</th><th>Rent</th><th>Paid</th><th>Balance</th><th>Last paid</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list as $r): $paidPct = $r['rent_amount'] ? min(100, round(($r['rent_amount'] - $r['balance']) / $r['rent_amount'] * 100)) : 0; ?>
                    <tr>
                        <td data-label="Resident"><div><a href="<?= e(url('owner/resident.php?id=' . $r['id'])) ?>"><b><?= e($r['full_name']) ?></b></a><br><span class="muted small"><?= e($r['phone']) ?><?= $hid ? '' : ' · ' . e($r['hostel_name']) ?></span></div></td>
                        <td data-label="Room"><div><?= $r['room_number'] ? e($r['room_number']) : '<span class="muted">-</span>' ?></div></td>
                        <td data-label="Rent"><div class="nowrap"><?= money($r['rent_amount']) ?></div></td>
                        <td data-label="Paid"><div><span class="meter meter--inline"><span style="width: <?= $paidPct ?>%"></span></span> <span class="small"><?= $paidPct ?>%</span></div></td>
                        <td data-label="Balance"><div><?= $r['balance'] > 0 ? '<span class="amount amount--owed">' . money($r['balance']) . '</span>' : '<span class="badge badge--confirmed">Paid</span>' ?></div></td>
                        <td data-label="Last paid"><div class="small"><?= $r['last_paid'] ? e(fmt_date($r['last_paid'])) : '-' ?></div></td>
                        <td class="t-right"><a class="btn btn--sm<?= $r['balance'] > 0 ? '' : ' btn--ghost' ?>" href="<?= e(url('owner/resident.php?id=' . $r['id'])) ?>"><?= $r['balance'] > 0 ? 'Record payment' : 'Open' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($recent): ?>
        <h2 class="section-title">Latest payments</h2>
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Resident</th><th>Method</th><th>Receipt</th><th>Amount</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $p): ?>
                    <tr>
                        <td class="nowrap"><?= e(fmt_date($p['paid_on'])) ?></td>
                        <td><a href="<?= e(url('owner/resident.php?id=' . $p['resident_id'])) ?>"><?= e($p['full_name']) ?></a></td>
                        <td><?= e(RENT_METHODS[$p['method']] ?? $p['method']) ?></td>
                        <td><a href="<?= e(url('owner/receipt.php?id=' . $p['id'])) ?>" target="_blank" rel="noopener"><?= e($p['receipt_no']) ?></a></td>
                        <td class="nowrap"><b><?= money($p['amount']) ?></b></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

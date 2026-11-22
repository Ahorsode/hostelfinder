<?php
// Hostel management: overview of residents, occupancy, rent, repairs and money for the owner
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hid = selected_hostel();
[$scope, $sp] = hostel_scope('r.hostel_id', $hid);
[$hscope, $hsp] = hostel_scope('h.id', $hid);

$residents = (int) val("SELECT COUNT(*) FROM residents r WHERE $scope AND r.status = 'active'", $sp);
$beds = (int) val("SELECT COALESCE(SUM(t.total_beds), 0) FROM room_types t JOIN hostels h ON h.id = t.hostel_id WHERE $hscope", $hsp);
$money = row('SELECT COALESCE(SUM(r.rent_amount), 0) AS expected,
        COALESCE(SUM(r.rent_amount - ' . balance_sql() . '), 0) AS collected,
        COALESCE(SUM(GREATEST(' . balance_sql() . ", 0)), 0) AS outstanding
    FROM residents r WHERE $scope AND r.status = 'active'", array_merge($sp));
$owing = (int) val('SELECT COUNT(*) FROM residents r WHERE ' . $scope . " AND r.status = 'active' AND " . balance_sql() . ' > 0', $sp);

[$mscope, $msp] = hostel_scope('m.hostel_id', $hid);
$openRepairs = (int) val("SELECT COUNT(*) FROM maintenance_requests m WHERE $mscope AND m.status <> 'resolved'", $msp);
$urgent = (int) val("SELECT COUNT(*) FROM maintenance_requests m WHERE $mscope AND m.status <> 'resolved' AND m.priority IN ('high','urgent')", $msp);

$monthStart = date('Y-m-01');
$incomeMonth = (int) val("SELECT COALESCE(SUM(p.amount), 0) FROM rent_payments p JOIN residents r ON r.id = p.resident_id WHERE $scope AND p.paid_on >= ?", array_merge($sp, [$monthStart]));
[$escope, $esp] = hostel_scope('x.hostel_id', $hid);
$expenseMonth = (int) val("SELECT COALESCE(SUM(x.amount), 0) FROM expenses x WHERE $escope AND x.spent_on >= ?", array_merge($esp, [$monthStart]));

// Confirmed online bookings that still need checking in
$toCheckIn = rows("SELECT b.*, u.full_name AS student_name, u.phone, h.name AS hostel_name, t.name AS room_name
    FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN users u ON u.id = b.student_id JOIN room_types t ON t.id = b.room_type_id
    LEFT JOIN residents r ON r.booking_id = b.id
    WHERE $hscope AND b.status = 'confirmed' AND r.id IS NULL AND b.move_in_date BETWEEN ? AND ?
    ORDER BY b.move_in_date LIMIT 8", array_merge($hsp, [date('Y-m-d', strtotime('-30 days')), date('Y-m-d', strtotime('+30 days'))]));

$topOwing = rows('SELECT r.id, r.full_name, r.phone, h.name AS hostel_name, rm.room_number, ' . balance_sql() . " AS balance
    FROM residents r JOIN hostels h ON h.id = r.hostel_id LEFT JOIN rooms rm ON rm.id = r.room_id
    WHERE $scope AND r.status = 'active' AND " . balance_sql() . ' > 0 ORDER BY balance DESC LIMIT 5', $sp);

$repairs = rows("SELECT m.*, h.name AS hostel_name, rm.room_number FROM maintenance_requests m
    JOIN hostels h ON h.id = m.hostel_id LEFT JOIN rooms rm ON rm.id = m.room_id
    WHERE $mscope AND m.status <> 'resolved'
    ORDER BY FIELD(m.priority, 'urgent', 'high', 'medium', 'low'), m.created_at LIMIT 5", $msp);

$occupancy = $beds ? round($residents / $beds * 100) : 0;
$collectedPct = $money['expected'] ? round($money['collected'] / $money['expected'] * 100) : 0;
$hq = $hid ? '&hostel=' . $hid : '';

$page_title = 'Hostel management';
$nav = 'manage';
$manage_tab = 'overview';
$manage_title = 'Overview';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/manage_nav.php';
?>
<section class="container">
    <?php if (!owner_hostels()): ?>
        <div class="empty-state card">
            <h2>Add a hostel first</h2>
            <p>Management tools work once you have a hostel with room types.</p>
            <a class="btn" href="<?= e(url('owner/hostel_edit.php')) ?>">Add a hostel</a>
        </div>
    <?php else: ?>
    <div class="stat-grid">
        <a class="stat card" href="<?= e(url('owner/residents.php' . ($hid ? '?hostel=' . $hid : ''))) ?>">
            <span>Residents</span><b><?= $residents ?></b>
            <span class="meter"><span style="width: <?= min(100, $occupancy) ?>%"></span></span>
            <small class="muted"><?= $occupancy ?>% of <?= $beds ?> beds filled</small>
        </a>
        <a class="stat card" href="<?= e(url('owner/rent.php' . ($hid ? '?hostel=' . $hid : ''))) ?>">
            <span>Rent collected (<?= e(academic_year_now()) ?>)</span><b><?= money($money['collected']) ?></b>
            <span class="meter"><span style="width: <?= min(100, $collectedPct) ?>%"></span></span>
            <small class="muted"><?= $collectedPct ?>% of <?= money($money['expected']) ?></small>
        </a>
        <a class="stat card<?= $money['outstanding'] > 0 ? ' stat--alert' : '' ?>" href="<?= e(url('owner/rent.php?show=owing' . $hq)) ?>">
            <span>Balances owed</span><b><?= money($money['outstanding']) ?></b>
            <small class="muted"><?= $owing ?> resident<?= $owing === 1 ? '' : 's' ?> still owe</small>
        </a>
        <a class="stat card<?= $urgent ? ' stat--danger' : '' ?>" href="<?= e(url('owner/maintenance.php' . ($hid ? '?hostel=' . $hid : ''))) ?>">
            <span>Open repairs</span><b><?= $openRepairs ?></b>
            <small class="muted"><?= $urgent ?> high or urgent</small>
        </a>
        <a class="stat card" href="<?= e(url('owner/finance.php' . ($hid ? '?hostel=' . $hid : ''))) ?>">
            <span>This month: in / out</span><b><?= money($incomeMonth - $expenseMonth) ?></b>
            <small class="muted"><?= money($incomeMonth) ?> in · <?= money($expenseMonth) ?> spent</small>
        </a>
    </div>

    <div class="quick-actions">
        <a class="btn" href="<?= e(url('owner/resident_form.php' . ($hid ? '?hostel=' . $hid : ''))) ?>"><?= icon('plus') ?>Add resident</a>
        <a class="btn btn--ghost" href="<?= e(url('owner/rent.php' . ($hid ? '?hostel=' . $hid : ''))) ?>"><?= icon('wallet') ?>Record rent payment</a>
        <a class="btn btn--ghost" href="<?= e(url('owner/maintenance.php' . ($hid ? '?hostel=' . $hid : '') . '#new')) ?>"><?= icon('plus') ?>Log a repair</a>
        <a class="btn btn--ghost" href="<?= e(url('owner/finance.php' . ($hid ? '?hostel=' . $hid : '') . '#new')) ?>"><?= icon('plus') ?>Add expense</a>
        <a class="btn btn--ghost" href="<?= e(url('owner/announcements.php' . ($hid ? '?hostel=' . $hid : ''))) ?>"><?= icon('bell') ?>Send notice</a>
    </div>

    <?php if ($toCheckIn): ?>
        <h2 class="section-title">Ready to check in</h2>
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th>Student</th><th>Hostel / room type</th><th>Move-in</th><th>Fee paid online</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($toCheckIn as $b): ?>
                    <tr>
                        <td><b><?= e($b['student_name']) ?></b><br><span class="muted small"><?= e($b['reference']) ?> · <?= e($b['phone']) ?></span></td>
                        <td><?= e($b['hostel_name']) ?><br><span class="muted small"><?= e($b['room_name']) ?></span></td>
                        <td><?= e(fmt_date($b['move_in_date'])) ?></td>
                        <td><?= money($b['commitment_fee']) ?></td>
                        <td class="t-right"><a class="btn btn--sm" href="<?= e(url('owner/resident_form.php?booking=' . $b['id'])) ?>">Check in</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="two-col">
        <div class="card chart-card">
            <div class="section-head section-head--tight"><h2>Highest balances</h2><a href="<?= e(url('owner/rent.php?show=owing' . $hq)) ?>">All <?= icon('arrow') ?></a></div>
            <?php if (!$topOwing): ?><p class="muted">Everyone has paid in full.</p><?php endif; ?>
            <ul class="simple-list">
                <?php foreach ($topOwing as $r): ?>
                    <li>
                        <a href="<?= e(url('owner/resident.php?id=' . $r['id'])) ?>"><b><?= e($r['full_name']) ?></b></a>
                        <span class="muted small"><?= e($r['hostel_name']) ?><?= $r['room_number'] ? ' · ' . e($r['room_number']) : '' ?></span>
                        <span class="amount amount--owed"><?= money($r['balance']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="card chart-card">
            <div class="section-head section-head--tight"><h2>Repairs to do</h2><a href="<?= e(url('owner/maintenance.php' . ($hid ? '?hostel=' . $hid : ''))) ?>">All <?= icon('arrow') ?></a></div>
            <?php if (!$repairs): ?><p class="muted">No open repairs.</p><?php endif; ?>
            <ul class="simple-list">
                <?php foreach ($repairs as $m): ?>
                    <li>
                        <b><?= e($m['title']) ?></b>
                        <span class="muted small"><?= e($m['hostel_name']) ?><?= $m['room_number'] ? ' · ' . e($m['room_number']) : '' ?> · <?= e(time_ago($m['created_at'])) ?></span>
                        <span class="priority priority--<?= e($m['priority']) ?>"><?= e(PRIORITIES[$m['priority']]) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

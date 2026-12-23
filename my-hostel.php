<?php
// Student side of hostel management: my room, rent balance, receipts, notices, and reporting repairs
require __DIR__ . '/includes/functions.php';

$me = require_login('student');

$stays = rows('SELECT r.*, ' . balance_sql() . " AS balance, h.name AS hostel_name, h.owner_id, h.contact_phone, t.name AS room_type_name, rm.room_number
    FROM residents r JOIN hostels h ON h.id = r.hostel_id JOIN room_types t ON t.id = r.room_type_id LEFT JOIN rooms rm ON rm.id = r.room_id
    WHERE r.student_id = ? AND r.status = 'active' ORDER BY r.check_in DESC", [$me['id']]);

if (is_post()) {
    csrf_check();
    $stay = null;
    foreach ($stays as $s) if ((int) $s['id'] === (int) input('resident_id')) $stay = $s;
    $title = mb_substr(input('title'), 0, 120);
    $cat = input('category');
    $prio = in_array(input('priority'), ['low', 'medium', 'high', 'urgent'], true) ? input('priority') : 'medium';
    if (!$stay || $title === '' || !isset(MAINTENANCE_CATEGORIES[$cat])) {
        flash('error', 'Say what is wrong and choose the type of problem.');
    } else {
        q('INSERT INTO maintenance_requests (hostel_id, room_id, resident_id, category, title, description, priority) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$stay['hostel_id'], $stay['room_id'], $stay['id'], $cat, $title, mb_substr(input('description'), 0, 2000) ?: null, $prio]);
        notify((int) $stay['owner_id'],
            "Repair request from {$me['full_name']}" . ($stay['room_number'] ? " (room {$stay['room_number']})" : '') . ": {$title}",
            'owner/maintenance.php?hostel=' . $stay['hostel_id'],
            in_array($prio, ['high', 'urgent'], true) ? ['app', 'sms'] : ['app']);
        flash('success', 'Thanks, the owner has been told about the problem.');
    }
    redirect('my-hostel.php');
}

$page_title = 'My hostel';
$nav = 'my-hostel';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head">
    <h1>My hostel</h1>
    <p class="muted">Your room, rent balance, receipts and notices from the owner.</p>
</section>

<section class="container">
<?php if (!$stays): ?>
    <div class="empty-state card">
        <h2>You are not checked in anywhere yet</h2>
        <p>Once the owner checks you in, your room and rent balance appear here.</p>
        <a class="btn" href="<?= e(url('bookings.php')) ?>">See my bookings</a>
    </div>
<?php endif; ?>

<?php foreach ($stays as $s):
    $payments = rows('SELECT * FROM rent_payments WHERE resident_id = ? ORDER BY paid_on DESC, id DESC', [$s['id']]);
    $paid = array_sum(array_column($payments, 'amount'));
    $pct = $s['rent_amount'] ? min(100, round($paid / $s['rent_amount'] * 100)) : 0;
    $mates = $s['room_id'] ? rows("SELECT full_name FROM residents WHERE room_id = ? AND status = 'active' AND id <> ?", [$s['room_id'], $s['id']]) : [];
    $notices = rows('SELECT * FROM announcements WHERE hostel_id = ? AND created_at >= ? ORDER BY created_at DESC LIMIT 10', [$s['hostel_id'], $s['check_in']]);
    $repairs = rows('SELECT * FROM maintenance_requests WHERE resident_id = ? ORDER BY created_at DESC LIMIT 10', [$s['id']]);
?>
    <div class="my-hostel">
        <div class="card pad my-hostel__room">
            <p class="eyebrow eyebrow--dark"><?= e($s['academic_year']) ?></p>
            <h2><a href="<?= e(url('hostel.php?id=' . $s['hostel_id'])) ?>"><?= e($s['hostel_name']) ?></a></h2>
            <p class="room-number"><?= $s['room_number'] ? 'Room <b>' . e($s['room_number']) . '</b>' : 'Room not assigned yet' ?> · <?= e($s['room_type_name']) ?></p>
            <?php if ($mates): ?><p class="muted small">Roommates: <?= e(implode(', ', array_map(fn($m) => explode(' ', $m['full_name'])[0], $mates))) ?></p><?php endif; ?>
            <p class="muted small">Checked in <?= e(fmt_date($s['check_in'])) ?> · Owner <a href="tel:<?= e($s['contact_phone']) ?>"><?= e($s['contact_phone']) ?></a></p>

            <div class="rent-summary">
                <div><span class="muted small">Rent</span><b><?= money($s['rent_amount']) ?></b></div>
                <div><span class="muted small">Paid</span><b><?= money($paid) ?></b></div>
                <div><span class="muted small">Balance</span><b class="<?= $s['balance'] > 0 ? 'amount--owed' : 'amount--ok' ?>"><?= $s['balance'] > 0 ? money($s['balance']) : 'Paid' ?></b></div>
            </div>
            <div class="meter meter--lg"><span style="width: <?= $pct ?>%"></span></div>
            <p class="muted small"><?= $pct ?>% of your rent is paid. Pay the owner by MoMo or cash and they will send you a receipt.</p>

            <?php if ($payments): ?>
                <h3>Receipts</h3>
                <ul class="simple-list">
                    <?php foreach ($payments as $p): ?>
                        <li><b><?= money($p['amount']) ?></b><span class="muted small"><?= e(fmt_date($p['paid_on'])) ?> · <?= e(RENT_METHODS[$p['method']] ?? $p['method']) ?></span>
                            <a class="small" href="<?= e(url('owner/receipt.php?id=' . $p['id'])) ?>" target="_blank" rel="noopener"><?= e($p['receipt_no']) ?></a>
                            <a class="small" href="<?= e(url('owner/receipt.php?id=' . $p['id'] . '&download=1')) ?>" aria-label="Download receipt <?= e($p['receipt_no']) ?>">Download</a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div>
            <div class="card pad">
                <h2><?= icon('bell') ?>Notices</h2>
                <?php if (!$notices): ?><p class="muted">No notices from the owner yet.</p><?php endif; ?>
                <?php foreach ($notices as $n): ?>
                    <div class="notice notice--flat">
                        <div class="notice__head"><b><?= e($n['title']) ?></b><time class="muted small"><?= e(fmt_date($n['created_at'], 'j M')) ?></time></div>
                        <p class="small"><?= nl2br(e($n['body'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card pad">
                <h2>Report a problem</h2>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="resident_id" value="<?= (int) $s['id'] ?>">
                    <div class="field">
                        <label for="t<?= $s['id'] ?>">What is wrong?</label>
                        <input id="t<?= $s['id'] ?>" name="title" maxlength="120" required placeholder="e.g. Bulb in our room is dead">
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="c<?= $s['id'] ?>">Type</label>
                            <select id="c<?= $s['id'] ?>" name="category"><?php foreach (MAINTENANCE_CATEGORIES as $k => $label): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="field">
                            <label for="p<?= $s['id'] ?>">How urgent?</label>
                            <select id="p<?= $s['id'] ?>" name="priority"><?php foreach (PRIORITIES as $k => $label): ?><option value="<?= $k ?>"<?= selected('medium', $k) ?>><?= e($label) ?></option><?php endforeach; ?></select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="d<?= $s['id'] ?>">Details <span class="muted">(optional)</span></label>
                        <textarea id="d<?= $s['id'] ?>" name="description" rows="2"></textarea>
                    </div>
                    <button class="btn" type="submit">Send to owner</button>
                </form>
                <?php if ($repairs): ?>
                    <h3>My requests</h3>
                    <ul class="simple-list">
                        <?php foreach ($repairs as $m): ?>
                            <li><b><?= e($m['title']) ?></b><span class="muted small"><?= e(time_ago($m['created_at'])) ?></span><?= repair_badge($m['status']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

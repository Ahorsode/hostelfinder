<?php
// Hostel management: list of residents (who lives where, balances, check-out)
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hid = selected_hostel();

$status = in_array(input('status'), ['active', 'checked_out'], true) ? input('status') : 'active';
$search = input('q');
[$scope, $params] = hostel_scope('r.hostel_id', $hid);
$where = [$scope, 'r.status = ?'];
$params[] = $status;
if ($search !== '') {
    $where[] = '(r.full_name LIKE ? OR r.phone LIKE ? OR rm.room_number LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}

$list = rows('SELECT r.*, h.name AS hostel_name, t.name AS room_type_name, rm.room_number, ' . balance_sql() . ' AS balance
    FROM residents r JOIN hostels h ON h.id = r.hostel_id JOIN room_types t ON t.id = r.room_type_id
    LEFT JOIN rooms rm ON rm.id = r.room_id
    WHERE ' . implode(' AND ', $where) . ' ORDER BY h.name, rm.room_number IS NULL, rm.room_number, r.full_name', $params);

[$cs, $cp] = hostel_scope('r.hostel_id', $hid);
$counts = array_column(rows("SELECT r.status, COUNT(*) n FROM residents r WHERE $cs GROUP BY r.status", $cp), 'n', 'status');
$noRoom = count(array_filter($list, fn($r) => !$r['room_id']));

$page_title = 'Residents';
$nav = 'manage';
$manage_tab = 'residents';
$manage_title = 'Residents';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/manage_nav.php';
$base = $hid ? ['hostel' => $hid] : [];
?>
<section class="container">
    <div class="toolbar">
        <nav class="tabs" aria-label="Status">
            <a href="<?= e(url('owner/residents.php?' . http_build_query($base + ['status' => 'active']))) ?>"<?= $status === 'active' ? ' class="is-active"' : '' ?>>Living here <span class="count count--soft"><?= (int) ($counts['active'] ?? 0) ?></span></a>
            <a href="<?= e(url('owner/residents.php?' . http_build_query($base + ['status' => 'checked_out']))) ?>"<?= $status === 'checked_out' ? ' class="is-active"' : '' ?>>Checked out <span class="count count--soft"><?= (int) ($counts['checked_out'] ?? 0) ?></span></a>
        </nav>
        <div class="toolbar__right">
            <form method="get" class="inline-form">
                <?php if ($hid): ?><input type="hidden" name="hostel" value="<?= $hid ?>"><?php endif; ?>
                <input type="hidden" name="status" value="<?= e($status) ?>">
                <label class="sr-only" for="q">Search residents</label>
                <input id="q" name="q" value="<?= e($search) ?>" placeholder="Name, phone or room">
                <button class="btn btn--ghost btn--sm" type="submit"><?= icon('search') ?>Search</button>
            </form>
            <a class="btn btn--sm" href="<?= e(url('owner/resident_form.php' . ($hid ? '?hostel=' . $hid : ''))) ?>"><?= icon('plus') ?>Add resident</a>
        </div>
    </div>

    <?php if ($status === 'active' && $noRoom): ?>
        <div class="alert alert--warning"><?= $noRoom ?> resident<?= $noRoom === 1 ? ' has' : 's have' ?> no room number yet. Open them and choose a room.</div>
    <?php endif; ?>

    <?php if (!$list): ?>
        <div class="empty-state card">
            <p><?= $search !== '' ? 'No residents match your search.' : ($status === 'active' ? 'Nobody is checked in yet. Check in students from confirmed bookings, or add a walk-in resident.' : 'No past residents yet.') ?></p>
        </div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table residents-table">
                <thead><tr><th>Resident</th><th>Room</th><?php if (!$hid): ?><th>Hostel</th><?php endif; ?><th>Year</th><th>Rent</th><th>Balance</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list as $r): ?>
                    <tr>
                        <td data-label="Resident"><div><a href="<?= e(url('owner/resident.php?id=' . $r['id'])) ?>"><b><?= e($r['full_name']) ?></b></a>
                            <?= $r['student_id'] ? '<span class="tag-mini" title="Booked online with a student account">Online</span>' : '' ?>
                            <br><span class="muted small"><?= e($r['phone']) ?><?= $r['school'] ? ' · ' . e($r['school']) : '' ?></span></div></td>
                        <td data-label="Room"><div><?= $r['room_number'] ? '<b>' . e($r['room_number']) . '</b>' : '<span class="badge badge--pending">No room</span>' ?><br><span class="muted small"><?= e($r['room_type_name']) ?></span></div></td>
                        <?php if (!$hid): ?><td data-label="Hostel"><div><?= e($r['hostel_name']) ?></div></td><?php endif; ?>
                        <td data-label="Year"><div><?= e($r['academic_year']) ?><br><span class="muted small">In <?= e(fmt_date($r['check_in'])) ?><?= $r['check_out'] ? ' · out ' . e(fmt_date($r['check_out'])) : '' ?></span></div></td>
                        <td data-label="Rent"><div class="nowrap"><?= money($r['rent_amount']) ?></div></td>
                        <td data-label="Balance"><div><?= $r['balance'] > 0 ? '<span class="amount amount--owed">' . money($r['balance']) . '</span>' : '<span class="badge badge--confirmed">Paid</span>' ?></div></td>
                        <td class="t-right nowrap">
                            <a class="btn btn--ghost btn--sm" href="<?= e(url('owner/resident.php?id=' . $r['id'])) ?>">Open</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

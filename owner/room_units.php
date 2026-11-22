<?php
// Hostel management: room numbers and who sleeps where (bed occupancy board)
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hid = selected_hostel() ?: (int) (owner_hostels()[0]['id'] ?? 0);
if (!$hid) {
    flash('error', 'Add a hostel first.');
    redirect('owner/hostel_edit.php');
}
$_GET['hostel'] = $hid;   // so the switcher shows the hostel we are on
$hostel = owner_hostel_or_404($hid);
$types = rows('SELECT * FROM room_types WHERE hostel_id = ? ORDER BY price_per_year', [$hid]);
$typeIds = array_map('intval', array_column($types, 'id'));

if (is_post()) {
    csrf_check();
    $action = input('action');
    if ($action === 'add') {
        $typeId = (int) input('room_type_id');
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', input('prefix')));
        $from = (int) input('from');
        $to = input('to') === '' ? $from : (int) input('to');
        $beds = (int) input('beds');
        $floor = mb_substr(input('floor'), 0, 30);
        if (!in_array($typeId, $typeIds, true)) {
            flash('error', 'Choose a room type.');
        } elseif ($from < 0 || $to < $from || $to - $from > 99) {
            flash('error', 'Enter a number range of at most 100 rooms, e.g. 101 to 110.');
        } elseif ($beds < 1 || $beds > 12) {
            flash('error', 'Beds per room must be between 1 and 12.');
        } else {
            $added = 0;
            $skipped = [];
            for ($n = $from; $n <= $to; $n++) {
                $number = $prefix . $n;
                if (val('SELECT id FROM rooms WHERE hostel_id = ? AND room_number = ?', [$hid, $number])) {
                    $skipped[] = $number;
                    continue;
                }
                q('INSERT INTO rooms (hostel_id, room_type_id, room_number, floor, beds) VALUES (?, ?, ?, ?, ?)',
                    [$hid, $typeId, $number, $floor !== '' ? $floor : null, $beds]);
                $added++;
            }
            flash($added ? 'success' : 'error', $added . ' room' . ($added === 1 ? '' : 's') . ' added.' . ($skipped ? ' Already existed: ' . implode(', ', array_slice($skipped, 0, 10)) . '.' : ''));
        }
    } elseif ($action === 'delete') {
        $room = row('SELECT * FROM rooms WHERE id = ? AND hostel_id = ?', [(int) input('room_id'), $hid]);
        if ($room) {
            if (val("SELECT COUNT(*) FROM residents WHERE room_id = ? AND status = 'active'", [$room['id']])) {
                flash('error', 'Room ' . $room['room_number'] . ' has residents. Move them first.');
            } else {
                q('DELETE FROM rooms WHERE id = ?', [$room['id']]);
                flash('success', 'Room ' . $room['room_number'] . ' deleted.');
            }
        }
    }
    redirect('owner/room_units.php?hostel=' . $hid);
}

$rooms = rooms_with_occupancy($hid);
$people = [];
foreach (rows("SELECT id, room_id, full_name, " . balance_sql() . " AS balance FROM residents r WHERE r.hostel_id = ? AND r.status = 'active' AND r.room_id IS NOT NULL ORDER BY r.full_name", [$hid]) as $p) {
    $people[$p['room_id']][] = $p;
}
$unassigned = rows("SELECT r.id, r.full_name, t.name AS type_name FROM residents r JOIN room_types t ON t.id = r.room_type_id
    WHERE r.hostel_id = ? AND r.status = 'active' AND r.room_id IS NULL ORDER BY r.full_name", [$hid]);
$totalBeds = array_sum(array_column($rooms, 'beds'));
$usedBeds = array_sum(array_column($rooms, 'occupied'));

$page_title = 'Rooms & beds';
$nav = 'manage';
$manage_tab = 'rooms';
$manage_title = 'Rooms & beds';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/manage_nav.php';
?>
<section class="container">
    <p class="muted"><?= e($hostel['name']) ?>: <?= count($rooms) ?> rooms, <?= $usedBeds ?> of <?= $totalBeds ?> beds taken. Green = free bed. Click a name to open the resident.</p>

    <?php if ($unassigned): ?>
        <div class="alert alert--warning">
            Waiting for a room:
            <?php foreach ($unassigned as $i => $u): ?><?= $i ? ', ' : '' ?><a href="<?= e(url('owner/resident_form.php?id=' . $u['id'])) ?>"><?= e($u['full_name']) ?></a> (<?= e($u['type_name']) ?>)<?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!$rooms): ?>
        <div class="empty-state card"><p>No room numbers yet. Add your rooms below, for example A101 to A110.</p></div>
    <?php endif; ?>

    <?php foreach ($types as $t): $typeRooms = array_filter($rooms, fn($rm) => (int) $rm['room_type_id'] === (int) $t['id']); if (!$typeRooms) continue; ?>
        <h2 class="section-title"><?= e($t['name']) ?> <span class="muted small"><?= money($t['price_per_year']) ?>/year</span></h2>
        <div class="room-board">
            <?php foreach ($typeRooms as $rm): $list = $people[$rm['id']] ?? []; $full = count($list) >= (int) $rm['beds']; ?>
                <div class="room-tile card<?= $full ? ' is-full' : '' ?>">
                    <div class="room-tile__head">
                        <b><?= e($rm['room_number']) ?></b>
                        <span class="muted small"><?= count($list) ?>/<?= (int) $rm['beds'] ?><?= $rm['floor'] ? ' · ' . e($rm['floor']) : '' ?></span>
                    </div>
                    <ul class="beds">
                        <?php for ($b = 0; $b < (int) $rm['beds']; $b++): $p = $list[$b] ?? null; ?>
                            <li class="bed <?= $p ? 'bed--taken' : 'bed--free' ?>">
                                <?php if ($p): ?>
                                    <a href="<?= e(url('owner/resident.php?id=' . $p['id'])) ?>"><?= e($p['full_name']) ?></a><?= $p['balance'] > 0 ? ' <span class="dot-owed" title="Owes ' . e(money($p['balance'])) . '"></span>' : '' ?>
                                <?php else: ?>
                                    <a href="<?= e(url('owner/resident_form.php?hostel=' . $hid)) ?>">Free bed</a>
                                <?php endif; ?>
                            </li>
                        <?php endfor; ?>
                        <?php foreach (array_slice($list, (int) $rm['beds']) as $p): ?>
                            <li class="bed bed--over"><a href="<?= e(url('owner/resident.php?id=' . $p['id'])) ?>"><?= e($p['full_name']) ?></a> (extra)</li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (!$list): ?>
                        <form method="post" class="room-tile__del"><input type="hidden" name="confirm_question" value="Delete room <?= e($rm['room_number']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="room_id" value="<?= (int) $rm['id'] ?>">
                            <button class="link-btn link-btn--danger" type="submit">Delete room</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <form method="post" class="card form-card add-room" id="new">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <h2><?= icon('plus') ?>Add rooms</h2>
        <?php if (!$types): ?>
            <p class="muted">First add room types and prices on the <a href="<?= e(url('owner/rooms.php?hostel=' . $hid)) ?>">Rooms &amp; availability</a> page.</p>
        <?php else: ?>
            <p class="muted small">Add many rooms at once: prefix <b>A</b>, numbers <b>101</b> to <b>106</b> creates A101, A102 … A106.</p>
            <div class="field-row field-row--5">
                <div class="field">
                    <label for="room_type_id">Room type</label>
                    <select id="room_type_id" name="room_type_id">
                        <?php foreach ($types as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="prefix">Prefix <span class="muted">(optional)</span></label>
                    <input id="prefix" name="prefix" maxlength="8" placeholder="A">
                </div>
                <div class="field">
                    <label for="from">From number</label>
                    <input id="from" name="from" type="number" min="0" required placeholder="101">
                </div>
                <div class="field">
                    <label for="to">To number</label>
                    <input id="to" name="to" type="number" min="0" placeholder="106">
                </div>
                <div class="field">
                    <label for="beds">Beds per room</label>
                    <input id="beds" name="beds" type="number" min="1" max="12" value="2" required>
                </div>
            </div>
            <div class="field">
                <label for="floor">Floor / block <span class="muted">(optional)</span></label>
                <input id="floor" name="floor" maxlength="30" placeholder="e.g. Ground floor, Block B">
            </div>
            <button class="btn" type="submit">Add rooms</button>
        <?php endif; ?>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

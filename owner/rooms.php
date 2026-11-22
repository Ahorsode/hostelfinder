<?php
// Feature 9: owner manages room types, prices and availability
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hostelId = (int) input('hostel');
$h = owner_hostel_or_404($hostelId);
$errors = [];

/** Read and check one room from the form. Returns [data, error]. */
function room_from_post(): array
{
    $d = [
        'name'           => mb_substr(input('name'), 0, 80),
        'capacity'       => (int) input('capacity'),
        'price_per_year' => (int) input('price_per_year'),
        'total_beds'     => (int) input('total_beds'),
        'available_beds' => (int) input('available_beds'),
    ];
    if (!isset(ROOM_CAPACITIES[$d['capacity']])) return [$d, 'Choose how many students share the room.'];
    if ($d['name'] === '') $d['name'] = ROOM_CAPACITIES[$d['capacity']];
    if ($d['price_per_year'] < 100 || $d['price_per_year'] > 200000) return [$d, 'Enter a yearly price between GH₵ 100 and GH₵ 200,000.'];
    if ($d['total_beds'] < 1 || $d['total_beds'] > 2000) return [$d, 'Enter the total number of beds.'];
    if ($d['available_beds'] < 0 || $d['available_beds'] > $d['total_beds']) return [$d, 'Free beds must be between 0 and the total number of beds.'];
    return [$d, null];
}

if (is_post()) {
    csrf_check();
    $action = input('action');
    $roomId = (int) input('room_id');
    $room = $roomId ? row('SELECT * FROM room_types WHERE id = ? AND hostel_id = ?', [$roomId, $hostelId]) : null;

    if ($action === 'add' || ($action === 'save' && $room)) {
        [$d, $err] = room_from_post();
        if ($err) {
            flash('error', $err);
        } elseif ($action === 'add') {
            q('INSERT INTO room_types (hostel_id, name, capacity, price_per_year, total_beds, available_beds) VALUES (?, ?, ?, ?, ?, ?)',
                [$hostelId, $d['name'], $d['capacity'], $d['price_per_year'], $d['total_beds'], $d['available_beds']]);
            flash('success', 'Room type added.');
        } else {
            q('UPDATE room_types SET name = ?, capacity = ?, price_per_year = ?, total_beds = ?, available_beds = ? WHERE id = ?',
                [$d['name'], $d['capacity'], $d['price_per_year'], $d['total_beds'], $d['available_beds'], $roomId]);
            flash('success', 'Room "' . $d['name'] . '" updated.');
        }
    } elseif ($action === 'delete' && $room) {
        if (val('SELECT COUNT(*) FROM bookings WHERE room_type_id = ?', [$roomId]) || val('SELECT COUNT(*) FROM residents WHERE room_type_id = ?', [$roomId])) {
            flash('error', 'This room type has bookings or residents, so it cannot be deleted. Set free beds to 0 instead.');
        } else {
            q('DELETE FROM room_types WHERE id = ?', [$roomId]);
            flash('success', 'Room type deleted.');
        }
    }
    redirect('owner/rooms.php?hostel=' . $hostelId);
}

$rooms = rows('SELECT r.*, (SELECT COUNT(*) FROM bookings b WHERE b.room_type_id = r.id AND b.status IN (\'pending\',\'confirmed\')) AS active_bookings
    FROM room_types r WHERE r.hostel_id = ? ORDER BY r.price_per_year', [$hostelId]);

$page_title = 'Rooms - ' . $h['name'];
$nav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head">
    <nav class="crumbs"><a href="<?= e(url('owner/index.php')) ?>">Dashboard</a> / <?= e($h['name']) ?> / Rooms</nav>
    <h1>Rooms &amp; availability</h1>
    <p class="muted">Prices are per student for one academic year. Update "free beds" whenever students move in or out; confirmed bookings reduce it automatically.</p>
</section>

<section class="container">
    <div class="card table-wrap">
        <table class="table room-edit-table">
            <thead><tr><th>Room name</th><th>Sharing</th><th>Price / year (GH₵)</th><th>Total beds</th><th>Free beds</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rooms as $r): $f = 'room-' . $r['id']; ?>
                <tr>
                    <td data-label="Room name"><input form="<?= $f ?>" name="name" value="<?= e($r['name']) ?>" aria-label="Room name"></td>
                    <td data-label="Sharing">
                        <select form="<?= $f ?>" name="capacity" aria-label="Sharing">
                            <?php foreach (ROOM_CAPACITIES as $n => $label): ?><option value="<?= $n ?>"<?= selected($r['capacity'], $n) ?>><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                    </td>
                    <td data-label="Price"><input form="<?= $f ?>" name="price_per_year" type="number" min="100" value="<?= (int) $r['price_per_year'] ?>" aria-label="Price per year"></td>
                    <td data-label="Total beds"><input form="<?= $f ?>" name="total_beds" type="number" min="1" value="<?= (int) $r['total_beds'] ?>" aria-label="Total beds"></td>
                    <td data-label="Free beds"><input form="<?= $f ?>" name="available_beds" type="number" min="0" value="<?= (int) $r['available_beds'] ?>" aria-label="Free beds">
                        <?php if ($r['active_bookings']): ?><span class="muted small"><?= (int) $r['active_bookings'] ?> active booking<?= $r['active_bookings'] == 1 ? '' : 's' ?></span><?php endif; ?></td>
                    <td class="t-right nowrap">
                        <form id="<?= $f ?>" method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="room_id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn--sm" name="action" value="save" type="submit">Save</button>
                        </form>
                        <form method="post" class="inline"><input type="hidden" name="confirm_question" value="Delete this room type?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="room_id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn--danger-ghost btn--sm" name="action" value="delete" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rooms): ?>
                <tr><td colspan="6" class="muted">No rooms yet. Add your first room type below.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <form method="post" class="card form-card add-room">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <h2>Add a room type</h2>
        <div class="field-row field-row--5">
            <div class="field">
                <label for="n-capacity">Sharing</label>
                <select id="n-capacity" name="capacity">
                    <?php foreach (ROOM_CAPACITIES as $n => $label): ?><option value="<?= $n ?>"><?= e($label) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="n-name">Name <span class="muted">(optional)</span></label>
                <input id="n-name" name="name" placeholder="e.g. 2 in a room (self-contained)">
            </div>
            <div class="field">
                <label for="n-price">Price / year (GH₵)</label>
                <input id="n-price" name="price_per_year" type="number" min="100" step="50" required>
            </div>
            <div class="field">
                <label for="n-total">Total beds</label>
                <input id="n-total" name="total_beds" type="number" min="1" required>
            </div>
            <div class="field">
                <label for="n-free">Free beds</label>
                <input id="n-free" name="available_beds" type="number" min="0" required>
            </div>
        </div>
        <button class="btn" type="submit"><?= icon('plus') ?>Add room type</button>
    </form>

    <div class="form-actions">
        <a class="btn btn--ghost" href="<?= e(url('owner/index.php')) ?>">Back to dashboard</a>
        <a class="btn" href="<?= e(url('owner/photos.php?hostel=' . $hostelId)) ?>">Next: photos <?= icon('arrow') ?></a>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

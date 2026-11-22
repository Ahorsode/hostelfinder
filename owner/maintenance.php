<?php
// Hostel management: repairs and complaints (from residents or logged by the owner)
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hid = selected_hostel();
$back = 'owner/maintenance.php' . ($hid ? '?hostel=' . $hid : '');

if (is_post()) {
    csrf_check();
    $action = input('action');

    if ($action === 'add') {
        $hostelId = (int) input('hostel_id');
        $roomId = (int) input('room_id');
        $title = mb_substr(input('title'), 0, 120);
        $cat = input('category');
        $prio = input('priority');
        if (!in_array($hostelId, array_map('intval', array_column(owner_hostels(), 'id')), true)) {
            flash('error', 'Choose a hostel.');
        } elseif ($title === '' || !isset(MAINTENANCE_CATEGORIES[$cat]) || !isset(PRIORITIES[$prio])) {
            flash('error', 'Enter what is wrong, the type of problem and how urgent it is.');
        } else {
            if ($roomId && !val('SELECT id FROM rooms WHERE id = ? AND hostel_id = ?', [$roomId, $hostelId])) $roomId = 0;
            q('INSERT INTO maintenance_requests (hostel_id, room_id, category, title, description, priority) VALUES (?, ?, ?, ?, ?, ?)',
                [$hostelId, $roomId ?: null, $cat, $title, mb_substr(input('description'), 0, 2000) ?: null, $prio]);
            flash('success', 'Repair logged.');
        }
    } elseif ($action === 'update') {
        $m = row('SELECT m.*, h.name AS hostel_name, r.student_id FROM maintenance_requests m JOIN hostels h ON h.id = m.hostel_id
            LEFT JOIN residents r ON r.id = m.resident_id WHERE m.id = ? AND h.owner_id = ?', [(int) input('request_id'), $me['id']]);
        $status = input('status');
        if ($m && in_array($status, ['open', 'in_progress', 'resolved'], true)) {
            $cost = input('cost') === '' ? null : max(0, (int) input('cost'));
            q('UPDATE maintenance_requests SET status = ?, cost = ?, resolved_at = ? WHERE id = ?',
                [$status, $cost, $status === 'resolved' ? ($m['resolved_at'] ?: date('Y-m-d H:i:s')) : null, $m['id']]);
            // Put the repair cost in the expenses so it shows in the profit report
            if ($status === 'resolved' && $cost && input('add_expense') && $m['status'] !== 'resolved') {
                q('INSERT INTO expenses (hostel_id, category, description, amount, spent_on) VALUES (?, ?, ?, ?, ?)',
                    [$m['hostel_id'], 'repairs', mb_substr('Repair: ' . $m['title'], 0, 200), $cost, date('Y-m-d')]);
            }
            if ($m['student_id'] && $status !== $m['status']) {
                $word = ['open' => 'reopened', 'in_progress' => 'being worked on', 'resolved' => 'fixed'][$status];
                notify((int) $m['student_id'], "Your repair request \"{$m['title']}\" at {$m['hostel_name']} is {$word}.", 'my-hostel.php');
            }
            flash('success', 'Repair updated.');
        }
    }
    redirect($back);
}

$filter = in_array(input('status'), ['open', 'in_progress', 'resolved', 'all'], true) ? input('status') : 'todo';
[$scope, $params] = hostel_scope('m.hostel_id', $hid);
$where = $scope;
if ($filter === 'todo') {
    $where .= " AND m.status <> 'resolved'";
} elseif ($filter !== 'all') {
    $where .= ' AND m.status = ?';
    $params[] = $filter;
}
$list = rows("SELECT m.*, h.name AS hostel_name, rm.room_number, r.full_name AS resident_name, r.id AS rid
    FROM maintenance_requests m JOIN hostels h ON h.id = m.hostel_id
    LEFT JOIN rooms rm ON rm.id = m.room_id LEFT JOIN residents r ON r.id = m.resident_id
    WHERE $where ORDER BY m.status = 'resolved', FIELD(m.priority, 'urgent', 'high', 'medium', 'low'), m.created_at DESC LIMIT 200", $params);

[$cs, $cp] = hostel_scope('m.hostel_id', $hid);
$counts = array_column(rows("SELECT m.status, COUNT(*) n FROM maintenance_requests m WHERE $cs GROUP BY m.status", $cp), 'n', 'status');
$spent = (int) val("SELECT COALESCE(SUM(m.cost), 0) FROM maintenance_requests m WHERE $cs AND m.status = 'resolved' AND m.resolved_at >= ?", array_merge($cp, [date('Y-01-01')]));
$roomOptions = rows('SELECT rm.id, rm.room_number, rm.hostel_id, h.name AS hostel_name FROM rooms rm JOIN hostels h ON h.id = rm.hostel_id WHERE h.owner_id = ? ORDER BY rm.room_number', [$me['id']]);

$page_title = 'Maintenance';
$nav = 'manage';
$manage_tab = 'maintenance';
$manage_title = 'Maintenance & repairs';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/manage_nav.php';
$hq = $hid ? ['hostel' => $hid] : [];
$tabs = ['todo' => ['To do', ($counts['open'] ?? 0) + ($counts['in_progress'] ?? 0)], 'open' => ['New', $counts['open'] ?? 0], 'in_progress' => ['In progress', $counts['in_progress'] ?? 0], 'resolved' => ['Fixed', $counts['resolved'] ?? 0], 'all' => ['All', array_sum($counts)]];
?>
<section class="container">
    <div class="toolbar">
        <nav class="tabs" aria-label="Status">
            <?php foreach ($tabs as $k => [$label, $n]): ?>
                <a href="<?= e(url('owner/maintenance.php?' . http_build_query($hq + ['status' => $k]))) ?>"<?= $filter === $k ? ' class="is-active"' : '' ?>><?= e($label) ?> <span class="count count--soft"><?= (int) $n ?></span></a>
            <?php endforeach; ?>
        </nav>
        <span class="muted small">Repair costs this year: <b><?= money($spent) ?></b></span>
    </div>

    <?php if (!$list): ?>
        <div class="empty-state card"><p>Nothing here. Residents can report problems from their <b>My hostel</b> page.</p></div>
    <?php else: ?>
        <div class="ticket-list">
            <?php foreach ($list as $m): ?>
                <article class="ticket card ticket--<?= e($m['priority']) ?>">
                    <div class="ticket__main">
                        <div class="ticket__top">
                            <span class="priority priority--<?= e($m['priority']) ?>"><?= e(PRIORITIES[$m['priority']]) ?></span>
                            <span class="muted small"><?= e(MAINTENANCE_CATEGORIES[$m['category']]) ?></span>
                            <?= repair_badge($m['status']) ?>
                        </div>
                        <h3><?= e($m['title']) ?></h3>
                        <?php if ($m['description']): ?><p class="small"><?= nl2br(e($m['description'])) ?></p><?php endif; ?>
                        <p class="muted small">
                            <?= e($m['hostel_name']) ?><?= $m['room_number'] ? ' · Room ' . e($m['room_number']) : '' ?>
                            · <?= $m['resident_name'] ? 'Reported by <a href="' . e(url('owner/resident.php?id=' . $m['rid'])) . '">' . e($m['resident_name']) . '</a>' : 'Logged by you' ?>
                            · <?= e(time_ago($m['created_at'])) ?>
                            <?= $m['resolved_at'] ? ' · fixed ' . e(fmt_date($m['resolved_at'])) : '' ?>
                        </p>
                    </div>
                    <form method="post" class="ticket__form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="request_id" value="<?= (int) $m['id'] ?>">
                        <label class="sr-only" for="st<?= $m['id'] ?>">Status</label>
                        <select id="st<?= $m['id'] ?>" name="status">
                            <option value="open"<?= selected($m['status'], 'open') ?>>New</option>
                            <option value="in_progress"<?= selected($m['status'], 'in_progress') ?>>In progress</option>
                            <option value="resolved"<?= selected($m['status'], 'resolved') ?>>Fixed</option>
                        </select>
                        <label class="sr-only" for="cost<?= $m['id'] ?>">Cost</label>
                        <input id="cost<?= $m['id'] ?>" name="cost" type="number" min="0" value="<?= $m['cost'] !== null ? (int) $m['cost'] : '' ?>" placeholder="Cost GH₵">
                        <?php if ($m['status'] !== 'resolved'): ?>
                            <label class="check small"><input type="checkbox" name="add_expense" value="1" checked> Add cost to expenses</label>
                        <?php endif; ?>
                        <button class="btn btn--sm" type="submit">Update</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="card form-card add-room" id="new">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <h2><?= icon('plus') ?>Log a repair</h2>
        <div class="field-row">
            <div class="field">
                <label for="m-hostel">Hostel</label>
                <select id="m-hostel" name="hostel_id">
                    <?php foreach (owner_hostels() as $oh): ?><option value="<?= (int) $oh['id'] ?>"<?= selected($hid, $oh['id']) ?>><?= e($oh['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="m-room">Room <span class="muted">(optional)</span></label>
                <select id="m-room" name="room_id">
                    <option value="">Common area / whole hostel</option>
                    <?php foreach ($roomOptions as $ro): if ($hid && (int) $ro['hostel_id'] !== $hid) continue; ?>
                        <option value="<?= (int) $ro['id'] ?>"><?= $hid ? '' : e($ro['hostel_name']) . ' · ' ?><?= e($ro['room_number']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="hint">The room must be in the hostel you chose.</p>
            </div>
        </div>
        <div class="field">
            <label for="m-title">What is wrong?</label>
            <input id="m-title" name="title" maxlength="120" required placeholder="e.g. Kitchen tap leaking">
        </div>
        <div class="field-row">
            <div class="field">
                <label for="m-cat">Type</label>
                <select id="m-cat" name="category"><?php foreach (MAINTENANCE_CATEGORIES as $k => $label): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?></select>
            </div>
            <div class="field">
                <label for="m-prio">Priority</label>
                <select id="m-prio" name="priority"><?php foreach (PRIORITIES as $k => $label): ?><option value="<?= $k ?>"<?= selected('medium', $k) ?>><?= e($label) ?></option><?php endforeach; ?></select>
            </div>
        </div>
        <div class="field">
            <label for="m-desc">Details <span class="muted">(optional)</span></label>
            <textarea id="m-desc" name="description" rows="2"></textarea>
        </div>
        <button class="btn" type="submit">Save repair</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

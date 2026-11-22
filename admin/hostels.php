<?php
// Feature 11: admin verifies every hostel before it goes live (stops fake listings and scams)
require __DIR__ . '/../includes/functions.php';

require_login('admin');

if (is_post()) {
    csrf_check();
    $h = row('SELECT * FROM hostels WHERE id = ?', [(int) input('id')]);
    $action = input('action');
    $note = mb_substr(input('note'), 0, 255);

    if ($h) {
        if ($action === 'verify') {
            q("UPDATE hostels SET status = 'verified', admin_note = NULL, verified_at = NOW() WHERE id = ?", [$h['id']]);
            notify((int) $h['owner_id'], "Good news! {$h['name']} has been verified and is now visible to students.", 'hostel.php?id=' . $h['id'], ['app', 'sms', 'email']);
            flash('success', $h['name'] . ' is verified and now live.');
        } elseif (in_array($action, ['reject', 'suspend'], true)) {
            if ($note === '') {
                flash('error', 'Write a short reason so the owner knows what to fix.');
                redirect('admin/hostels.php?id=' . $h['id']);
            }
            $status = $action === 'reject' ? 'rejected' : 'suspended';
            q('UPDATE hostels SET status = ?, admin_note = ? WHERE id = ?', [$status, $note, $h['id']]);
            notify((int) $h['owner_id'], "{$h['name']} was {$status}. Reason: {$note}", 'owner/index.php', ['app', 'sms', 'email']);
            flash('info', $h['name'] . ' was ' . $status . '.');
        }
    }
    redirect('admin/hostels.php?status=pending');
}

// ----- Review one hostel -----
if (input('id') !== '') {
    $h = row('SELECT h.*, c.name AS campus_name, c.short_name AS campus_short, u.full_name AS owner_name, u.email AS owner_email,
            u.phone AS owner_phone, u.created_at AS owner_since
        FROM hostels h JOIN campuses c ON c.id = h.campus_id JOIN users u ON u.id = h.owner_id WHERE h.id = ?', [(int) input('id')]);
    if (!$h) abort(404, 'Hostel not found.');
    $photos = rows("SELECT * FROM hostel_images WHERE hostel_id = ? AND kind = 'photo' ORDER BY id", [$h['id']]);
    $rooms = rows('SELECT * FROM room_types WHERE hostel_id = ? ORDER BY price_per_year', [$h['id']]);
    $amen = hostel_amenities((int) $h['id']);
    $ownerHostels = (int) val("SELECT COUNT(*) FROM hostels WHERE owner_id = ? AND status = 'verified'", [$h['owner_id']]);
    $samePlace = rows('SELECT id, name, status FROM hostels WHERE id <> ? AND (digital_address = ? OR (ABS(latitude - ?) < 0.0003 AND ABS(longitude - ?) < 0.0003))',
        [$h['id'], $h['digital_address'], $h['latitude'], $h['longitude']]);

    $page_title = 'Review ' . $h['name'];
    $nav = 'admin-hostels';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="container page-head page-head--row">
        <div>
            <nav class="crumbs"><a href="<?= e(url('admin/hostels.php')) ?>">Hostels</a> / <?= e($h['name']) ?></nav>
            <h1><?= e($h['name']) ?> <?= status_badge($h['status'], 'hostel') ?></h1>
            <p class="muted"><?= e($h['area']) ?>, <?= e($h['address']) ?> · near <?= e($h['campus_name']) ?></p>
        </div>
        <a class="btn btn--ghost" href="<?= e(url('hostel.php?id=' . $h['id'])) ?>" target="_blank" rel="noopener"><?= icon('eye') ?>Preview page</a>
    </section>

    <section class="container two-col two-col--wide-left">
        <div>
            <div class="card pad">
                <h2>Verification checklist</h2>
                <ul class="checklist">
                    <li class="<?= count(array_filter($photos, fn($p) => $p['kind'] === 'photo')) >= 3 ? 'ok' : 'warn' ?>">At least 3 real photos (<?= count($photos) ?> uploaded)</li>
                    <li class="<?= $rooms ? 'ok' : 'warn' ?>">Room types and prices added (<?= count($rooms) ?>)</li>
                    <li class="<?= $samePlace ? 'warn' : 'ok' ?>">No other listing at the same address<?php foreach ($samePlace as $sp): ?> - <a href="<?= e(url('admin/hostels.php?id=' . $sp['id'])) ?>"><?= e($sp['name']) ?> (<?= e($sp['status']) ?>)</a><?php endforeach; ?></li>
                    <li class="info">Call the owner on <a href="tel:<?= e($h['owner_phone']) ?>"><?= e($h['owner_phone']) ?></a> and confirm they own or manage the building</li>
                    <li class="info">Check GhanaPost GPS <b><?= e($h['digital_address']) ?></b> matches the map pin below (<?= e(distance_label($h['distance_km'])) ?> from <?= e($h['campus_short']) ?>)</li>
                    <li class="info">If possible, visit the hostel or ask a campus rep to confirm the photos</li>
                </ul>
            </div>

            <div class="card pad">
                <h2>Photos</h2>
                <div class="photo-grid photo-grid--sm">
                    <?php foreach ($photos as $p): ?>
                        <figure class="photo-tile"><img src="<?= e(img_url($p['file_path'])) ?>" alt=""><figcaption class="small"><?= e($p['caption'] ?: '') ?></figcaption></figure>
                    <?php endforeach; ?>
                    <?php if (!$photos): ?><p class="muted">No photos uploaded.</p><?php endif; ?>
                </div>
            </div>

            <div class="card pad">
                <h2>Description &amp; rooms</h2>
                <p><?= nl2br(e($h['description'])) ?></p>
                <p class="small"><b>Amenities:</b> <?= e(implode(', ', array_map(fn($a) => AMENITIES[$a] ?? $a, $amen)) ?: 'none') ?></p>
                <ul class="small">
                    <?php foreach ($rooms as $r): ?><li><?= e($r['name']) ?>: <?= money($r['price_per_year']) ?>/year, <?= (int) $r['available_beds'] ?> of <?= (int) $r['total_beds'] ?> beds free</li><?php endforeach; ?>
                </ul>
            </div>

            <div class="map-frame"><iframe src="<?= e(google_map_embed($h['latitude'], $h['longitude'])) ?>" title="Map" loading="lazy"></iframe></div>
        </div>

        <aside>
            <div class="card pad">
                <h2>Owner</h2>
                <p><b><?= e($h['owner_name']) ?></b><br>
                    <a href="mailto:<?= e($h['owner_email']) ?>"><?= e($h['owner_email']) ?></a><br>
                    <a href="tel:<?= e($h['owner_phone']) ?>"><?= e($h['owner_phone']) ?></a></p>
                <p class="muted small">Member since <?= e(fmt_date($h['owner_since'])) ?> · <?= $ownerHostels ?> verified hostel<?= $ownerHostels === 1 ? '' : 's' ?></p>
                <p class="muted small">Hostel contact: <?= e($h['contact_phone']) ?></p>
            </div>

            <div class="card pad">
                <h2>Decision</h2>
                <?php if ($h['admin_note']): ?><p class="alert alert--warning small">Last note: <?= e($h['admin_note']) ?></p><?php endif; ?>
                <?php if ($h['status'] !== 'verified'): ?>
                    <form method="post">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                        <button class="btn btn--block" name="action" value="verify" type="submit"><?= icon('shield') ?>Verify and publish</button>
                    </form>
                <?php endif; ?>
                <form method="post" class="decision-form">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                    <div class="field">
                        <label for="note">Reason (sent to the owner)</label>
                        <textarea id="note" name="note" rows="3" maxlength="255" placeholder="e.g. Photos do not match the building at the GPS address."></textarea>
                    </div>
                    <?php if ($h['status'] === 'verified'): ?>
                        <button class="btn btn--danger-ghost btn--block" name="action" value="suspend" type="submit">Suspend listing</button>
                    <?php else: ?>
                        <button class="btn btn--danger-ghost btn--block" name="action" value="reject" type="submit">Reject</button>
                    <?php endif; ?>
                </form>
            </div>
        </aside>
    </section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// ----- List -----
$statuses = ['pending' => 'Waiting', 'verified' => 'Verified', 'rejected' => 'Rejected', 'suspended' => 'Suspended', '' => 'All'];
$status = input('status', 'pending');
if (!isset($statuses[$status])) $status = 'pending';

$list = rows('SELECT h.*, c.short_name AS campus_short, u.full_name AS owner_name,
        (SELECT COUNT(*) FROM hostel_images i WHERE i.hostel_id = h.id) AS photos
    FROM hostels h JOIN campuses c ON c.id = h.campus_id JOIN users u ON u.id = h.owner_id'
    . ($status !== '' ? ' WHERE h.status = ?' : '') . ' ORDER BY h.updated_at DESC', $status !== '' ? [$status] : []);
$counts = array_column(rows('SELECT status, COUNT(*) n FROM hostels GROUP BY status'), 'n', 'status');

$page_title = 'Verify hostels';
$nav = 'admin-hostels';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head">
    <h1>Hostels</h1>
    <p class="muted">Students only see hostels you have verified.</p>
</section>
<section class="container">
    <nav class="tabs" aria-label="Filter by status">
        <?php foreach ($statuses as $key => $label): ?>
            <a href="<?= e(url('admin/hostels.php?status=' . $key)) ?>"<?= $status === $key ? ' class="is-active"' : '' ?>><?= e($label) ?> <span class="count count--soft"><?= $key === '' ? array_sum($counts) : (int) ($counts[$key] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <?php if (!$list): ?>
        <div class="empty-state card"><p>No hostels here.</p></div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th>Hostel</th><th>Owner</th><th>Campus</th><th>Photos</th><th>Status</th><th>Updated</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($list as $h): ?>
                    <tr>
                        <td><b><?= e($h['name']) ?></b><br><span class="muted small"><?= e($h['area']) ?> · <?= e($h['digital_address']) ?></span></td>
                        <td><?= e($h['owner_name']) ?></td>
                        <td><?= e($h['campus_short']) ?></td>
                        <td><?= (int) $h['photos'] ?></td>
                        <td><?= status_badge($h['status'], 'hostel') ?></td>
                        <td class="small"><?= e(time_ago($h['updated_at'])) ?></td>
                        <td class="t-right"><a class="btn btn--sm<?= $h['status'] === 'pending' ? '' : ' btn--ghost' ?>" href="<?= e(url('admin/hostels.php?id=' . $h['id'])) ?>"><?= $h['status'] === 'pending' ? 'Review' : 'Open' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

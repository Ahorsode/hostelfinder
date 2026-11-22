<?php
// Feature 9: hostel owner dashboard
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$uid = (int) $me['id'];

$hostels = rows('SELECT ' . hostel_summary_columns() . ',
        (SELECT COUNT(*) FROM hostel_images i WHERE i.hostel_id = h.id) AS photo_count,
        (SELECT COUNT(*) FROM room_types r WHERE r.hostel_id = h.id) AS room_count
    FROM hostels h JOIN campuses c ON c.id = h.campus_id
    WHERE h.owner_id = ? ORDER BY h.created_at DESC', [$uid]);

$stats = [
    'pending'  => (int) val("SELECT COUNT(*) FROM bookings b JOIN hostels h ON h.id = b.hostel_id WHERE h.owner_id = ? AND b.status = 'pending'", [$uid]),
    'confirmed'=> (int) val("SELECT COUNT(*) FROM bookings b JOIN hostels h ON h.id = b.hostel_id WHERE h.owner_id = ? AND b.status = 'confirmed' AND b.move_in_date >= ?", [$uid, date('Y-m-d')]),
    'views'    => (int) val('SELECT COALESCE(SUM(v.views), 0) FROM hostel_views v JOIN hostels h ON h.id = v.hostel_id WHERE h.owner_id = ? AND v.view_date >= ?', [$uid, date('Y-m-d', strtotime('-29 days'))]),
    'messages' => unread_messages($uid),
];

$recent = rows("SELECT b.*, h.name AS hostel_name, r.name AS room_name, u.full_name AS student_name
    FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN room_types r ON r.id = b.room_type_id JOIN users u ON u.id = b.student_id
    WHERE h.owner_id = ? AND b.status <> 'awaiting_payment' ORDER BY b.created_at DESC LIMIT 5", [$uid]);

$page_title = 'Owner dashboard';
$nav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head page-head--row">
    <div>
        <h1>Hello, <?= e(explode(' ', $me['full_name'])[0]) ?></h1>
        <p class="muted">Manage your hostels, rooms and bookings.</p>
    </div>
    <div class="quick-actions quick-actions--tight">
        <a class="btn btn--ghost" href="<?= e(url('owner/manage.php')) ?>"><?= icon('columns') ?>Hostel management</a>
        <a class="btn" href="<?= e(url('owner/hostel_edit.php')) ?>"><?= icon('plus') ?>Add a hostel</a>
    </div>
</section>

<section class="container">
    <div class="stat-grid">
        <a class="stat card" href="<?= e(url('owner/bookings.php?status=pending')) ?>"><span>Bookings to confirm</span><b><?= $stats['pending'] ?></b></a>
        <a class="stat card" href="<?= e(url('owner/bookings.php?status=confirmed')) ?>"><span>Upcoming move-ins</span><b><?= $stats['confirmed'] ?></b></a>
        <a class="stat card" href="<?= e(url('owner/analytics.php')) ?>"><span>Page views (30 days)</span><b><?= number_format($stats['views']) ?></b></a>
        <a class="stat card" href="<?= e(url('messages.php')) ?>"><span>Unread messages</span><b><?= $stats['messages'] ?></b></a>
    </div>

    <h2 class="section-title">My hostels</h2>
    <?php if (!$hostels): ?>
        <div class="empty-state card">
            <h2>List your first hostel</h2>
            <p>Add the details, rooms and photos. Our team verifies every hostel before students can see it.</p>
            <a class="btn" href="<?= e(url('owner/hostel_edit.php')) ?>">Add a hostel</a>
        </div>
    <?php endif; ?>
    <div class="owner-hostels">
        <?php foreach ($hostels as $h): ?>
            <article class="owner-hostel card">
                <img src="<?= e(img_url($h['cover'])) ?>" alt="">
                <div class="owner-hostel__body">
                    <div class="owner-hostel__top">
                        <h3><?= e($h['name']) ?></h3>
                        <?= status_badge($h['status'], 'hostel') ?>
                    </div>
                    <p class="muted small"><?= e($h['area']) ?> · <?= e($h['campus_short']) ?> · <?= (int) $h['room_count'] ?> room types · <?= (int) $h['beds_left'] ?> free beds · <?= (int) $h['photo_count'] ?> photos</p>
                    <?php if ($h['status'] === 'rejected' || $h['status'] === 'suspended'): ?>
                        <p class="alert alert--error small">Admin note: <?= e($h['admin_note'] ?: 'No reason given.') ?> Update the details and save to send it for review again.</p>
                    <?php elseif ($h['status'] === 'pending'): ?>
                        <p class="alert alert--warning small">Waiting for verification. Add rooms and photos so the admin can approve it faster.</p>
                    <?php endif; ?>
                    <div class="owner-hostel__actions">
                        <a class="btn btn--sm" href="<?= e(url('owner/hostel_edit.php?id=' . $h['id'])) ?>">Edit details</a>
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('owner/rooms.php?hostel=' . $h['id'])) ?>"><?= icon('bed') ?>Rooms &amp; availability</a>
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('owner/photos.php?hostel=' . $h['id'])) ?>"><?= icon('camera') ?>Photos</a>
                        <a class="btn btn--ghost btn--sm" href="<?= e(url('hostel.php?id=' . $h['id'])) ?>"><?= icon('eye') ?>View</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($recent): ?>
        <div class="section-head">
            <h2 class="section-title">Latest bookings</h2>
            <a href="<?= e(url('owner/bookings.php')) ?>">All bookings <?= icon('arrow') ?></a>
        </div>
        <div class="table-wrap card">
            <table class="table">
                <thead><tr><th>Ref</th><th>Student</th><th>Hostel / room</th><th>Move-in</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $b): ?>
                    <tr>
                        <td><?= e($b['reference']) ?></td>
                        <td><?= e($b['student_name']) ?></td>
                        <td><?= e($b['hostel_name']) ?><br><span class="muted small"><?= e($b['room_name']) ?></span></td>
                        <td><?= e(fmt_date($b['move_in_date'])) ?></td>
                        <td><?= status_badge($b['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

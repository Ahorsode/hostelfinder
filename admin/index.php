<?php
// Admin overview
require __DIR__ . '/../includes/functions.php';

require_login('admin');

$s = [
    'students' => (int) val("SELECT COUNT(*) FROM users WHERE role = 'student'"),
    'owners'   => (int) val("SELECT COUNT(*) FROM users WHERE role = 'owner'"),
    'verified' => (int) val("SELECT COUNT(*) FROM hostels WHERE status = 'verified'"),
    'pending'  => (int) val("SELECT COUNT(*) FROM hostels WHERE status = 'pending'"),
    'bookings' => (int) val("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','confirmed')"),
    'fees'     => (int) val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'successful'"),
];

$queue = rows("SELECT h.*, c.short_name AS campus_short, u.full_name AS owner_name,
        (SELECT COUNT(*) FROM hostel_images i WHERE i.hostel_id = h.id) AS photos,
        (SELECT COUNT(*) FROM room_types r WHERE r.hostel_id = h.id) AS rooms
    FROM hostels h JOIN campuses c ON c.id = h.campus_id JOIN users u ON u.id = h.owner_id
    WHERE h.status = 'pending' ORDER BY h.updated_at");

$latest = rows("SELECT b.reference, b.status, b.commitment_fee, b.created_at, h.name AS hostel_name, u.full_name AS student_name
    FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN users u ON u.id = b.student_id
    ORDER BY b.created_at DESC LIMIT 6");

$page_title = 'Admin';
$nav = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head">
    <h1>Admin overview</h1>
    <p class="muted">Verify hostels, look after users and watch notifications.</p>
</section>

<section class="container">
    <div class="stat-grid">
        <a class="stat card<?= $s['pending'] ? ' stat--alert' : '' ?>" href="<?= e(url('admin/hostels.php?status=pending')) ?>"><span>Hostels waiting for verification</span><b><?= $s['pending'] ?></b></a>
        <a class="stat card" href="<?= e(url('admin/hostels.php?status=verified')) ?>"><span>Verified hostels</span><b><?= $s['verified'] ?></b></a>
        <a class="stat card" href="<?= e(url('admin/users.php?role=student')) ?>"><span>Students</span><b><?= $s['students'] ?></b></a>
        <a class="stat card" href="<?= e(url('admin/users.php?role=owner')) ?>"><span>Hostel owners</span><b><?= $s['owners'] ?></b></a>
        <div class="stat card"><span>Active bookings</span><b><?= $s['bookings'] ?></b></div>
        <div class="stat card"><span>Fees processed (all time)</span><b><?= money($s['fees']) ?></b></div>
    </div>

    <h2 class="section-title">Verification queue</h2>
    <?php if (!$queue): ?>
        <div class="empty-state card"><?= icon('shield') ?><p>All caught up. No hostels are waiting.</p></div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="table">
                <thead><tr><th>Hostel</th><th>Owner</th><th>Campus</th><th>Checklist</th><th>Submitted</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($queue as $h): ?>
                    <tr>
                        <td><b><?= e($h['name']) ?></b><br><span class="muted small"><?= e($h['area']) ?> · <?= e($h['digital_address']) ?></span></td>
                        <td><?= e($h['owner_name']) ?></td>
                        <td><?= e($h['campus_short']) ?></td>
                        <td class="small"><?= (int) $h['photos'] ?> photos · <?= (int) $h['rooms'] ?> room types</td>
                        <td class="small"><?= e(time_ago($h['updated_at'])) ?></td>
                        <td class="t-right"><a class="btn btn--sm" href="<?= e(url('admin/hostels.php?id=' . $h['id'])) ?>">Review</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2 class="section-title">Latest bookings</h2>
    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th>Ref</th><th>Student</th><th>Hostel</th><th>Fee</th><th>Status</th><th>When</th></tr></thead>
            <tbody>
            <?php foreach ($latest as $b): ?>
                <tr>
                    <td><?= e($b['reference']) ?></td>
                    <td><?= e($b['student_name']) ?></td>
                    <td><?= e($b['hostel_name']) ?></td>
                    <td><?= money($b['commitment_fee']) ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                    <td class="small"><?= e(time_ago($b['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

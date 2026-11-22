<?php
// Feature 14: reports and analytics for hostel owners (views, bookings, popular rooms, income)
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$uid = (int) $me['id'];
$days = in_array((int) input('days'), [7, 30, 90], true) ? (int) input('days') : 30;
$since = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

// Views per day for the chart
$viewRows = rows('SELECT v.view_date, SUM(v.views) AS views FROM hostel_views v JOIN hostels h ON h.id = v.hostel_id
    WHERE h.owner_id = ? AND v.view_date >= ? GROUP BY v.view_date', [$uid, $since]);
$byDay = array_column($viewRows, 'views', 'view_date');
$chart = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart[$d] = (int) ($byDay[$d] ?? 0);
}
$maxViews = max(1, max($chart));
$totalViews = array_sum($chart);

// Bookings made in the period (paid ones only)
$paidBookings = (int) val("SELECT COUNT(*) FROM bookings b JOIN hostels h ON h.id = b.hostel_id
    WHERE h.owner_id = ? AND b.status IN ('pending','confirmed','cancelled') AND b.created_at >= ?", [$uid, $since]);
$income = (int) val("SELECT COALESCE(SUM(p.amount), 0) FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN hostels h ON h.id = b.hostel_id
    WHERE h.owner_id = ? AND p.status = 'successful' AND b.status <> 'cancelled' AND p.created_at >= ?", [$uid, $since]);
$conversion = $totalViews ? round($paidBookings / $totalViews * 100, 1) : 0;
$avgRating = val('SELECT ROUND(AVG(v.rating), 1) FROM reviews v JOIN hostels h ON h.id = v.hostel_id WHERE h.owner_id = ?', [$uid]);

// Per hostel
$perHostel = rows("SELECT h.id, h.name, h.status,
        (SELECT COALESCE(SUM(v.views), 0) FROM hostel_views v WHERE v.hostel_id = h.id AND v.view_date >= ?) AS views,
        (SELECT COUNT(*) FROM bookings b WHERE b.hostel_id = h.id AND b.status IN ('pending','confirmed','cancelled') AND b.created_at >= ?) AS bookings,
        (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.hostel_id = h.id) AS rating,
        (SELECT COALESCE(SUM(t.total_beds), 0) FROM room_types t WHERE t.hostel_id = h.id) AS beds,
        (SELECT COALESCE(SUM(t.total_beds - t.available_beds), 0) FROM room_types t WHERE t.hostel_id = h.id) AS taken
    FROM hostels h WHERE h.owner_id = ? ORDER BY views DESC", [$since, $since, $uid]);

// Most popular rooms (all-time bookings that were paid)
$popular = rows("SELECT r.name, r.price_per_year, r.total_beds, r.available_beds, h.name AS hostel_name,
        COUNT(b.id) AS bookings
    FROM room_types r JOIN hostels h ON h.id = r.hostel_id
    LEFT JOIN bookings b ON b.room_type_id = r.id AND b.status IN ('pending','confirmed')
    WHERE h.owner_id = ? GROUP BY r.id, r.name, r.price_per_year, r.total_beds, r.available_beds, h.name
    ORDER BY bookings DESC, (r.total_beds - r.available_beds) / r.total_beds DESC LIMIT 8", [$uid]);
$maxPopular = max(1, max(array_merge([0], array_map('intval', array_column($popular, 'bookings')))));

$page_title = 'Analytics';
$nav = 'analytics';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head page-head--row">
    <div>
        <h1>Reports &amp; analytics</h1>
        <p class="muted">How students find and book your hostels.</p>
    </div>
    <nav class="tabs" aria-label="Period">
        <?php foreach ([7, 30, 90] as $d): ?>
            <a href="<?= e(url('owner/analytics.php?days=' . $d)) ?>"<?= $d === $days ? ' class="is-active"' : '' ?>>Last <?= $d ?> days</a>
        <?php endforeach; ?>
    </nav>
</section>

<section class="container">
    <div class="stat-grid">
        <div class="stat card"><span>Page views</span><b><?= number_format($totalViews) ?></b></div>
        <div class="stat card"><span>Paid bookings</span><b><?= $paidBookings ?></b></div>
        <div class="stat card"><span>Views that became bookings</span><b><?= $conversion ?>%</b></div>
        <div class="stat card"><span>Commitment fees received</span><b><?= money($income) ?></b></div>
        <div class="stat card"><span>Average rating</span><b><?= $avgRating ? e($avgRating) . ' / 5' : '-' ?></b></div>
    </div>

    <div class="card chart-card">
        <h2>Hostel page views per day</h2>
        <div class="bar-chart<?= $days > 30 ? ' bar-chart--dense' : '' ?>" role="img" aria-label="Bar chart of daily page views, highest <?= max($chart) ?>">
            <?php foreach ($chart as $d => $n): ?>
                <div class="bar-chart__col" title="<?= e(fmt_date($d, 'D j M')) ?>: <?= $n ?> views">
                    <span class="bar-chart__bar" style="height: <?= round($n / $maxViews * 100) ?>%"></span>
                    <?php if ($days <= 30 && ($days === 7 || (int) date('j', strtotime($d)) % 5 === 0)): ?><small><?= e(fmt_date($d, $days === 7 ? 'D' : 'j M')) ?></small><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="muted small">Peak day: <?= max($chart) ?> views. Each visitor is counted once per hostel per day.</p>
    </div>

    <div class="two-col">
        <div class="card chart-card">
            <h2>Most popular rooms</h2>
            <?php if (!$popular): ?><p class="muted">No rooms yet.</p><?php endif; ?>
            <ul class="hbar-list">
                <?php foreach ($popular as $p): $occ = $p['total_beds'] ? round(($p['total_beds'] - $p['available_beds']) / $p['total_beds'] * 100) : 0; ?>
                    <li>
                        <div class="hbar-list__label"><b><?= e($p['name']) ?></b> <span class="muted small"><?= e($p['hostel_name']) ?> · <?= money($p['price_per_year']) ?></span></div>
                        <div class="hbar"><span style="width: <?= round($p['bookings'] / $maxPopular * 100) ?>%"></span></div>
                        <div class="muted small"><?= (int) $p['bookings'] ?> active booking<?= $p['bookings'] == 1 ? '' : 's' ?> · <?= $occ ?>% of beds taken</div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="card chart-card">
            <h2>By hostel</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Hostel</th><th>Views</th><th>Bookings</th><th>Occupancy</th><th>Rating</th></tr></thead>
                    <tbody>
                    <?php foreach ($perHostel as $h): ?>
                        <tr>
                            <td><?= e($h['name']) ?><?= $h['status'] !== 'verified' ? '<br>' . status_badge($h['status'], 'hostel') : '' ?></td>
                            <td><?= number_format((int) $h['views']) ?></td>
                            <td><?= (int) $h['bookings'] ?></td>
                            <td><?= $h['beds'] ? round($h['taken'] / $h['beds'] * 100) . '%' : '-' ?></td>
                            <td><?= $h['rating'] ? e($h['rating']) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

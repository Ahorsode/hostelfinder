<?php
// Features 3, 4, 6, 15: hostel details, virtual tour, reviews, map
require __DIR__ . '/includes/functions.php';

$id = (int) input('id');
$h = row('SELECT ' . hostel_summary_columns() . ', c.latitude AS campus_lat, c.longitude AS campus_lng, u.full_name AS owner_name
    FROM hostels h JOIN campuses c ON c.id = h.campus_id JOIN users u ON u.id = h.owner_id
    WHERE h.id = ?', [$id]);

$me = current_user();
$is_owner = $h && $me && (int) $me['id'] === (int) $h['owner_id'];
$is_admin = has_role('admin');

// Only verified hostels are public. Owners and admins can preview their own / any hostel.
if (!$h || ($h['status'] !== 'verified' && !$is_owner && !$is_admin)) {
    abort(404, 'This hostel does not exist or is not verified yet.');
}
if ($h['status'] === 'verified' && !$is_owner && !$is_admin) {
    record_hostel_view($id);
}

$photos = rows("SELECT * FROM hostel_images WHERE hostel_id = ? AND kind = 'photo' ORDER BY id", [$id]);
// Gallery: ?photo=2 shows the third photo big (the page reloads when a thumbnail is clicked)
$shown = (int) input('photo');
if ($shown < 0 || $shown >= count($photos)) {
    $shown = 0;
}
$video = youtube_embed($h['tour_video_url']);
$rooms = rows('SELECT * FROM room_types WHERE hostel_id = ? ORDER BY price_per_year', [$id]);
$amenities = hostel_amenities($id);
$reviews = rows('SELECT v.*, u.full_name FROM reviews v JOIN users u ON u.id = v.student_id WHERE v.hostel_id = ? ORDER BY v.created_at DESC', [$id]);

// Can the logged-in student review? Only after a confirmed stay that has started.
$can_review = false;
$my_review = null;
if ($me && $me['role'] === 'student') {
    $can_review = (bool) val("SELECT 1 FROM bookings WHERE student_id = ? AND hostel_id = ? AND status = 'confirmed' AND move_in_date <= ? LIMIT 1",
        [$me['id'], $id, date('Y-m-d')]);
    $my_review = row('SELECT * FROM reviews WHERE hostel_id = ? AND student_id = ?', [$id, $me['id']]);
}

// Rating breakdown (5 stars ... 1 star)
$breakdown = array_fill(1, 5, 0);
foreach ($reviews as $r) $breakdown[(int) $r['rating']]++;

$page_title = $h['name'];
$nav = 'search';
require __DIR__ . '/includes/header.php';
?>
<?php if ($h['status'] !== 'verified'): ?>
    <div class="container"><div class="alert alert--warning">Preview only: this hostel is <b><?= e($h['status']) ?></b> and students cannot see it yet.</div></div>
<?php endif; ?>

<section class="container hostel-head">
    <nav class="crumbs"><a href="<?= e(url('hostels.php')) ?>">Hostels</a> / <a href="<?= e(url('hostels.php?campus=' . $h['campus_id'])) ?>"><?= e($h['campus_short']) ?></a> / <?= e($h['name']) ?></nav>
    <div class="hostel-title">
        <div>
            <h1><?= e($h['name']) ?></h1>
            <p class="muted"><?= icon('pin') ?><?= e($h['area']) ?>, <?= e($h['address']) ?></p>
            <p class="hostel-badges">
                <?php if ($h['status'] === 'verified'): ?><span class="tag tag--verified tag--inline"><?= icon('shield') ?>Verified by HostelFinder GH</span><?php endif; ?>
                <?php if ($h['avg_rating']): ?><a href="#reviews" class="rating-link"><?= stars((float) $h['avg_rating']) ?> <?= e($h['avg_rating']) ?> · <?= (int) $h['review_count'] ?> review<?= $h['review_count'] == 1 ? '' : 's' ?></a><?php endif; ?>
            </p>
        </div>
        <div class="hostel-title__actions">
            <?= compare_button($id) ?>
        </div>
    </div>
</section>

<section class="container hostel-layout">
    <div class="hostel-main">
        <!-- Feature 3: photo gallery -->
        <div class="gallery" id="gallery">
            <img class="gallery__main" src="<?= e(img_url($photos[$shown]['file_path'] ?? null)) ?>" alt="<?= e($photos[$shown]['caption'] ?? $h['name']) ?>">
            <?php if (count($photos) > 1): ?>
                <div class="gallery__thumbs">
                    <?php foreach ($photos as $i => $p): ?>
                        <a href="<?= e(url('hostel.php?id=' . $id . '&photo=' . $i . '#gallery')) ?>"<?= $i === $shown ? ' class="is-active" aria-current="true"' : '' ?>>
                            <img src="<?= e(img_url($p['file_path'])) ?>" alt="<?= e($p['caption'] ?: 'Photo ' . ($i + 1)) ?>" loading="lazy">
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Feature 4: video tour (YouTube) -->
        <?php if ($video): ?>
            <section class="block" id="tour">
                <h2><?= icon('compass') ?>Video tour</h2>
                <div class="video-frame">
                    <iframe src="<?= e($video) ?>" title="Video tour of <?= e($h['name']) ?>" loading="lazy" allowfullscreen
                            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"></iframe>
                </div>
            </section>
        <?php endif; ?>

        <section class="block">
            <h2>About this hostel</h2>
            <p><?= nl2br(e($h['description'])) ?></p>
        </section>

        <section class="block">
            <h2>Amenities</h2>
            <ul class="amenity-grid">
                <?php foreach (AMENITIES as $key => $label): $has = in_array($key, $amenities, true); ?>
                    <li class="<?= $has ? 'has' : 'not' ?>"><?= icon($has ? 'check' : 'x') ?><?= e($label) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <!-- Rooms + Feature 5: reserve -->
        <section class="block" id="rooms">
            <h2>Rooms and prices</h2>
            <p class="muted small">Prices are per person for one academic year. Reserve online by paying a <?= COMMITMENT_FEE_PERCENT ?>% commitment fee; the rest is paid to the owner when you move in.</p>
            <?php if (!$rooms): ?>
                <p>No rooms listed yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table rooms-table">
                        <thead><tr><th>Room type</th><th>Price / year</th><th>Free beds</th><th>Commitment fee</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($rooms as $r): ?>
                            <tr>
                                <td data-label="Room"><b><?= e($r['name']) ?></b></td>
                                <td data-label="Price"><?= money($r['price_per_year']) ?></td>
                                <td data-label="Free beds"><?= $r['available_beds'] > 0 ? (int) $r['available_beds'] . ' of ' . (int) $r['total_beds'] : '<span class="badge badge--cancelled">Full</span>' ?></td>
                                <td data-label="Fee"><?= money(commitment_fee((int) $r['price_per_year'])) ?></td>
                                <td class="t-right">
                                    <?php if ($r['available_beds'] <= 0): ?>
                                        <button class="btn btn--sm" disabled>Full</button>
                                    <?php elseif ($h['status'] !== 'verified'): ?>
                                        <button class="btn btn--sm" disabled>Reserve</button>
                                    <?php elseif (!$me || $me['role'] === 'student'): ?>
                                        <a class="btn btn--sm" href="<?= e(url('book.php?room=' . $r['id'])) ?>">Reserve</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Feature 15: map -->
        <section class="block" id="location">
            <h2>Location</h2>
            <div class="location-facts">
                <p><?= icon('compass') ?><b><?= e(distance_label($h['distance_km'])) ?></b> to <?= e($h['campus_name']) ?></p>
                <p><?= icon('pin') ?>GhanaPost GPS: <b><?= e($h['digital_address']) ?></b></p>
            </div>
            <div class="map-frame">
                <iframe src="<?= e(google_map_embed($h['latitude'], $h['longitude'])) ?>" title="Map of <?= e($h['name']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
            <a class="btn btn--ghost" target="_blank" rel="noopener" href="<?= e(google_directions($h['latitude'], $h['longitude'], $h['campus_lat'], $h['campus_lng'])) ?>"><?= icon('arrow') ?>Directions to <?= e($h['campus_short']) ?> on Google Maps</a>
        </section>

        <?php require APP_ROOT . '/includes/views/hostel_reviews.php'; ?>
    </div>

    <aside class="hostel-side">
        <div class="side-card card">
            <p class="price price--lg"><small>from</small> <?= money($h['min_price']) ?><small>/year</small></p>
            <p class="muted small"><?= (int) $h['beds_left'] ?> bed<?= $h['beds_left'] == 1 ? '' : 's' ?> available</p>
            <a class="btn btn--block" href="#rooms"><?= icon('bed') ?>See rooms and reserve</a>

            <?php if (!$me || $me['role'] === 'student'): ?>
                <?php if ($me && $h['status'] === 'verified'): ?>
                    <form method="post" action="<?= e(url('messages.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="start_hostel" value="<?= $id ?>">
                        <button class="btn btn--ghost btn--block" type="submit"><?= icon('chat') ?>Message the owner</button>
                    </form>
                    <a class="btn btn--ghost btn--block" href="tel:<?= e($h['contact_phone']) ?>"><?= icon('phone') ?>Call <?= e($h['contact_phone']) ?></a>
                <?php elseif (!$me): ?>
                    <a class="btn btn--ghost btn--block" href="<?= e(url('login.php?next=' . urlencode('hostel.php?id=' . $id))) ?>"><?= icon('chat') ?>Log in to message the owner</a>
                <?php endif; ?>
            <?php endif; ?>

            <div class="owner-line">
                <span class="avatar"><?= e(mb_substr($h['owner_name'], 0, 1)) ?></span>
                <div><small class="muted">Owner</small><b><?= e($h['owner_name']) ?></b></div>
            </div>
            <p class="safe-note"><?= icon('shield') ?>Pay only on HostelFinder GH. Never send money to an agent.</p>
        </div>
    </aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

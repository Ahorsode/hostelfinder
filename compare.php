<?php
// Feature 8: compare 2-3 hostels side by side
require __DIR__ . '/includes/functions.php';

const MAX_COMPARE = 3;

if (is_post()) {
    csrf_check();
    $id = (int) input('id');
    $list = compare_ids();
    switch (input('action')) {
        case 'add':
            if (!in_array($id, $list, true) && val("SELECT id FROM hostels WHERE id = ? AND status = 'verified'", [$id])) {
                if (count($list) >= MAX_COMPARE) {
                    flash('error', 'You can compare up to ' . MAX_COMPARE . ' hostels. Remove one first.');
                } else {
                    $list[] = $id;
                    flash('success', 'Added to compare (' . count($list) . ' of ' . MAX_COMPARE . ').');
                }
            }
            break;
        case 'remove':
            $list = array_values(array_diff($list, [$id]));
            break;
        case 'clear':
            $list = [];
            break;
    }
    $_SESSION['compare'] = $list;
    redirect(safe_local_path(input('return'), 'compare.php'));
}

$ids = compare_ids();
$hostels = [];
if ($ids) {
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $hostels = rows('SELECT ' . hostel_summary_columns() . "
        FROM hostels h JOIN campuses c ON c.id = h.campus_id
        WHERE h.id IN ($marks) AND h.status = 'verified'", $ids);
    foreach ($hostels as &$h) {
        $h['amenities'] = hostel_amenities((int) $h['id']);
        $h['rooms'] = rows('SELECT name, price_per_year, available_beds FROM room_types WHERE hostel_id = ? ORDER BY price_per_year', [$h['id']]);
    }
    unset($h);
}

// Which hostel wins each row? (lowest price, nearest, best rated, most beds)
$best = [];
if (count($hostels) > 1) {
    $pick = function (string $field, bool $lowest) use ($hostels) {
        $values = array_filter(array_column($hostels, $field, 'id'), fn($v) => $v !== null);
        if (!$values) return null;
        return array_search($lowest ? min($values) : max($values), $values);
    };
    $best = [
        'min_price'   => $pick('min_price', true),
        'distance_km' => $pick('distance_km', true),
        'avg_rating'  => $pick('avg_rating', false),
        'beds_left'   => $pick('beds_left', false),
    ];
}
$win = fn(string $field, $id) => isset($best[$field]) && (int) $best[$field] === (int) $id ? ' class="is-best"' : '';

$page_title = 'Compare hostels';
$nav = 'compare';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head">
    <h1>Compare hostels</h1>
    <p class="muted">Pick up to <?= MAX_COMPARE ?> hostels with the <b>Compare</b> button. The best value in each row is highlighted.</p>
</section>

<section class="container">
<?php if (!$hostels): ?>
    <div class="empty-state card">
        <h2>Nothing to compare yet</h2>
        <p>Open the hostel list and press <b>Compare</b> on two or three hostels you like.</p>
        <a class="btn" href="<?= e(url('hostels.php')) ?>">Browse hostels</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table compare-table">
            <thead>
            <tr>
                <th scope="col"></th>
                <?php foreach ($hostels as $h): ?>
                    <th scope="col">
                        <img src="<?= e(img_url($h['cover'])) ?>" alt="" class="compare-img">
                        <a href="<?= e(url('hostel.php?id=' . $h['id'])) ?>"><?= e($h['name']) ?></a>
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                            <button class="link-btn" type="submit">Remove</button>
                        </form>
                    </th>
                <?php endforeach; ?>
                <?php if (count($hostels) < MAX_COMPARE): ?>
                    <th scope="col" class="compare-add"><a class="btn btn--ghost btn--sm" href="<?= e(url('hostels.php')) ?>"><?= icon('plus') ?>Add a hostel</a></th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <tr><th scope="row">Price from (per year)</th>
                <?php foreach ($hostels as $h): ?><td<?= $win('min_price', $h['id']) ?>><b><?= money($h['min_price']) ?></b></td><?php endforeach; ?></tr>
            <tr><th scope="row">Room types</th>
                <?php foreach ($hostels as $h): ?><td><?php foreach ($h['rooms'] as $r): ?><div class="small"><?= e($r['name']) ?>: <?= money($r['price_per_year']) ?></div><?php endforeach; ?></td><?php endforeach; ?></tr>
            <tr><th scope="row">Distance to campus</th>
                <?php foreach ($hostels as $h): ?><td<?= $win('distance_km', $h['id']) ?>><?= e(number_format((float) $h['distance_km'], 1)) ?> km to <?= e($h['campus_short']) ?></td><?php endforeach; ?></tr>
            <tr><th scope="row">Rating</th>
                <?php foreach ($hostels as $h): ?><td<?= $win('avg_rating', $h['id']) ?>><?= $h['avg_rating'] ? stars((float) $h['avg_rating'], 'stars--sm') . ' ' . e($h['avg_rating']) . ' (' . (int) $h['review_count'] . ')' : '<span class="muted">No reviews</span>' ?></td><?php endforeach; ?></tr>
            <tr><th scope="row">Free beds</th>
                <?php foreach ($hostels as $h): ?><td<?= $win('beds_left', $h['id']) ?>><?= (int) $h['beds_left'] ?></td><?php endforeach; ?></tr>
            <tr><th scope="row">Area</th>
                <?php foreach ($hostels as $h): ?><td><?= e($h['area']) ?></td><?php endforeach; ?></tr>
            <?php foreach (AMENITIES as $key => $label): ?>
                <tr><th scope="row"><?= e($label) ?></th>
                    <?php foreach ($hostels as $h): $has = in_array($key, $h['amenities'], true); ?>
                        <td class="<?= $has ? 'yes' : 'no' ?>"><?= icon($has ? 'check' : 'x') ?><span class="sr-only"><?= $has ? 'Yes' : 'No' ?></span></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <tr><th scope="row"></th>
                <?php foreach ($hostels as $h): ?><td><a class="btn btn--sm" href="<?= e(url('hostel.php?id=' . $h['id'] . '#rooms')) ?>">View rooms</a></td><?php endforeach; ?></tr>
            </tbody>
        </table>
    </div>
    <form method="post" class="compare-clear">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="clear">
        <button class="btn btn--ghost btn--sm" type="submit">Clear comparison</button>
    </form>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

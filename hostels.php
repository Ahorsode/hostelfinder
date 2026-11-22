<?php
// Feature 2: Search and filter hostels (location, price, school, room type, amenities, distance)
require __DIR__ . '/includes/functions.php';

$f = [
    'q'            => input('q'),
    'campus'       => (int) input('campus'),
    'capacity'     => (int) input('capacity'),
    'min_price'    => (int) input('min_price'),
    'max_price'    => (int) input('max_price'),
    'max_distance' => (float) input('max_distance'),
    'amenities'    => array_values(array_intersect(array_keys(AMENITIES), array_filter((array) ($_GET['amenities'] ?? []), 'is_string'))),
    'available'    => input('available') !== '',
    'sort'         => input('sort', 'recommended'),
];

$where = ["h.status = 'verified'"];
$params = [];

if ($f['q'] !== '') {
    $where[] = '(h.name LIKE ? OR h.area LIKE ? OR h.address LIKE ?)';
    $like = '%' . $f['q'] . '%';
    array_push($params, $like, $like, $like);
}
if ($f['campus']) {
    $where[] = 'h.campus_id = ?';
    $params[] = $f['campus'];
}
if ($f['max_distance'] > 0) {
    $where[] = 'h.distance_km <= ?';
    $params[] = $f['max_distance'];
}
// Room conditions go in ONE sub-query, so a single room type must match all of them.
$room = [];
if ($f['capacity'])  { $room[] = 'r.capacity = ?';        $params[] = $f['capacity']; }
if ($f['min_price']) { $room[] = 'r.price_per_year >= ?'; $params[] = $f['min_price']; }
if ($f['max_price']) { $room[] = 'r.price_per_year <= ?'; $params[] = $f['max_price']; }
if ($f['available']) { $room[] = 'r.available_beds > 0'; }
if ($room) {
    $where[] = 'EXISTS (SELECT 1 FROM room_types r WHERE r.hostel_id = h.id AND ' . implode(' AND ', $room) . ')';
}
foreach ($f['amenities'] as $a) {
    $where[] = 'EXISTS (SELECT 1 FROM hostel_amenities a WHERE a.hostel_id = h.id AND a.amenity = ?)';
    $params[] = $a;
}

$sorts = [
    'recommended' => 'avg_rating IS NULL, avg_rating DESC, h.distance_km ASC',
    'price_asc'   => 'min_price ASC',
    'price_desc'  => 'min_price DESC',
    'distance'    => 'h.distance_km ASC',
    'rating'      => 'avg_rating IS NULL, avg_rating DESC',
    'newest'      => 'h.verified_at DESC',
];
$order = $sorts[$f['sort']] ?? $sorts['recommended'];

$per_page = 9;
$page = max(1, (int) ($_GET['page'] ?? 1));
$sql_where = implode(' AND ', $where);
$total = (int) val("SELECT COUNT(*) FROM hostels h WHERE $sql_where", $params);
$pages = max(1, (int) ceil($total / $per_page));
$page = min($page, $pages);
$offset = ($page - 1) * $per_page;

$results = rows('SELECT ' . hostel_summary_columns() . "
    FROM hostels h JOIN campuses c ON c.id = h.campus_id
    WHERE $sql_where ORDER BY $order LIMIT $per_page OFFSET $offset", $params);

function page_link(int $p): string
{
    $query = $_GET;
    $query['page'] = $p;
    return url('hostels.php?' . http_build_query($query));
}

$campus_name = '';
foreach (campuses() as $c) {
    if ((int) $c['id'] === $f['campus']) $campus_name = $c['short_name'];
}

$page_title = 'Find hostels' . ($campus_name ? ' near ' . $campus_name : '');
$nav = 'search';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head">
    <h1><?= $campus_name ? 'Hostels near ' . e($campus_name) : 'Find a hostel' ?></h1>
    <p class="muted"><?= $total ?> verified hostel<?= $total === 1 ? '' : 's' ?> found</p>
</section>

<section class="container search-layout">
    <aside class="filters card">
        <form method="get" id="filters">
            <h2>Filters</h2>
            <div class="field">
                <label for="f-q">Area or name</label>
                <input id="f-q" name="q" value="<?= e($f['q']) ?>" placeholder="e.g. Madina">
            </div>
            <div class="field">
                <label for="f-campus">School</label>
                <select id="f-campus" name="campus">
                    <option value="">Any campus</option>
                    <?php foreach (campuses() as $c): ?>
                        <option value="<?= $c['id'] ?>"<?= selected($f['campus'], $c['id']) ?>><?= e($c['short_name'] . ' - ' . $c['city']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="f-cap">Room type</label>
                <select id="f-cap" name="capacity">
                    <option value="">Any</option>
                    <?php foreach (ROOM_CAPACITIES as $n => $label): ?>
                        <option value="<?= $n ?>"<?= selected($f['capacity'], $n) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <span class="label">Price per year (GH₵)</span>
                <div class="field-row field-row--tight">
                    <input name="min_price" type="number" min="0" step="100" value="<?= $f['min_price'] ?: '' ?>" placeholder="Min" aria-label="Minimum price">
                    <input name="max_price" type="number" min="0" step="100" value="<?= $f['max_price'] ?: '' ?>" placeholder="Max" aria-label="Maximum price">
                </div>
            </div>
            <div class="field">
                <label for="f-dist">Distance to campus</label>
                <select id="f-dist" name="max_distance">
                    <option value="">Any distance</option>
                    <?php foreach (['0.5' => '500 m', '1' => '1 km', '2' => '2 km', '3' => '3 km', '5' => '5 km'] as $km => $label): ?>
                        <option value="<?= $km ?>"<?= selected($f['max_distance'], $km) ?>>Within <?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <fieldset class="field">
                <legend class="label">Amenities</legend>
                <div class="check-list">
                    <?php foreach (AMENITIES as $key => $label): ?>
                        <label class="check"><input type="checkbox" name="amenities[]" value="<?= e($key) ?>"<?= checked(in_array($key, $f['amenities'], true)) ?>> <?= e($label) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <label class="check"><input type="checkbox" name="available" value="1"<?= checked($f['available']) ?>> Only show rooms with free beds</label>
            <input type="hidden" name="sort" value="<?= e($f['sort']) ?>">
            <div class="filter-actions">
                <button class="btn btn--block" type="submit"><?= icon('search') ?>Apply filters</button>
                <a class="btn btn--ghost btn--block" href="<?= e(url('hostels.php')) ?>">Clear all</a>
            </div>
        </form>
    </aside>

    <div class="results">
        <div class="results-bar">
            <form method="get" class="sort-form">
                <?php foreach ($_GET as $k => $v): if ($k === 'sort' || $k === 'page') continue; ?>
                    <?php foreach ((array) $v as $vv): if (!is_scalar($vv)) continue; ?>
                        <input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e($vv) ?>">
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <label for="sort">Sort by</label>
                <select id="sort" name="sort">
                    <?php foreach (['recommended' => 'Recommended', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'distance' => 'Closest to campus', 'rating' => 'Highest rated', 'newest' => 'Newest'] as $k => $label): ?>
                        <option value="<?= $k ?>"<?= selected($f['sort'], $k) ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn--sm" type="submit">Sort</button>
            </form>
            <?php if (compare_ids()): ?>
                <a class="btn btn--ghost btn--sm" href="<?= e(url('compare.php')) ?>"><?= icon('columns') ?>Compare (<?= count(compare_ids()) ?>)</a>
            <?php endif; ?>
        </div>

        <?php if (!$results): ?>
            <div class="empty-state card">
                <h2>No hostels match these filters</h2>
                <p>Try a higher price limit, a bigger distance or fewer amenities.</p>
                <a class="btn" href="<?= e(url('hostels.php')) ?>">Show all hostels</a>
            </div>
        <?php else: ?>
            <div class="card-grid card-grid--results">
                <?php foreach ($results as $h): require __DIR__ . '/includes/hostel_card.php'; endforeach; ?>
            </div>
            <?php if ($pages > 1): ?>
                <nav class="pagination" aria-label="Pages">
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <a href="<?= e(page_link($p)) ?>"<?= $p === $page ? ' aria-current="page" class="is-active"' : '' ?>><?= $p ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
// Home page: search box, featured hostels, how it works
require __DIR__ . '/includes/functions.php';

$featured = rows('SELECT ' . hostel_summary_columns() . '
    FROM hostels h JOIN campuses c ON c.id = h.campus_id
    WHERE h.status = \'verified\'
    ORDER BY avg_rating IS NULL, avg_rating DESC, h.verified_at DESC
    LIMIT 6');

$campus_counts = rows("SELECT c.*, COUNT(h.id) AS hostel_count,
        (SELECT MIN(r.price_per_year) FROM room_types r JOIN hostels h2 ON h2.id = r.hostel_id
         WHERE h2.campus_id = c.id AND h2.status = 'verified') AS from_price
    FROM campuses c LEFT JOIN hostels h ON h.campus_id = c.id AND h.status = 'verified'
    GROUP BY c.id ORDER BY hostel_count DESC, c.name");

$total_verified = (int) val("SELECT COUNT(*) FROM hostels WHERE status = 'verified'");
$total_beds = (int) val("SELECT COALESCE(SUM(r.available_beds), 0) FROM room_types r JOIN hostels h ON h.id = r.hostel_id WHERE h.status = 'verified'");

$page_title = APP_NAME;
$nav = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow">For students in Accra and beyond</p>
            <h1>Find a verified hostel near campus. Pay no agent fees.</h1>
            <p class="lead">Every hostel on HostelFinder GH is checked by our team before it goes live. Compare prices, take a virtual tour, chat with the owner and hold your bed with Mobile Money.</p>
            <ul class="hero-points">
                <li><?= icon('shield') ?><?= $total_verified ?> verified hostels</li>
                <li><?= icon('bed') ?><?= number_format($total_beds) ?> beds available</li>
                <li><?= icon('wallet') ?>MoMo &amp; card payments</li>
            </ul>
        </div>

        <form class="search-card card" action="<?= e(url('hostels.php')) ?>" method="get">
            <h2>Search hostels</h2>
            <div class="field">
                <label for="s-campus">School</label>
                <select id="s-campus" name="campus">
                    <option value="">Any campus</option>
                    <?php foreach (campuses() as $c): ?>
                        <option value="<?= $c['id'] ?>"<?= selected(current_user()['campus_id'] ?? '', $c['id']) ?>><?= e($c['short_name'] . ' - ' . $c['city']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="s-room">Room type</label>
                    <select id="s-room" name="capacity">
                        <option value="">Any</option>
                        <?php foreach (ROOM_CAPACITIES as $n => $label): ?>
                            <option value="<?= $n ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="s-max">Max price / year</label>
                    <select id="s-max" name="max_price">
                        <option value="">No limit</option>
                        <?php foreach ([3500, 5000, 6500, 8000, 10000] as $p): ?>
                            <option value="<?= $p ?>"><?= money($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="s-q">Area or hostel name <span class="muted">(optional)</span></label>
                <input id="s-q" name="q" placeholder="e.g. Bawaleshie, Madina, Ayeduase">
            </div>
            <button class="btn btn--block" type="submit"><?= icon('search') ?>Search hostels</button>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Top-rated hostels</h2>
            <a href="<?= e(url('hostels.php')) ?>">See all hostels <?= icon('arrow') ?></a>
        </div>
        <div class="card-grid">
            <?php foreach ($featured as $h): require __DIR__ . '/includes/hostel_card.php'; endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--tint">
    <div class="container">
        <h2>How it works</h2>
        <ol class="steps">
            <li>
                <span class="step-no">1</span>
                <h3>Search and compare</h3>
                <p>Filter by school, price, room type and amenities. Put up to three hostels side by side.</p>
            </li>
            <li>
                <span class="step-no">2</span>
                <h3>Tour and chat</h3>
                <p>Watch the owner's video tour, read reviews from past students and message the owner directly.</p>
            </li>
            <li>
                <span class="step-no">3</span>
                <h3>Reserve with MoMo</h3>
                <p>Pay a small commitment fee (<?= COMMITMENT_FEE_PERCENT ?>% of the yearly price) with MTN MoMo, Telecel Cash, AirtelTigo Money or card. Your bed is confirmed straight away.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Browse by campus</h2>
        <div class="campus-grid">
            <?php foreach ($campus_counts as $c): ?>
                <a class="campus-tile card" href="<?= e(url('hostels.php?campus=' . $c['id'])) ?>">
                    <b><?= e($c['short_name']) ?></b>
                    <span><?= e($c['name']) ?></span>
                    <small><?= (int) $c['hostel_count'] ?> hostel<?= $c['hostel_count'] == 1 ? '' : 's' ?><?= $c['from_price'] ? ' · from ' . money($c['from_price']) : '' ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container owner-cta card">
        <div>
            <h2>Own a hostel?</h2>
            <p>List it for free, get the verified badge and receive bookings and commitment fees straight to your dashboard. No middlemen.</p>
        </div>
        <a class="btn btn--gold" href="<?= e(url('register.php?role=owner')) ?>">List your hostel</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

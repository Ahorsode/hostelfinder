<?php
// Feature 9: owner adds or edits a hostel listing. New and changed listings go to admin verification (feature 11).
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$id = (int) input('id');
$h = $id ? owner_hostel_or_404($id) : null;
$amen = $h ? hostel_amenities($id) : [];
$errors = [];

if (is_post()) {
    csrf_check();
    $data = [
        'name'            => mb_substr(input('name'), 0, 120),
        'campus_id'       => (int) input('campus_id'),
        'area'            => mb_substr(input('area'), 0, 100),
        'address'         => mb_substr(input('address'), 0, 200),
        'digital_address' => normalize_digital_address(input('digital_address')),
        'latitude'        => input('latitude'),
        'longitude'       => input('longitude'),
        'contact_phone'   => normalize_phone(input('contact_phone')),
        'description'     => mb_substr(input('description'), 0, 3000),
        'tour_video_url'  => input('tour_video_url'),
    ];
    $amen = array_values(array_intersect(array_keys(AMENITIES), array_filter((array) ($_POST['amenities'] ?? []), 'is_string')));
    $campus = row('SELECT * FROM campuses WHERE id = ?', [$data['campus_id']]);

    if (mb_strlen($data['name']) < 3)        $errors['name'] = 'Enter the hostel name.';
    if (!$campus)                            $errors['campus_id'] = 'Choose the school this hostel is close to.';
    if ($data['area'] === '')                $errors['area'] = 'Enter the area, e.g. Bawaleshie.';
    if ($data['address'] === '')             $errors['address'] = 'Enter the street address or landmark.';
    if (!$data['digital_address'])           $errors['digital_address'] = 'Enter a GhanaPost GPS address like GA-183-8164.';
    if (!is_numeric($data['latitude']) || $data['latitude'] < 4.5 || $data['latitude'] > 11.2
        || !is_numeric($data['longitude']) || $data['longitude'] < -3.3 || $data['longitude'] > 1.3) {
        $errors['latitude'] = 'Enter GPS coordinates inside Ghana (latitude 4.5 to 11.2, longitude -3.3 to 1.3).';
    }
    if (!$data['contact_phone'])             $errors['contact_phone'] = 'Enter a Ghana phone number.';
    if (mb_strlen($data['description']) < 30) $errors['description'] = 'Describe the hostel in at least a few sentences.';
    if ($data['tour_video_url'] !== '' && !youtube_embed($data['tour_video_url'])) {
        $errors['tour_video_url'] = 'Paste a YouTube link (youtube.com/watch?v=... or youtu.be/...), or leave it empty.';
    }

    if (!$errors) {
        $data['latitude'] = round((float) $data['latitude'], 6);
        $data['longitude'] = round((float) $data['longitude'], 6);
        $data['tour_video_url'] = $data['tour_video_url'] !== '' ? $data['tour_video_url'] : null;
        $distance = distance_km($data['latitude'], $data['longitude'], (float) $campus['latitude'], (float) $campus['longitude']);

        db()->beginTransaction();
        if ($h) {
            // Changing who/where the hostel is (or resubmitting a rejected one) needs a fresh check by the admin.
            $keyChanged = $h['name'] !== $data['name'] || $h['address'] !== $data['address']
                || $h['digital_address'] !== $data['digital_address'] || (int) $h['campus_id'] !== $data['campus_id']
                || abs($h['latitude'] - $data['latitude']) > 0.0005 || abs($h['longitude'] - $data['longitude']) > 0.0005;
            $status = $h['status'];
            if (in_array($status, ['rejected', 'suspended'], true) || ($status === 'verified' && $keyChanged)) {
                $status = 'pending';
            }
            q('UPDATE hostels SET name = ?, campus_id = ?, area = ?, address = ?, digital_address = ?, latitude = ?, longitude = ?,
                   distance_km = ?, contact_phone = ?, description = ?, tour_video_url = ?, status = ?, admin_note = IF(? = \'pending\', NULL, admin_note)
               WHERE id = ?', [
                $data['name'], $data['campus_id'], $data['area'], $data['address'], $data['digital_address'], $data['latitude'], $data['longitude'],
                $distance, $data['contact_phone'], $data['description'], $data['tour_video_url'], $status, $status, $id,
            ]);
            $resubmitted = $status === 'pending' && $h['status'] !== 'pending';
        } else {
            q('INSERT INTO hostels (owner_id, name, campus_id, area, address, digital_address, latitude, longitude, distance_km, contact_phone, description, tour_video_url)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $me['id'], $data['name'], $data['campus_id'], $data['area'], $data['address'], $data['digital_address'],
                $data['latitude'], $data['longitude'], $distance, $data['contact_phone'], $data['description'], $data['tour_video_url'],
            ]);
            $id = (int) db()->lastInsertId();
            $resubmitted = true;
        }
        q('DELETE FROM hostel_amenities WHERE hostel_id = ?', [$id]);
        foreach ($amen as $a) {
            q('INSERT INTO hostel_amenities (hostel_id, amenity) VALUES (?, ?)', [$id, $a]);
        }
        db()->commit();

        if ($resubmitted) {
            notify_admins('Hostel waiting for verification: ' . $data['name'], 'admin/hostels.php?id=' . $id);
        }
        if (!$h) {
            flash('success', 'Hostel saved. Now add your room types and prices.');
            redirect('owner/rooms.php?hostel=' . $id);
        }
        flash('success', $resubmitted && $h['status'] === 'verified'
            ? 'Saved. Because the name or location changed, the admin will verify the hostel again before it shows to students.'
            : 'Hostel details saved.');
        redirect('owner/index.php');
    }
}

$v = function (string $key) use ($h) {
    return is_post() ? old($key) : ($h[$key] ?? '');
};

$page_title = $h ? 'Edit ' . $h['name'] : 'Add a hostel';
$nav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="container narrow page-head">
    <nav class="crumbs"><a href="<?= e(url('owner/index.php')) ?>">Dashboard</a> / <?= $h ? e($h['name']) : 'New hostel' ?></nav>
    <h1><?= $h ? 'Edit hostel details' : 'Add a hostel' ?></h1>
    <?php if (!$h): ?><p class="muted">Step 1 of 3: details. Next you add rooms, then photos. The admin verifies your hostel before it goes live.</p><?php endif; ?>
</section>

<section class="container narrow">
    <form method="post" class="card form-card" novalidate>
        <?= csrf_field() ?>
        <?php if ($h): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert--error">Please fix the highlighted fields.</div><?php endif; ?>

        <h2>Basic information</h2>
        <div class="field">
            <label for="name">Hostel name</label>
            <input id="name" name="name" value="<?= e($v('name')) ?>" required>
            <?php if (isset($errors['name'])): ?><p class="error"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="campus_id">Nearest school</label>
                <select id="campus_id" name="campus_id" required>
                    <option value="">Choose a campus</option>
                    <?php foreach (campuses() as $c): ?>
                        <option value="<?= $c['id'] ?>"<?= selected($v('campus_id'), $c['id']) ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['campus_id'])): ?><p class="error"><?= e($errors['campus_id']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="contact_phone">Contact phone</label>
                <input id="contact_phone" name="contact_phone" value="<?= e($v('contact_phone') ?: $me['phone']) ?>" inputmode="tel" required>
                <?php if (isset($errors['contact_phone'])): ?><p class="error"><?= e($errors['contact_phone']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" required placeholder="Water, light, security, distance to lecture halls, rules..."><?= e($v('description')) ?></textarea>
            <?php if (isset($errors['description'])): ?><p class="error"><?= e($errors['description']) ?></p><?php endif; ?>
        </div>

        <h2>Location</h2>
        <div class="field-row">
            <div class="field">
                <label for="area">Area / neighbourhood</label>
                <input id="area" name="area" value="<?= e($v('area')) ?>" placeholder="e.g. Bawaleshie" required>
                <?php if (isset($errors['area'])): ?><p class="error"><?= e($errors['area']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="digital_address">GhanaPost GPS address</label>
                <input id="digital_address" name="digital_address" value="<?= e($v('digital_address')) ?>" placeholder="GA-183-8164" required>
                <?php if (isset($errors['digital_address'])): ?><p class="error"><?= e($errors['digital_address']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="field">
            <label for="address">Street address or landmark</label>
            <input id="address" name="address" value="<?= e($v('address')) ?>" placeholder="e.g. Bawaleshie Road, off Okponglo junction" required>
            <?php if (isset($errors['address'])): ?><p class="error"><?= e($errors['address']) ?></p><?php endif; ?>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="latitude">Latitude</label>
                <input id="latitude" name="latitude" value="<?= e($v('latitude')) ?>" inputmode="decimal" placeholder="5.6420" required>
            </div>
            <div class="field">
                <label for="longitude">Longitude</label>
                <input id="longitude" name="longitude" value="<?= e($v('longitude')) ?>" inputmode="decimal" placeholder="-0.1745" required>
            </div>
        </div>
        <?php if (isset($errors['latitude'])): ?><p class="error"><?= e($errors['latitude']) ?></p><?php endif; ?>
        <p class="hint">
            To find the numbers, open Google Maps, right-click the hostel and click the numbers at the top of the menu to copy them
            (the first number is the latitude, the second the longitude).
        </p>

        <h2>Amenities</h2>
        <div class="check-grid">
            <?php foreach (AMENITIES as $key => $label): ?>
                <label class="check"><input type="checkbox" name="amenities[]" value="<?= e($key) ?>"<?= checked(in_array($key, $amen, true)) ?>> <?= e($label) ?></label>
            <?php endforeach; ?>
        </div>

        <h2>Video tour <span class="muted">(optional)</span></h2>
        <div class="field">
            <label for="tour_video_url">YouTube link</label>
            <input id="tour_video_url" name="tour_video_url" value="<?= e($v('tour_video_url')) ?>" placeholder="https://youtu.be/...">
            <?php if (isset($errors['tour_video_url'])): ?><p class="error"><?= e($errors['tour_video_url']) ?></p><?php else: ?><p class="hint">Upload a walk-through video to YouTube and paste the link.</p><?php endif; ?>
        </div>

        <div class="form-actions">
            <a class="btn btn--ghost" href="<?= e(url('owner/index.php')) ?>">Cancel</a>
            <button class="btn" type="submit"><?= $h ? 'Save changes' : 'Save and add rooms' ?></button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

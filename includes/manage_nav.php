<?php
/**
 * Tabs + hostel switcher shown on every hostel-management page.
 * Set $manage_tab (overview, residents, rooms, rent, maintenance, finance, announcements) before including.
 */
$manage_tabs = [
    'overview'      => ['owner/manage.php', 'Overview'],
    'residents'     => ['owner/residents.php', 'Residents'],
    'rooms'         => ['owner/room_units.php', 'Rooms & beds'],
    'rent'          => ['owner/rent.php', 'Rent & balances'],
    'maintenance'   => ['owner/maintenance.php', 'Maintenance'],
    'finance'       => ['owner/finance.php', 'Income & expenses'],
    'announcements' => ['owner/announcements.php', 'Announcements'],
];
$current_hostel = selected_hostel();
$hostel_query = $current_hostel ? '?hostel=' . $current_hostel : '';
?>
<section class="container manage-bar">
    <div class="manage-bar__top">
        <div>
            <p class="eyebrow eyebrow--dark">Hostel management</p>
            <h1><?= e($manage_title ?? 'Overview') ?></h1>
        </div>
        <?php if (count(owner_hostels()) > 1 || $current_hostel): ?>
            <form method="get" class="inline-form hostel-switch">
                <label for="hostel-switch">Hostel</label>
                <select id="hostel-switch" name="hostel">
                    <option value="">All my hostels</option>
                    <?php foreach (owner_hostels() as $oh): ?>
                        <option value="<?= (int) $oh['id'] ?>"<?= selected($current_hostel, $oh['id']) ?>><?= e($oh['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn--sm" type="submit">Go</button>
            </form>
        <?php endif; ?>
    </div>
    <nav class="tabs manage-tabs" aria-label="Hostel management">
        <?php foreach ($manage_tabs as $key => [$href, $label]): ?>
            <a href="<?= e(url($href . $hostel_query)) ?>"<?= ($manage_tab ?? '') === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</section>

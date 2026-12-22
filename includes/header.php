<?php
/**
 * Page header + navigation. Set $page_title (and optionally $nav) before including.
 */
$me = current_user();
$nav = $nav ?? '';
$page_title = $page_title ?? APP_NAME;
$compare_count = count(compare_ids());
$notif_count = $me ? unread_notifications((int) $me['id']) : 0;
$msg_count = ($me && $me['role'] !== 'admin') ? unread_messages((int) $me['id']) : 0;
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title === APP_NAME ? APP_NAME . ' - Verified student hostels in Ghana' : $page_title . ' | ' . APP_NAME) ?></title>
    <meta name="description" content="Find affordable, verified student hostels near your campus. Chat with owners, take a virtual tour and reserve with Mobile Money. No agent fees.">
    <link rel="icon" href="<?= e(url('assets/img/logo.svg')) ?>" type="image/svg+xml">
    <?= stylesheet_links() ?>
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="34" height="34">
            <span>HostelFinder <b>GH</b></span>
        </a>

        <!-- Mobile menu: the checkbox opens and closes the menu with CSS only (see .nav-open in layout.css) -->
        <input type="checkbox" id="nav-open" class="nav-open sr-only" aria-label="Menu">
        <label class="nav-toggle" for="nav-open"><?= icon('menu') ?><span class="sr-only">Menu</span></label>

        <nav id="main-nav" class="main-nav" aria-label="Main">
            <?php if (!$me || $me['role'] === 'student'): ?>
                <?= nav_link('hostels.php', 'Find hostels', 'search', $nav) ?>
                <?= nav_link('compare.php', 'Compare', 'compare', $nav, $compare_count) ?>
                <?php if ($me): ?>
                    <?php if (val("SELECT id FROM residents WHERE student_id = ? AND status = 'active' LIMIT 1", [$me['id']])): ?>
                        <?= nav_link('my-hostel.php', 'My hostel', 'my-hostel', $nav) ?>
                    <?php endif; ?>
                    <?= nav_link('bookings.php', 'My bookings', 'bookings', $nav) ?>
                    <?= nav_link('messages.php', 'Messages', 'messages', $nav, $msg_count) ?>
                <?php endif; ?>
            <?php elseif ($me['role'] === 'owner'): ?>
                <?= nav_link('owner/index.php', 'Dashboard', 'dashboard', $nav) ?>
                <?= nav_link('owner/manage.php', 'Management', 'manage', $nav) ?>
                <?= nav_link('owner/bookings.php', 'Bookings', 'owner-bookings', $nav) ?>
                <?= nav_link('messages.php', 'Messages', 'messages', $nav, $msg_count) ?>
                <?= nav_link('owner/analytics.php', 'Analytics', 'analytics', $nav) ?>
            <?php else: ?>
                <?= nav_link('admin/index.php', 'Overview', 'admin', $nav) ?>
                <?= nav_link('admin/hostels.php', 'Verify hostels', 'admin-hostels', $nav) ?>
                <?= nav_link('admin/users.php', 'Users', 'admin-users', $nav) ?>
                <?= nav_link('admin/sms.php', 'Compose SMS', 'admin-sms', $nav) ?>
                <?= nav_link('admin/outbox.php', 'SMS & e-mail', 'admin-outbox', $nav) ?>
            <?php endif; ?>

            <div class="nav-account">
                <?php if ($me): ?>
                    <a class="bell<?= $nav === 'notifications' ? ' is-active' : '' ?>" href="<?= e(url('notifications.php')) ?>" title="Notifications">
                        <?= icon('bell') ?><span class="sr-only">Notifications</span>
                        <?php if ($notif_count): ?><span class="count"><?= $notif_count ?></span><?php endif; ?>
                    </a>
                    <span class="who"><?= icon('user') ?><?= e(explode(' ', $me['full_name'])[0]) ?> <small><?= e($me['role']) ?></small></span>
                    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--ghost btn--sm">Log out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>" class="<?= $nav === 'login' ? 'is-active' : '' ?>">Log in</a>
                    <a class="btn btn--sm" href="<?= e(url('register.php')) ?>">Sign up</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
    <div class="kente" aria-hidden="true"></div>
</header>

<main id="content">
<?php $flashes = take_flashes(); if ($flashes): ?>
    <div class="container flash-stack">
        <?php foreach ($flashes as [$type, $text]): ?>
            <div class="alert alert--<?= e($type) ?>" role="status"><?= e($text) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
// Feature 13: in-app notifications (the bell icon)
require __DIR__ . '/includes/functions.php';

$me = require_login();

if (is_post()) {
    csrf_check();
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$me['id']]);
    redirect('notifications.php');
}

// Open one notification: mark it read and go to its page
if (input('open') !== '') {
    $n = row('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int) input('open'), $me['id']]);
    if ($n) {
        q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$n['id']]);
        redirect(safe_local_path($n['link'], 'notifications.php'));
    }
}

$list = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$me['id']]);
$unread = count(array_filter($list, fn($n) => !$n['is_read']));

$page_title = 'Notifications';
$nav = 'notifications';
require __DIR__ . '/includes/header.php';
?>
<section class="container narrow page-head page-head--row">
    <div>
        <h1>Notifications</h1>
        <p class="muted">Bookings, payments, messages and reminders. Important ones are also sent by SMS and e-mail.</p>
    </div>
    <?php if ($unread): ?>
        <form method="post"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Mark all as read</button></form>
    <?php endif; ?>
</section>
<section class="container narrow">
    <?php if (!$list): ?>
        <div class="empty-state card"><?= icon('bell') ?><p>No notifications yet.</p></div>
    <?php else: ?>
        <ul class="notif-list card">
            <?php foreach ($list as $n): ?>
                <li class="<?= $n['is_read'] ? '' : 'is-unread' ?>">
                    <a href="<?= e(url('notifications.php?open=' . $n['id'])) ?>">
                        <span class="notif-dot" aria-hidden="true"></span>
                        <span class="notif-text"><?= e($n['message']) ?></span>
                        <time class="muted small"><?= e(time_ago($n['created_at'])) ?></time>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
// Feature 13: every SMS and e-mail the system sends is logged here (in demo mode they are only simulated)
require __DIR__ . '/../includes/functions.php';

require_login('admin');

if (is_post()) {
    csrf_check();
    if (input('action') === 'reminders') {
        $n = send_move_in_reminders();
        flash('success', $n ? "Sent move-in reminders to $n student" . ($n > 1 ? 's' : '') . '.' : 'No move-in reminders due right now.');
    }
    redirect('admin/outbox.php');
}

$channel = in_array(input('channel'), ['sms', 'email'], true) ? input('channel') : '';
$list = rows('SELECT o.*, u.full_name FROM notification_outbox o LEFT JOIN users u ON u.id = o.user_id'
    . ($channel ? ' WHERE o.channel = ?' : '') . ' ORDER BY o.id DESC LIMIT 100', $channel ? [$channel] : []);

$page_title = 'SMS & e-mail outbox';
$nav = 'admin-outbox';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head page-head--row">
    <div>
        <h1>SMS &amp; e-mail outbox</h1>
        <p class="muted">
            <?php if (SMS_DRY_RUN): ?>SMS dry-run is on: SMS messages are logged here, not sent.
            <?php else: ?>SMS messages are queued for background delivery. E-mail delivery is controlled separately by <code>NOTIFY_LIVE</code>.<?php endif; ?>
        </p>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <button class="btn" name="action" value="reminders" type="submit"><?= icon('calendar') ?>Send move-in reminders now</button>
    </form>
</section>
<section class="container">
    <nav class="tabs" aria-label="Channel">
        <a href="<?= e(url('admin/outbox.php')) ?>"<?= $channel === '' ? ' class="is-active"' : '' ?>>All</a>
        <a href="<?= e(url('admin/outbox.php?channel=sms')) ?>"<?= $channel === 'sms' ? ' class="is-active"' : '' ?>>SMS</a>
        <a href="<?= e(url('admin/outbox.php?channel=email')) ?>"<?= $channel === 'email' ? ' class="is-active"' : '' ?>>E-mail</a>
    </nav>
    <?php if (!$list): ?>
        <div class="empty-state card"><p>Nothing sent yet.</p></div>
    <?php else: ?>
        <ul class="outbox-list">
            <?php foreach ($list as $o): ?>
                <li class="card outbox-item">
                    <div class="outbox-item__head">
                        <span class="channel channel--<?= e($o['channel']) ?>"><?= icon($o['channel'] === 'sms' ? 'phone' : 'mail') ?><?= $o['channel'] === 'sms' ? 'SMS' : 'E-mail' ?></span>
                        <?php if ($o['message_type']): ?><span class="muted small"><?= e(str_replace('_', ' ', $o['message_type'])) ?></span><?php endif; ?>
                        <b><?= e($o['recipient']) ?></b>
                        <span class="muted small"><?= e($o['full_name'] ?? '') ?></span>
                        <?= status_badge($o['status']) ?>
                        <time class="muted small">
                            <?= e(fmt_date($o['sent_at'] ?: $o['created_at'], 'j M Y, H:i')) ?>
                            <?= $o['provider_message_id'] ? ' · Provider ID ' . e($o['provider_message_id']) : '' ?>
                        </time>
                    </div>
                    <?php if ($o['subject']): ?><p class="small"><b><?= e($o['subject']) ?></b></p><?php endif; ?>
                    <?php if ($o['last_error']): ?><p class="error small"><?= e($o['last_error']) ?></p><?php endif; ?>
                    <p class="outbox-item__body"><?= nl2br(e($o['message'])) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

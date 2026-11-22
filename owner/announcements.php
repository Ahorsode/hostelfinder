<?php
// Hostel management: send a notice to everyone living in a hostel (in-app + optional SMS)
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$hid = selected_hostel();

if (is_post()) {
    csrf_check();
    $hostelId = (int) input('hostel_id');
    $title = mb_substr(input('title'), 0, 150);
    $body = mb_substr(input('body'), 0, 1000);
    $sms = input('send_sms') !== '';
    $hostel = $hostelId ? row('SELECT id, name FROM hostels WHERE id = ? AND owner_id = ?', [$hostelId, $me['id']]) : null;

    if (!$hostel || $title === '' || mb_strlen($body) < 5) {
        flash('error', 'Choose a hostel and write a title and message.');
    } else {
        $residents = rows("SELECT id, student_id, phone FROM residents WHERE hostel_id = ? AND status = 'active'", [$hostel['id']]);
        foreach ($residents as $r) {
            if ($r['student_id']) {
                notify((int) $r['student_id'], "Notice from {$hostel['name']}: {$title}", 'my-hostel.php');
            }
            if ($sms) {
                send_sms($r['student_id'] ? (int) $r['student_id'] : null, $r['phone'], "{$hostel['name']}: {$title}. " . mb_substr($body, 0, 300));
            }
        }
        q('INSERT INTO announcements (hostel_id, title, body, sent_sms, recipients) VALUES (?, ?, ?, ?, ?)',
            [$hostel['id'], $title, $body, $sms ? 1 : 0, count($residents)]);
        flash('success', 'Notice sent to ' . count($residents) . ' resident' . (count($residents) === 1 ? '' : 's') . ($sms ? ' (with SMS).' : '.'));
    }
    redirect('owner/announcements.php' . ($hid ? '?hostel=' . $hid : ''));
}

[$scope, $sp] = hostel_scope('a.hostel_id', $hid);
$list = rows("SELECT a.*, h.name AS hostel_name FROM announcements a JOIN hostels h ON h.id = a.hostel_id WHERE $scope ORDER BY a.created_at DESC LIMIT 50", $sp);

$page_title = 'Announcements';
$nav = 'manage';
$manage_tab = 'announcements';
$manage_title = 'Announcements';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/manage_nav.php';
?>
<section class="container two-col">
    <form method="post" class="card form-card">
        <?= csrf_field() ?>
        <h2><?= icon('bell') ?>Send a notice to residents</h2>
        <p class="muted small">Residents with an account see it on their <b>My hostel</b> page and get a notification. Tick SMS to also text everyone, including walk-ins.</p>
        <div class="field">
            <label for="a-hostel">Hostel</label>
            <select id="a-hostel" name="hostel_id">
                <?php foreach (owner_hostels() as $oh): ?><option value="<?= (int) $oh['id'] ?>"<?= selected($hid, $oh['id']) ?>><?= e($oh['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="a-title">Title</label>
            <input id="a-title" name="title" maxlength="150" required placeholder="e.g. No water on Saturday morning">
        </div>
        <div class="field">
            <label for="a-body">Message</label>
            <textarea id="a-body" name="body" rows="4" maxlength="1000" required></textarea>
        </div>
        <label class="check"><input type="checkbox" name="send_sms" value="1"> Also send by SMS</label>
        <div class="form-actions"><button class="btn" type="submit">Send notice</button></div>
    </form>

    <div>
        <h2>Past notices</h2>
        <?php if (!$list): ?><p class="muted">No notices sent yet.</p><?php endif; ?>
        <ul class="notice-list">
            <?php foreach ($list as $a): ?>
                <li class="card notice">
                    <div class="notice__head"><b><?= e($a['title']) ?></b><time class="muted small"><?= e(fmt_date($a['created_at'], 'j M Y')) ?></time></div>
                    <p><?= nl2br(e($a['body'])) ?></p>
                    <p class="muted small"><?= e($a['hostel_name']) ?> · <?= (int) $a['recipients'] ?> resident<?= $a['recipients'] == 1 ? '' : 's' ?><?= $a['sent_sms'] ? ' · SMS sent' : '' ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

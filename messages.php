<?php
// Feature 7: in-app chat between students and hostel owners (no agents in between).
// Sending a message reloads the page. Press "Refresh" to see new replies.
require __DIR__ . '/includes/functions.php';

$me = require_login('student', 'owner');
$uid = (int) $me['id'];

if (is_post()) {
    csrf_check();

    // Student starts (or reopens) a chat from a hostel page
    if (input('start_hostel') !== '') {
        if ($me['role'] !== 'student') abort(403, 'Only students can start a chat.');
        $hostel = row("SELECT id, owner_id FROM hostels WHERE id = ? AND status = 'verified'", [(int) input('start_hostel')]);
        if (!$hostel) abort(404, 'Hostel not found.');
        q('INSERT IGNORE INTO conversations (hostel_id, student_id, owner_id) VALUES (?, ?, ?)', [$hostel['id'], $uid, $hostel['owner_id']]);
        $cid = (int) val('SELECT id FROM conversations WHERE hostel_id = ? AND student_id = ?', [$hostel['id'], $uid]);
        redirect('messages.php?c=' . $cid . '#latest');
    }

    // Send a message, then reload the conversation at the newest message
    $conv = my_conversation((int) input('c'), $uid);
    $body = mb_substr(input('body'), 0, 2000);
    if ($conv && $body !== '') {
        send_message($conv, $uid, $body);
    }
    redirect('messages.php?c=' . (int) input('c') . '#latest');
}

// List of my conversations
$convs = rows('SELECT c.*, h.name AS hostel_name,
        CASE WHEN c.student_id = ? THEN o.full_name ELSE s.full_name END AS other_name,
        (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
        (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> ? AND m.is_read = 0) AS unread
    FROM conversations c JOIN hostels h ON h.id = c.hostel_id
    JOIN users s ON s.id = c.student_id JOIN users o ON o.id = c.owner_id
    WHERE c.student_id = ? OR c.owner_id = ?
    ORDER BY c.last_message_at DESC', [$uid, $uid, $uid, $uid]);

$active = null;
$thread = [];
if (input('c') !== '') {
    $active = my_conversation((int) input('c'), $uid);
    if (!$active) abort(404, 'Conversation not found.');
    q('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id <> ?', [$active['id'], $uid]);
    $thread = rows('SELECT * FROM messages WHERE conversation_id = ? ORDER BY id', [$active['id']]);
    foreach ($convs as &$c) if ((int) $c['id'] === (int) $active['id']) $c['unread'] = 0;
    unset($c);
}

$page_title = 'Messages';
$nav = 'messages';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head">
    <h1>Messages</h1>
</section>

<section class="container chat-layout<?= $active ? ' has-active' : '' ?>">
    <aside class="chat-list card">
        <?php if (!$convs): ?>
            <p class="muted pad"><?= $me['role'] === 'student' ? 'No chats yet. Open a hostel and press "Message the owner".' : 'No messages from students yet.' ?></p>
        <?php endif; ?>
        <?php foreach ($convs as $c): ?>
            <a class="chat-item<?= $active && (int) $active['id'] === (int) $c['id'] ? ' is-active' : '' ?>" href="<?= e(url('messages.php?c=' . $c['id'] . '#latest')) ?>">
                <span class="avatar"><?= e(mb_substr($c['other_name'], 0, 1)) ?></span>
                <span class="chat-item__text">
                    <b><?= e($c['other_name']) ?></b>
                    <small><?= e($c['hostel_name']) ?></small>
                    <span class="muted small"><?= e(mb_strimwidth((string) $c['last_body'], 0, 60, '…')) ?></span>
                </span>
                <?php if ($c['unread']): ?><span class="count"><?= (int) $c['unread'] ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </aside>

    <div class="chat-panel card">
        <?php if (!$active): ?>
            <div class="empty-state"><?= icon('chat') ?><p>Choose a conversation.</p></div>
        <?php else: ?>
            <header class="chat-head">
                <a class="chat-back" href="<?= e(url('messages.php')) ?>"><?= icon('left') ?><span class="sr-only">Back</span></a>
                <div>
                    <b><?= e($uid === (int) $active['student_id'] ? $active['owner_name'] . ' (owner)' : $active['student_name'] . ' (student)') ?></b>
                    <a class="small" href="<?= e(url('hostel.php?id=' . $active['hostel_id'])) ?>"><?= e($active['hostel_name']) ?></a>
                </div>
                <a class="btn btn--ghost btn--sm chat-refresh" href="<?= e(url('messages.php?c=' . $active['id'] . '#latest')) ?>">Refresh</a>
            </header>
            <div class="chat-thread">
                <?php foreach ($thread as $i => $m): ?>
                    <div<?= $i === count($thread) - 1 ? ' id="latest"' : '' ?> class="msg <?= (int) $m['sender_id'] === $uid ? 'msg--mine' : 'msg--theirs' ?>">
                        <p><?= nl2br(e($m['body'])) ?></p>
                        <time><?= e(fmt_date($m['created_at'], 'j M, H:i')) ?></time>
                    </div>
                <?php endforeach; ?>
            </div>
            <form method="post" class="chat-form" id="<?= $thread ? 'chat-form' : 'latest' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="c" value="<?= (int) $active['id'] ?>">
                <label class="sr-only" for="body">Message</label>
                <textarea id="body" name="body" rows="1" maxlength="2000" placeholder="Type a message…" required></textarea>
                <button class="btn" type="submit">Send</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

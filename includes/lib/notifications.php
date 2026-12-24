<?php
/**
 * HostelFinder GH - Notifications (bell, SMS, e-mail), move-in reminders and chat messages.
 * Loaded by includes/functions.php (do not open this file directly).
 */

/* =========================================================
   Notifications (in-app + SMS + e-mail)
   ========================================================= */

/**
 * Notify a user. 'app' = bell icon on the site, 'sms' and 'email' go through send_sms()/send_email().
 * $link is a site page such as "bookings.php".
 */
function notify(
    int $userId,
    string $message,
    string $link = '',
    array $channels = ['app'],
    string $smsType = 'transactional',
    ?int $bookingId = null,
    ?string $idempotencyKey = null
): void
{
    q('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)', [$userId, $message, $link]);

    if (!array_intersect(['sms', 'email'], $channels)) {
        return;
    }
    $u = row('SELECT full_name, email, phone FROM users WHERE id = ?', [$userId]);
    if (!$u) {
        return;
    }
    if (in_array('sms', $channels, true)) {
        send_sms($userId, $u['phone'], APP_NAME . ': ' . $message, $smsType, $idempotencyKey, $bookingId);
    }
    if (in_array('email', $channels, true)) {
        $body = "Hello {$u['full_name']},\n\n{$message}\n\n";
        if ($link !== '' && !empty($_SERVER['HTTP_HOST'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $body .= "Open: {$scheme}://{$_SERVER['HTTP_HOST']}" . url($link) . "\n\n";
        }
        $body .= "- " . APP_NAME;
        send_email($userId, $u['email'], $message, $body);
    }
}

function notify_admins(string $message, string $link = ''): void
{
    foreach (rows("SELECT id FROM users WHERE role = 'admin' AND is_active = 1") as $a) {
        notify((int) $a['id'], $message, $link, ['app', 'email']);
    }
}

/** Queue an SMS in the shared outbox. It is sent right after the page finishes (see sms_send_after_page()). */
function send_sms(
    ?int $userId,
    string $phone,
    string $message,
    string $messageType = 'transactional',
    ?string $idempotencyKey = null,
    ?int $bookingId = null
): void
{
    $message = str_replace('GH₵', 'GHS', $message);   // the cedi sign would double the SMS cost
    try {
        sms_enqueue($userId, $phone, $message, $messageType, $idempotencyKey, $bookingId);
    } catch (PDOException $e) {
        error_log('SMS could not be queued because of a database error.');
    } catch (RuntimeException $e) {
        error_log('SMS could not be queued because its configuration or action link is invalid.');
    } catch (InvalidArgumentException $e) {
        error_log('SMS could not be queued because its message or type is invalid.');
    }
}

function send_email(int $userId, string $to, string $subject, string $body): void
{
    $status = 'simulated';
    if (NOTIFY_LIVE) {
        $headers = 'From: ' . APP_NAME . ' <' . MAIL_FROM . ">\r\nContent-Type: text/plain; charset=UTF-8";
        $status = @mail($to, APP_NAME . ' - ' . $subject, $body, $headers) ? 'sent' : 'failed';
    }
    q('INSERT INTO notification_outbox (user_id, channel, recipient, subject, message, status) VALUES (?, ?, ?, ?, ?, ?)',
        [$userId, 'email', $to, $subject, $body, $status]);
}

/** Remind students whose move-in date is within the next 3 days. Returns how many were reminded. */
function send_move_in_reminders(): int
{
    $due = rows("SELECT b.id, b.reference, b.student_id, b.move_in_date, h.name AS hostel_name, h.contact_phone
        FROM bookings b JOIN hostels h ON h.id = b.hostel_id
        WHERE b.status = 'confirmed' AND b.reminder_sent = 0 AND b.move_in_date BETWEEN ? AND ?",
        [date('Y-m-d'), date('Y-m-d', strtotime('+3 days'))]);
    foreach ($due as $b) {
        notify((int) $b['student_id'],
            "Reminder: you move into {$b['hostel_name']} on " . fmt_date($b['move_in_date'], 'D j M') . " (booking {$b['reference']}). Owner: {$b['contact_phone']}.",
            'bookings.php', ['app', 'sms', 'email'], 'booking_status', (int) $b['id'],
            'move-in-reminder:' . $b['id']);
        q('UPDATE bookings SET reminder_sent = 1 WHERE id = ?', [$b['id']]);
    }
    return count($due);
}

/* =========================================================
   Chat
   ========================================================= */

/** Conversation the given user takes part in, or null. */
function my_conversation(int $cid, int $uid): ?array
{
    return row('SELECT c.*, h.name AS hostel_name, s.full_name AS student_name, o.full_name AS owner_name
        FROM conversations c JOIN hostels h ON h.id = c.hostel_id
        JOIN users s ON s.id = c.student_id JOIN users o ON o.id = c.owner_id
        WHERE c.id = ? AND (c.student_id = ? OR c.owner_id = ?)', [$cid, $uid, $uid]);
}

/** Save a message and notify the other person (once, until they read it). */
function send_message(array $conv, int $uid, string $body): int
{
    $other = $uid === (int) $conv['student_id'] ? (int) $conv['owner_id'] : (int) $conv['student_id'];
    $hadUnread = (int) val('SELECT COUNT(*) FROM messages WHERE conversation_id = ? AND sender_id = ? AND is_read = 0', [$conv['id'], $uid]);
    q('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)', [$conv['id'], $uid, $body]);
    $id = (int) db()->lastInsertId();
    q('UPDATE conversations SET last_message_at = NOW() WHERE id = ?', [$conv['id']]);
    if (!$hadUnread) {
        $from = $uid === (int) $conv['student_id'] ? $conv['student_name'] : $conv['owner_name'];
        notify($other, "New message from {$from} about {$conv['hostel_name']}.", 'messages.php?c=' . $conv['id'] . '#latest');
    }
    return $id;
}

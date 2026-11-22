<?php
// Feature 6: save a review (only students with a confirmed stay at the hostel)
require __DIR__ . '/includes/functions.php';

$me = require_login('student');
if (!is_post()) {
    redirect('hostels.php');
}
csrf_check();

$hostelId = (int) input('hostel_id');
$rating = (int) input('rating');
$comment = input('comment');

$hostel = row("SELECT id, name, owner_id FROM hostels WHERE id = ? AND status = 'verified'", [$hostelId]);
if (!$hostel) {
    abort(404, 'Hostel not found.');
}
$stayed = val("SELECT 1 FROM bookings WHERE student_id = ? AND hostel_id = ? AND status = 'confirmed' AND move_in_date <= ? LIMIT 1",
    [$me['id'], $hostelId, date('Y-m-d')]);

if (!$stayed) {
    flash('error', 'Only students who have stayed at this hostel can review it.');
} elseif ($rating < 1 || $rating > 5 || mb_strlen($comment) < 10) {
    flash('error', 'Choose 1 to 5 stars and write at least a short sentence.');
} else {
    $existing = val('SELECT id FROM reviews WHERE hostel_id = ? AND student_id = ?', [$hostelId, $me['id']]);
    q('INSERT INTO reviews (hostel_id, student_id, rating, comment) VALUES (?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()',
        [$hostelId, $me['id'], $rating, mb_substr($comment, 0, 1000)]);
    if (!$existing) {
        notify((int) $hostel['owner_id'], "{$me['full_name']} gave {$hostel['name']} {$rating} star" . ($rating > 1 ? 's' : '') . '.', 'hostel.php?id=' . $hostelId . '#reviews');
    }
    flash('success', 'Thank you! Your review is now live.');
}
redirect('hostel.php?id=' . $hostelId . '#reviews');

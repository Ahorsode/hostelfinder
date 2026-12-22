<?php
/**
 * HostelFinder GH - booking actions shared by booking pages and SMS action links.
 * Loaded by includes/functions.php (do not open this file directly).
 */

function cancel_student_booking(int $bookingId, array $student): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $booking = row("SELECT b.*, h.owner_id, h.name AS hostel_name
            FROM bookings b JOIN hostels h ON h.id = b.hostel_id
            WHERE b.id = ? AND b.student_id = ? FOR UPDATE", [$bookingId, $student['id']]);
        $cancellable = $booking && (in_array($booking['status'], ['awaiting_payment', 'pending'], true)
            || ($booking['status'] === 'confirmed' && $booking['move_in_date'] > date('Y-m-d')));
        if (!$cancellable) {
            $pdo->rollBack();
            return null;
        }

        q("UPDATE bookings SET status = 'cancelled', cancelled_by = 'student' WHERE id = ?", [$booking['id']]);
        if ($booking['status'] === 'confirmed') {
            q('UPDATE room_types SET available_beds = available_beds + 1 WHERE id = ?', [$booking['room_type_id']]);
        }
        $pdo->commit();

        if ($booking['status'] !== 'awaiting_payment') {
            notify((int) $booking['owner_id'],
                "{$student['full_name']} cancelled booking {$booking['reference']} at {$booking['hostel_name']}.",
                'owner/bookings.php', ['app', 'sms'], 'transactional', null,
                'student-cancelled:' . $booking['id']);
        }
        return $booking['reference'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

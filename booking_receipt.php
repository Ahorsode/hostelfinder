<?php
// Feature 10: the student downloads a PDF receipt for the commitment fee paid online
require __DIR__ . '/includes/functions.php';

$me = require_login('student');
$b = row("SELECT b.*, h.name AS hostel_name, h.address, h.area, h.contact_phone, r.name AS room_name,
        p.method, p.amount, p.reference AS pay_ref, p.created_at AS paid_at
    FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN room_types r ON r.id = b.room_type_id
    JOIN payments p ON p.booking_id = b.id AND p.status = 'successful'
    WHERE b.reference = ? AND b.student_id = ? ORDER BY p.id DESC LIMIT 1", [input('ref'), $me['id']]);
if (!$b) {
    abort(404, 'Receipt not found.');
}

download_receipt([
    'title'   => 'Commitment fee receipt',
    'number'  => $b['pay_ref'],
    'date'    => fmt_date($b['paid_at']),
    'from'    => $b['hostel_name'],
    'address' => $b['address'] . ', ' . $b['area'] . ' - ' . $b['contact_phone'],
    'amount'  => money($b['amount']),
    'payer'   => $me['full_name'],
    'rows'    => [
        'Booking reference'  => $b['reference'],
        'Booking status'     => ucfirst(str_replace('_', ' ', $b['status'])),
        'Room'               => $b['room_name'],
        'Move-in date'       => fmt_date($b['move_in_date']),
        'Paid with'          => RENT_METHODS[$b['method']] ?? $b['method'],
        'Price for the year' => money($b['room_price']),
        'Balance at move-in' => money($b['room_price'] - $b['amount']),
    ],
    'note'    => 'Issued through ' . APP_NAME . ' on ' . date('j M Y, H:i') . '.'
        . (PAYMENT_MODE === 'sandbox' ? ' Payments run in sandbox mode: no real money was charged.' : ''),
]);

<?php
/*
 * Hostel management: add a resident (walk-in, or check in an online booking) or edit one.
 *   resident_form.php              -> new walk-in resident
 *   resident_form.php?booking=ID   -> check in a student who booked online
 *   resident_form.php?id=ID        -> edit a resident
 * Add &hostel=ID to choose the hostel first: the form then only lists that hostel's room types and rooms.
 */
require __DIR__ . '/../includes/functions.php';

$me = require_login('owner');
$uid = (int) $me['id'];

$resident = input('id') !== '' ? owner_resident_or_404((int) input('id')) : null;
$booking = null;
if (!$resident && input('booking') !== '') {
    $booking = row("SELECT b.*, u.full_name, u.phone, u.email, c.short_name AS campus_short, h.name AS hostel_name, t.name AS room_name,
            (SELECT p.reference FROM payments p WHERE p.booking_id = b.id AND p.status = 'successful' ORDER BY p.id DESC LIMIT 1) AS pay_ref
        FROM bookings b JOIN users u ON u.id = b.student_id JOIN hostels h ON h.id = b.hostel_id JOIN room_types t ON t.id = b.room_type_id
        LEFT JOIN campuses c ON c.id = u.campus_id
        WHERE b.id = ? AND h.owner_id = ? AND b.status = 'confirmed'", [(int) input('booking'), $uid]);
    if (!$booking) abort(404, 'Confirmed booking not found.');
    $already = val('SELECT id FROM residents WHERE booking_id = ?', [$booking['id']]);
    if ($already) {
        flash('info', $booking['full_name'] . ' is already checked in.');
        redirect('owner/resident.php?id=' . $already);
    }
}

$hostels = owner_hostels();
if (!$hostels) {
    flash('error', 'Add a hostel before adding residents.');
    redirect('owner/hostel_edit.php');
}
$types = rows('SELECT t.* FROM room_types t JOIN hostels h ON h.id = t.hostel_id WHERE h.owner_id = ? ORDER BY t.hostel_id, t.price_per_year', [$uid]);
$rooms = rows("SELECT rm.*, (SELECT COUNT(*) FROM residents r WHERE r.room_id = rm.id AND r.status = 'active') AS occupied
    FROM rooms rm JOIN hostels h ON h.id = rm.hostel_id WHERE h.owner_id = ? ORDER BY rm.room_number", [$uid]);
$typeById = array_column($types, null, 'id');
$roomById = array_column($rooms, null, 'id');

// Default values for the form
$v = [
    'hostel_id'      => $booking['hostel_id'] ?? (selected_hostel() ?: ($resident['hostel_id'] ?? (count($hostels) === 1 ? $hostels[0]['id'] : ''))),
    'room_type_id'   => $resident['room_type_id'] ?? $booking['room_type_id'] ?? '',
    'room_id'        => $resident['room_id'] ?? '',
    'full_name'      => $resident['full_name'] ?? $booking['full_name'] ?? '',
    'phone'          => $resident['phone'] ?? $booking['phone'] ?? '',
    'email'          => $resident['email'] ?? $booking['email'] ?? '',
    'school'         => $resident['school'] ?? $booking['campus_short'] ?? '',
    'guardian_name'  => $resident['guardian_name'] ?? '',
    'guardian_phone' => $resident['guardian_phone'] ?? '',
    'academic_year'  => $resident['academic_year'] ?? academic_year_now(),
    'rent_amount'    => $resident['rent_amount'] ?? $booking['room_price'] ?? '',
    'check_in'       => $resident['check_in'] ?? (isset($booking) ? min($booking['move_in_date'], date('Y-m-d')) : date('Y-m-d')),
    'notes'          => $resident['notes'] ?? '',
    'first_amount'   => '',
    'first_method'   => 'cash',
];
$errors = [];

if (is_post()) {
    csrf_check();
    foreach ($v as $k => $_) {
        $v[$k] = input($k);
    }
    if ($booking) {           // an online booking fixes the hostel and room type
        $v['hostel_id'] = $booking['hostel_id'];
        $v['room_type_id'] = $booking['room_type_id'];
    }
    $hostelId = (int) $v['hostel_id'];
    $typeId = (int) $v['room_type_id'];
    $roomId = (int) $v['room_id'];
    $type = $typeById[$typeId] ?? null;
    $phone = normalize_phone($v['phone']);
    $guardianPhone = $v['guardian_phone'] !== '' ? normalize_phone($v['guardian_phone']) : '';
    $rent = $v['rent_amount'] === '' && $type ? (int) $type['price_per_year'] : (int) $v['rent_amount'];
    $first = (int) $v['first_amount'];

    if (!in_array($hostelId, array_map('intval', array_column($hostels, 'id')), true)) $errors['hostel_id'] = 'Choose one of your hostels.';
    if (!$type || (int) $type['hostel_id'] !== $hostelId) $errors['room_type_id'] = 'Choose a room type in this hostel.';
    if ($roomId) {
        $room = $roomById[$roomId] ?? null;
        $inRoomNow = $resident && (int) $resident['room_id'] === $roomId && $resident['status'] === 'active' ? 1 : 0;
        if (!$room || (int) $room['hostel_id'] !== $hostelId) {
            $errors['room_id'] = 'Choose a room in this hostel.';
        } elseif ((int) $room['room_type_id'] !== $typeId) {
            $errors['room_id'] = 'Room ' . $room['room_number'] . ' is a different room type.';
        } elseif ((int) $room['occupied'] - $inRoomNow >= (int) $room['beds']) {
            $errors['room_id'] = 'Room ' . $room['room_number'] . ' is full (' . $room['beds'] . ' beds).';
        }
    }
    if (mb_strlen($v['full_name']) < 3) $errors['full_name'] = 'Enter the full name.';
    if (!$phone) $errors['phone'] = 'Enter a Ghana phone number.';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid e-mail or leave it empty.';
    if ($guardianPhone === null) $errors['guardian_phone'] = 'Enter a valid phone number or leave it empty.';
    if (!preg_match('/^(\d{4})\/(\d{4})$/', $v['academic_year'], $ym) || (int) $ym[2] !== (int) $ym[1] + 1) $errors['academic_year'] = 'Use the form 2026/2027.';
    if ($rent < 1 || $rent > 500000) $errors['rent_amount'] = 'Enter the rent for the year in cedis.';
    $d = DateTime::createFromFormat('Y-m-d', $v['check_in']);
    if (!$d || $d->format('Y-m-d') !== $v['check_in']) $errors['check_in'] = 'Choose the check-in date.';
    if (!$resident && $first < 0) $errors['first_amount'] = 'Enter 0 or more.';
    if (!$resident && $first > 0 && !isset(RENT_METHODS[$v['first_method']])) $errors['first_amount'] = 'Choose how they paid.';

    // A new walk-in, or a resident moved to another room type, takes a bed from that room type.
    $needsBed = !$booking && (!$resident || ($resident['status'] === 'active' && (int) $resident['room_type_id'] !== $typeId));
    if (!$errors && $needsBed && (int) $type['available_beds'] <= 0) {
        $errors['room_type_id'] = 'No free beds left in "' . $type['name'] . '". Update free beds on the Rooms page first.';
    }

    if (!$errors) {
        $fields = [
            $hostelId, $typeId, $roomId ?: null, $v['full_name'], $phone, $v['email'] ?: null, $v['school'] ?: null,
            $v['guardian_name'] ?: null, $guardianPhone ?: null, $v['academic_year'], $rent, $v['check_in'], mb_substr($v['notes'], 0, 255) ?: null,
        ];
        db()->beginTransaction();
        if ($resident) {
            q('UPDATE residents SET hostel_id = ?, room_type_id = ?, room_id = ?, full_name = ?, phone = ?, email = ?, school = ?,
                   guardian_name = ?, guardian_phone = ?, academic_year = ?, rent_amount = ?, check_in = ?, notes = ? WHERE id = ?',
                array_merge($fields, [$resident['id']]));
            if ($needsBed) {
                q('UPDATE room_types SET available_beds = LEAST(total_beds, available_beds + 1) WHERE id = ?', [$resident['room_type_id']]);
                q('UPDATE room_types SET available_beds = available_beds - 1 WHERE id = ? AND available_beds > 0', [$typeId]);
            }
            $id = (int) $resident['id'];
        } else {
            q('INSERT INTO residents (hostel_id, room_type_id, room_id, full_name, phone, email, school, guardian_name, guardian_phone,
                   academic_year, rent_amount, check_in, notes, booking_id, student_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge($fields, [$booking['id'] ?? null, $booking['student_id'] ?? null]));
            $id = (int) db()->lastInsertId();
            if ($needsBed) {
                q('UPDATE room_types SET available_beds = available_beds - 1 WHERE id = ? AND available_beds > 0', [$typeId]);
            }
        }
        db()->commit();

        if (!$resident) {
            $new = owner_resident_or_404($id);
            if ($booking) {
                // The commitment fee paid on the website counts towards the rent
                q('INSERT INTO rent_payments (resident_id, amount, method, reference, receipt_no, paid_on, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$id, $booking['commitment_fee'], 'online_fee', $booking['pay_ref'], new_receipt_number(), fmt_date($booking['created_at'], 'Y-m-d'), 'Commitment fee paid online']);
                notify((int) $booking['student_id'], "Welcome to {$booking['hostel_name']}! You are checked in" . ($new['room_number'] ? " to room {$new['room_number']}" : '') . '. See your balance and report problems on My hostel.', 'my-hostel.php', ['app', 'sms']);
            }
            if ($first > 0) {
                $new = owner_resident_or_404($id);
                record_rent_payment($new, $first, $v['first_method'], null, $v['check_in'], 'Paid at check-in');
            }
            flash('success', $v['full_name'] . ' is checked in.');
        } else {
            flash('success', 'Resident details saved.');
        }
        redirect('owner/resident.php?id=' . $id);
    }
}

// Only show the room types and rooms of the chosen hostel
$formTypes = array_filter($types, fn($t) => (int) $t['hostel_id'] === (int) $v['hostel_id']);
$formRooms = array_filter($rooms, fn($rm) => (int) $rm['hostel_id'] === (int) $v['hostel_id']);
$hostelName = '';
foreach ($hostels as $oh) {
    if ((int) $oh['id'] === (int) $v['hostel_id']) $hostelName = $oh['name'];
}

$page_title = $resident ? 'Edit ' . $resident['full_name'] : ($booking ? 'Check in ' . $booking['full_name'] : 'Add resident');
$nav = 'manage';
require __DIR__ . '/../includes/header.php';
require APP_ROOT . '/includes/views/resident_form_view.php';
?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

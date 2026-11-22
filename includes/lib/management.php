<?php
/**
 * HostelFinder GH - Hostel management (owner side): hostel switcher, residents, rooms, rent and receipts.
 * Loaded by includes/functions.php (do not open this file directly).
 */

/* =========================================================
   Hostel management (owner side)
   ========================================================= */

/** The logged-in owner's hostels (id + name). */
function owner_hostels(): array
{
    static $list = null;
    return $list ?? ($list = rows('SELECT id, name FROM hostels WHERE owner_id = ? ORDER BY name', [user_id()]));
}

/** Hostel chosen in the management switcher (?hostel=ID). 0 means "all my hostels". */
function selected_hostel(): int
{
    $id = (int) input('hostel');
    return in_array($id, array_map('intval', array_column(owner_hostels(), 'id')), true) ? $id : 0;
}

/** SQL piece + params limiting a query to the owner's hostels, or one of them. */
function hostel_scope(string $column, int $hostelId): array
{
    if ($hostelId) {
        return ["$column = ?", [$hostelId]];
    }
    return ["$column IN (SELECT id FROM hostels WHERE owner_id = ?)", [user_id()]];
}

/** Academic year that is running now, e.g. "2026/2027" (the year starts in August). */
function academic_year_now(): string
{
    $y = (int) date('Y') - ((int) date('n') < 8 ? 1 : 0);
    return $y . '/' . ($y + 1);
}

function repair_badge(string $status): string
{
    $labels = ['open' => 'New', 'in_progress' => 'In progress', 'resolved' => 'Fixed'];
    return '<span class="badge badge--' . e($status) . '">' . e($labels[$status] ?? $status) . '</span>';
}

function new_receipt_number(): string
{
    do {
        $no = 'RC-' . random_int(100000, 999999);
    } while (val('SELECT id FROM rent_payments WHERE receipt_no = ?', [$no]));
    return $no;
}

/** SQL expression: rent still owed by resident r. */
function balance_sql(): string
{
    return '(r.rent_amount - (SELECT COALESCE(SUM(p.amount), 0) FROM rent_payments p WHERE p.resident_id = r.id))';
}

/** A resident in one of the owner's hostels, with room, hostel and balance, or a 404. */
function owner_resident_or_404(int $id): array
{
    $r = row('SELECT r.*, ' . balance_sql() . ' AS balance, h.name AS hostel_name, t.name AS room_type_name, rm.room_number
        FROM residents r JOIN hostels h ON h.id = r.hostel_id JOIN room_types t ON t.id = r.room_type_id
        LEFT JOIN rooms rm ON rm.id = r.room_id
        WHERE r.id = ? AND h.owner_id = ?', [$id, user_id()]);
    if (!$r) {
        abort(404, 'Resident not found in your hostels.');
    }
    return $r;
}

/** Rooms of a hostel with how many active residents are in each. */
function rooms_with_occupancy(int $hostelId, ?int $roomTypeId = null): array
{
    $sql = "SELECT rm.*, t.name AS type_name,
            (SELECT COUNT(*) FROM residents r WHERE r.room_id = rm.id AND r.status = 'active') AS occupied
        FROM rooms rm JOIN room_types t ON t.id = rm.room_type_id WHERE rm.hostel_id = ?";
    $params = [$hostelId];
    if ($roomTypeId) {
        $sql .= ' AND rm.room_type_id = ?';
        $params[] = $roomTypeId;
    }
    return rows($sql . ' ORDER BY rm.room_number', $params);
}

/** Record a rent payment and tell the resident. Returns the receipt number. */
function record_rent_payment(array $resident, int $amount, string $method, ?string $reference, string $paidOn, ?string $note): string
{
    $receipt = new_receipt_number();
    q('INSERT INTO rent_payments (resident_id, amount, method, reference, receipt_no, paid_on, note) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$resident['id'], $amount, $method, $reference, $receipt, $paidOn, $note]);
    $balance = (int) val('SELECT ' . balance_sql() . ' FROM residents r WHERE r.id = ?', [$resident['id']]);
    $text = APP_NAME . ': ' . money($amount) . " received from {$resident['full_name']} at {$resident['hostel_name']}. Receipt {$receipt}. "
        . ($balance > 0 ? 'Balance: ' . money($balance) . '.' : 'Rent fully paid. Thank you!');
    if ($resident['student_id']) {
        notify((int) $resident['student_id'], $text, 'my-hostel.php');
    }
    send_sms($resident['student_id'] ? (int) $resident['student_id'] : null, $resident['phone'], $text);
    return $receipt;
}

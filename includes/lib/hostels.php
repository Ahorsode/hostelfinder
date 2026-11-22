<?php
/**
 * HostelFinder GH - Hostel lists, the comparison list and photo uploads.
 * Loaded by includes/functions.php (do not open this file directly).
 */

/* =========================================================
   Hostels
   ========================================================= */

/** SQL columns shared by hostel lists (cards, compare, dashboards). */
function hostel_summary_columns(): string
{
    return "h.*, c.name AS campus_name, c.short_name AS campus_short,
        (SELECT MIN(r.price_per_year) FROM room_types r WHERE r.hostel_id = h.id) AS min_price,
        (SELECT MAX(r.price_per_year) FROM room_types r WHERE r.hostel_id = h.id) AS max_price,
        (SELECT COALESCE(SUM(r.available_beds), 0) FROM room_types r WHERE r.hostel_id = h.id) AS beds_left,
        (SELECT ROUND(AVG(v.rating), 1) FROM reviews v WHERE v.hostel_id = h.id) AS avg_rating,
        (SELECT COUNT(*) FROM reviews v WHERE v.hostel_id = h.id) AS review_count,
        (SELECT i.file_path FROM hostel_images i WHERE i.hostel_id = h.id AND i.kind = 'photo' ORDER BY i.id LIMIT 1) AS cover";
}

function hostel_amenities(int $hostelId): array
{
    return array_column(rows('SELECT amenity FROM hostel_amenities WHERE hostel_id = ?', [$hostelId]), 'amenity');
}

/** Hostel that belongs to the logged-in owner, or a 404. */
function owner_hostel_or_404(int $hostelId): array
{
    $h = row('SELECT * FROM hostels WHERE id = ? AND owner_id = ?', [$hostelId, user_id()]);
    if (!$h) {
        abort(404, 'Hostel not found in your account.');
    }
    return $h;
}

function campuses(): array
{
    static $list = null;
    return $list ?? ($list = rows('SELECT * FROM campuses ORDER BY name'));
}

/** Count one view per visitor per hostel per day (used by owner analytics). */
function record_hostel_view(int $hostelId): void
{
    $key = $hostelId . '@' . date('Y-m-d');
    if (!empty($_SESSION['viewed'][$key])) {
        return;
    }
    $_SESSION['viewed'][$key] = true;
    q('INSERT INTO hostel_views (hostel_id, view_date, views) VALUES (?, ?, 1)
       ON DUPLICATE KEY UPDATE views = views + 1', [$hostelId, date('Y-m-d')]);
}

/* =========================================================
   Comparison list (stored in the session, max 3 hostels)
   ========================================================= */

function compare_ids(): array
{
    return array_map('intval', $_SESSION['compare'] ?? []);
}

function in_compare(int $hostelId): bool
{
    return in_array($hostelId, compare_ids(), true);
}

/** The little "Compare" toggle button used on cards and the hostel page. */
function compare_button(int $hostelId, string $extraClass = ''): string
{
    $on = in_compare($hostelId);
    return '<form method="post" action="' . e(url('compare.php')) . '" class="inline">' . csrf_field()
        . '<input type="hidden" name="action" value="' . ($on ? 'remove' : 'add') . '">'
        . '<input type="hidden" name="id" value="' . $hostelId . '">'
        . '<input type="hidden" name="return" value="' . e(current_path()) . '">'
        . '<button class="btn btn--ghost btn--sm ' . e($extraClass) . ($on ? ' is-on' : '') . '" type="submit">'
        . icon($on ? 'check' : 'columns') . ($on ? 'In compare' : 'Compare') . '</button></form>';
}

/* =========================================================
   Uploads
   ========================================================= */

/**
 * Save one uploaded photo safely. Only real JPG / PNG / WEBP images are accepted,
 * and the file gets a random name so nobody can upload a script.
 * Returns the path relative to the site root (e.g. "uploads/hostels/ab12.jpg").
 */
function save_uploaded_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $msg = [
            UPLOAD_ERR_INI_SIZE   => 'The file is larger than the server allows.',
            UPLOAD_ERR_FORM_SIZE  => 'The file is too large.',
            UPLOAD_ERR_PARTIAL    => 'The upload did not finish. Try again.',
            UPLOAD_ERR_NO_FILE    => 'Choose a file first.',
        ];
        throw new RuntimeException($msg[$file['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'Upload failed.');
    }
    if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
        throw new RuntimeException('Each photo must be smaller than ' . MAX_UPLOAD_MB . ' MB.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Only JPG, PNG or WEBP photos are allowed.');
    }
    $dir = APP_ROOT . '/uploads/hostels';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = bin2hex(random_bytes(10)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Could not save the photo on the server.');
    }
    return 'uploads/hostels/' . $name;
}

/** Turn $_FILES['photos'] (multiple) into a simple list of files. */
function uploaded_files(string $field): array
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return empty($_FILES[$field]['name']) ? [] : [$_FILES[$field]];
    }
    $list = [];
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($name === '') {
            continue;
        }
        $list[] = [
            'name'     => $name,
            'type'     => $_FILES[$field]['type'][$i],
            'tmp_name' => $_FILES[$field]['tmp_name'][$i],
            'error'    => $_FILES[$field]['error'][$i],
            'size'     => $_FILES[$field]['size'][$i],
        ];
    }
    return $list;
}

function delete_uploaded_file(string $path): void
{
    // Only ever delete owner uploads, never demo pictures or code.
    if (strpos($path, 'uploads/hostels/') === 0 && strpos($path, '..') === false) {
        $full = APP_ROOT . '/' . $path;
        if (is_file($full)) {
            unlink($full);
        }
    }
}

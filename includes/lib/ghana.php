<?php
/**
 * HostelFinder GH - Ghana-specific helpers: phone numbers, digital addresses, distance, fees, YouTube and Maps links.
 * Loaded by includes/functions.php (do not open this file directly).
 */

/* =========================================================
   Ghana-specific helpers
   ========================================================= */

/** Accepts 024 123 4567, +233241234567, 233241234567 -> returns 0241234567, or null if invalid. */
function normalize_phone(string $phone): ?string
{
    $p = preg_replace('/[\s\-()]/', '', $phone);
    if (strpos($p, '+233') === 0) {
        $p = '0' . substr($p, 4);
    } elseif (strpos($p, '233') === 0 && strlen($p) === 12) {
        $p = '0' . substr($p, 3);
    }
    return preg_match('/^0[2-5]\d{8}$/', $p) ? $p : null;
}

function mask_phone(string $phone): string
{
    return substr($phone, 0, 3) . '****' . substr($phone, -3);
}

/** GhanaPost GPS digital address, e.g. GA-183-8164 or AK-039-5028. */
function normalize_digital_address(string $code): ?string
{
    $c = strtoupper(preg_replace('/\s+/', '', $code));
    if (preg_match('/^([A-Z]{2})-?(\d{3,4})-?(\d{3,4})$/', $c, $m)) {
        return $m[1] . '-' . $m[2] . '-' . $m[3];
    }
    return null;
}

/** Straight-line distance between two GPS points in km (Haversine formula). */
function distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return round($r * 2 * asin(sqrt($a)), 2);
}

/** "0.8 km · about 10 min walk" */
function distance_label($km): string
{
    $km = (float) $km;
    $text = number_format($km, 1) . ' km';
    if ($km <= 3) {
        $text .= ' · about ' . max(1, (int) round($km / 5 * 60)) . ' min walk';
    }
    return $text;
}

function commitment_fee(int $price): int
{
    $fee = (int) round($price * COMMITMENT_FEE_PERCENT / 100);
    return min($price, max(MIN_COMMITMENT_FEE, $fee));
}

function random_code(int $length): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

/** YouTube link -> privacy-friendly embed URL, or null. */
function youtube_embed(?string $link): ?string
{
    if ($link && preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $link, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    return null;
}

function google_map_embed($lat, $lng): string
{
    return 'https://maps.google.com/maps?q=' . rawurlencode($lat . ',' . $lng) . '&z=15&output=embed';
}

function google_directions($fromLat, $fromLng, $toLat, $toLng): string
{
    return 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode($fromLat . ',' . $fromLng)
        . '&destination=' . rawurlencode($toLat . ',' . $toLng) . '&travelmode=walking';
}

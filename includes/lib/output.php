<?php
/**
 * HostelFinder GH - HTML output helpers: escaping, money, dates, stars, badges, icons, menu links.
 * Loaded by includes/functions.php (do not open this file directly).
 */

/* =========================================================
   Output helpers
   ========================================================= */

/** Escape text for HTML. Use it for EVERYTHING that came from a user or the database. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return 'GH₵ ' . number_format((float) $amount);
}

function fmt_date(?string $date, string $format = 'j M Y'): string
{
    return $date ? date($format, strtotime($date)) : '';
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' h ago';
    if ($diff < 604800) return floor($diff / 86400) . ' d ago';
    return fmt_date($datetime);
}

function old(string $key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_scalar($v) ? $v : $default;
}

/** A text value from the query string or form, always a string (never an array). */
function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_scalar($v) ? trim((string) $v) : $default;
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked(bool $on): string
{
    return $on ? ' checked' : '';
}

/** Five stars, filled to the nearest half. */
function stars(?float $rating, string $size = ''): string
{
    $rating = (float) $rating;
    $html = '<span class="stars ' . e($size) . '" aria-label="' . e(number_format($rating, 1)) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $cls = $rating >= $i - 0.25 ? 'on' : ($rating >= $i - 0.75 ? 'half' : '');
        $html .= '<span class="star ' . $cls . '">' . icon('star') . '</span>';
    }
    return $html . '</span>';
}

/** Coloured status label. $for = 'hostel' changes the wording of "pending". */
function status_badge(string $status, string $for = 'booking'): string
{
    $labels = [
        'awaiting_payment' => 'Awaiting payment',
        'pending'          => 'Awaiting owner',
        'confirmed'        => 'Confirmed',
        'cancelled'        => 'Cancelled',
        'verified'         => 'Verified',
        'rejected'         => 'Rejected',
        'suspended'        => 'Suspended',
        'successful'       => 'Successful',
        'failed'           => 'Failed',
        'simulated'        => 'Simulated',
        'queued'           => 'Queued',
        'sending'          => 'Sending',
        'sent'             => 'Sent',
        'unknown'          => 'Unknown outcome',
    ];
    if ($for === 'hostel') {
        $labels['pending'] = 'Awaiting verification';
    }
    return '<span class="badge badge--' . e($status) . '">' . e($labels[$status] ?? ucfirst($status)) . '</span>';
}

/** Small inline SVG icons (Feather-style line icons). */
function icon(string $name, string $class = ''): string
{
    static $paths = [
        'search'  => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'pin'     => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'star'    => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'check'   => '<polyline points="20 6 9 17 4 12"/>',
        'x'       => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'chat'    => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'bell'    => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>',
        'home'    => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'user'    => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'menu'    => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'columns' => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/>',
        'phone'   => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'compass' => '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
        'eye'     => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'wallet'  => '<rect x="2" y="6" width="20" height="14" rx="2"/><path d="M16 13h2"/><path d="M2 10h20"/><path d="M6 6V4h12v2"/>',
        'calendar'=> '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'bed'     => '<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>',
        'camera'  => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'chart'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'plus'    => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'arrow'   => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'left'    => '<polyline points="15 18 9 12 15 6"/>',
        'right'   => '<polyline points="9 18 15 12 9 6"/>',
        'pause'   => '<rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>',
        'play'    => '<polygon points="5 3 19 12 5 21 5 3"/>',
        'mail'    => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
    ];
    $p = $paths[$name] ?? $paths['check'];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** <link> tags for the CSS files, one per part of the site. The order matters: later files win. */
function stylesheet_links(): string
{
    $files = ['base', 'layout', 'home', 'search', 'hostel', 'booking', 'messages', 'dashboards', 'auth', 'responsive', 'management'];
    $html = '';
    foreach ($files as $f) {
        $html .= '<link rel="stylesheet" href="' . e(asset('assets/css/' . $f . '.css')) . '">' . "
";
    }
    return $html;
}

/** Image URL with a fallback picture when a file is missing. */
function img_url(?string $path): string
{
    if ($path && is_file(APP_ROOT . '/' . $path)) {
        return url($path);
    }
    return url('assets/img/no-photo.svg');
}

/* =========================================================
   Header helpers
   ========================================================= */

function nav_link(string $href, string $label, string $key, string $current, int $count = 0): string
{
    $cls = $key === $current ? ' class="is-active"' : '';
    $badge = $count > 0 ? ' <span class="count">' . $count . '</span>' : '';
    return '<a href="' . e(url($href)) . '"' . $cls . '>' . e($label) . $badge . '</a>';
}

function unread_notifications(int $userId): int
{
    return (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

function unread_messages(int $userId): int
{
    return (int) val('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id
        WHERE m.is_read = 0 AND m.sender_id <> ? AND (c.student_id = ? OR c.owner_id = ?)', [$userId, $userId, $userId]);
}

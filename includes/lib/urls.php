<?php
/**
 * HostelFinder GH - Links, the current page and safe redirects.
 * Loaded by includes/functions.php (do not open this file directly).
 */

/* =========================================================
   URLs and redirects
   ========================================================= */

/** Folder the site lives in, e.g. "/hostelfinder" on XAMPP or "" with php -S. */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (BASE_URL !== '') {
        return $base = rtrim(BASE_URL, '/');
    }
    $base = '';
    $script = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $root   = str_replace('\\', '/', APP_ROOT);
    $name   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if ($script !== '' && stripos($script, $root) === 0) {
        $rel = substr($script, strlen($root));             // e.g. "/owner/index.php"
        if ($rel !== '' && strlen($name) >= strlen($rel) && strcasecmp(substr($name, -strlen($rel)), $rel) === 0) {
            $base = substr($name, 0, -strlen($rel));
        }
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = APP_ROOT . '/' . $path;
    $v = is_file($file) ? filemtime($file) : 1;   // cache-busting after edits
    return url($path) . '?v=' . $v;
}

/** Current page path relative to the site root, e.g. "hostel.php?id=3". */
function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $base = base_path();
    if ($base !== '' && stripos($uri, $base) === 0) {
        $uri = substr($uri, strlen($base));
    }
    return ltrim($uri, '/');
}

/** Only allow redirects to pages of this site (stops "open redirect" tricks). */
function safe_local_path(?string $path, string $fallback = 'index.php'): string
{
    $path = (string) $path;
    if ($path === '' || strpos($path, '//') !== false || strpos($path, '\\') !== false || strpos($path, '..') !== false
        || !preg_match('~^[A-Za-z0-9_\-/]+\.php([?#][^\s]*)?$~', $path)) {
        return $fallback;
    }
    return ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

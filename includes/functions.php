<?php
/**
 * HostelFinder GH - shared helpers.
 * Every page starts with:  require __DIR__ . '/includes/functions.php';
 * This file starts the session and loads the helper files in includes/lib/.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

define('APP_ROOT', dirname(__DIR__));
date_default_timezone_set('Africa/Accra');

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('hfgh_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Helper functions, grouped by topic
require_once __DIR__ . '/lib/urls.php';
require_once __DIR__ . '/lib/output.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/ghana.php';
require_once __DIR__ . '/lib/sms.php';
require_once __DIR__ . '/lib/hostels.php';
require_once __DIR__ . '/lib/bookings.php';
require_once __DIR__ . '/lib/notifications.php';
require_once __DIR__ . '/lib/management.php';
require_once __DIR__ . '/lib/pdf.php';

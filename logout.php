<?php
require __DIR__ . '/includes/functions.php';

if (is_post()) {
    csrf_check();
    $_SESSION = [];
    session_regenerate_id(true);
    flash('info', 'You have been logged out.');
}
redirect('index.php');

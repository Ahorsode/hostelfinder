<?php
/*
 * Feature 13: move-in reminders (SMS + e-mail + in-app) for students moving in within 3 days.
 *
 * Run it once a day, for example with Windows Task Scheduler:
 *     C:\xampp\php\php.exe C:\xampp\htdocs\hostelfinder\cron\reminders.php
 * Admins can also press "Send move-in reminders now" on the SMS & e-mail page.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line.');
}
require __DIR__ . '/../includes/functions.php';

$n = send_move_in_reminders();
echo date('Y-m-d H:i') . " - reminders sent: $n\n";

<?php
/**
 * HostelFinder GH - configuration
 *
 * Change the database settings below to match your XAMPP / MySQL setup.
 * The defaults work with a fresh XAMPP install (user "root", no password).
 */

// Load local environment values for plain PHP installs that do not use a dotenv package.
$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
if (is_file($envPath)) {
    if (!is_readable($envPath)) {
        throw new RuntimeException('The project .env file is not readable.');
    }
    $envLines = file($envPath, FILE_IGNORE_NEW_LINES);
    if ($envLines === false) {
        throw new RuntimeException('The project .env file could not be read.');
    }
    foreach ($envLines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $separator = strpos($line, '=');
        if ($separator === false) {
            throw new RuntimeException('The project .env file contains an invalid entry.');
        }
        $name = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $name)) {
            throw new RuntimeException('The project .env file contains an invalid variable name.');
        }
        if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"')
            || ($value[0] === "'" && substr($value, -1) === "'"))) {
            $value = substr($value, 1, -1);
        }
        if (getenv($name) === false) {
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
        }
    }
}

// ---------- Database (MySQL / MariaDB) ----------
define('DB_HOST', getenv('HF_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('HF_DB_PORT') ?: 3306));
define('DB_NAME', getenv('HF_DB_NAME') ?: 'hostelfinder');
define('DB_USER', getenv('HF_DB_USER') ?: 'root');
define('DB_PASS', getenv('HF_DB_PASS') !== false ? getenv('HF_DB_PASS') : '');

// ---------- SMS ----------
define('SMS_API_KEY', getenv('SMS_API_KEY') !== false ? getenv('SMS_API_KEY') : '');
define('SMS_SENDER_ID', getenv('SMS_SENDER_ID') !== false ? getenv('SMS_SENDER_ID') : 'VictorAPP');
$smsDryRunValue = getenv('SMS_DRY_RUN');
if ($smsDryRunValue === false) {
    $smsDryRunValue = 'true';
}
$smsDryRunValue = strtolower(trim($smsDryRunValue));
if (!in_array($smsDryRunValue, ['true', 'false'], true)) {
    throw new RuntimeException('SMS_DRY_RUN must be true or false.');
}
define('SMS_DRY_RUN', $smsDryRunValue === 'true');
$smsRateLimit = getenv('SMS_RATE_LIMIT_PER_MINUTE');
if ($smsRateLimit === false) {
    $smsRateLimit = '10';
}
if (!ctype_digit($smsRateLimit) || (int) $smsRateLimit < 1) {
    throw new RuntimeException('SMS_RATE_LIMIT_PER_MINUTE must be a positive integer.');
}
define('SMS_RATE_LIMIT_PER_MINUTE', (int) $smsRateLimit);
$smsCampaignRecipientLimit = getenv('SMS_CAMPAIGN_RECIPIENT_LIMIT');
if ($smsCampaignRecipientLimit === false) {
    $smsCampaignRecipientLimit = '100';
}
if (!ctype_digit($smsCampaignRecipientLimit) || (int) $smsCampaignRecipientLimit < 1) {
    throw new RuntimeException('SMS_CAMPAIGN_RECIPIENT_LIMIT must be a positive integer.');
}
define('SMS_CAMPAIGN_RECIPIENT_LIMIT', (int) $smsCampaignRecipientLimit);
define('APP_URL', getenv('APP_URL') !== false ? rtrim(getenv('APP_URL'), '/') : '');

// ---------- Application ----------
define('APP_NAME', 'HostelFinder GH');
define('APP_DEBUG', true);          // set to false when you put the site online

// Leave empty to auto-detect (works for http://localhost/hostelfinder and php -S).
// Only set this if links break, e.g. define('BASE_URL', '/hostelfinder');
define('BASE_URL', '');

// ---------- Bookings & payments ----------
define('COMMITMENT_FEE_PERCENT', 10);   // % of the yearly room price paid online to hold a bed
define('MIN_COMMITMENT_FEE', 100);      // GH₵ - the fee is never lower than this
define('PAYMENT_MODE', 'sandbox');      // 'sandbox' = no real money moves (see README)

// ---------- Notifications ----------
// Controls PHP mail() only; SMS has its own dry-run setting above.
define('NOTIFY_LIVE', false);
define('MAIL_FROM', 'no-reply@hostelfinder.gh');

// ---------- Uploads ----------
define('MAX_UPLOAD_MB', 5);

// ---------- Lists used across the site ----------
const AMENITIES = [
    'water'        => '24/7 water',
    'wifi'         => 'Wi-Fi',
    'kitchen'      => 'Kitchen',
    'power_backup' => 'Power backup (generator/solar)',
    'security'     => 'Security & CCTV',
    'laundry'      => 'Laundry area',
    'study_room'   => 'Study room',
    'ac'           => 'Air conditioning',
    'shuttle'      => 'Campus shuttle',
    'parking'      => 'Parking',
];

const ROOM_CAPACITIES = [
    1 => '1 in a room',
    2 => '2 in a room',
    3 => '3 in a room',
    4 => '4 in a room',
];

// ---------- Hostel management ----------
const RENT_METHODS = [
    'cash'       => 'Cash',
    'mtn_momo'   => 'MTN MoMo',
    'telecel'    => 'Telecel Cash',
    'at_money'   => 'AirtelTigo Money',
    'bank'       => 'Bank transfer',
    'card'       => 'Card',
    'online_fee' => 'Online commitment fee',
];

const MAINTENANCE_CATEGORIES = [
    'plumbing'   => 'Plumbing / water',
    'electrical' => 'Electrical / lights',
    'furniture'  => 'Furniture / doors',
    'cleaning'   => 'Cleaning / pests',
    'security'   => 'Security / locks',
    'internet'   => 'Wi-Fi / internet',
    'other'      => 'Other',
];

const PRIORITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'];

const EXPENSE_CATEGORIES = [
    'electricity' => 'Electricity (ECG)',
    'water'       => 'Water',
    'repairs'     => 'Repairs & maintenance',
    'salaries'    => 'Staff salaries',
    'cleaning'    => 'Cleaning supplies',
    'internet'    => 'Internet',
    'security'    => 'Security',
    'taxes'       => 'Taxes & permits',
    'other'       => 'Other',
];

const PAYMENT_METHODS = [
    'mtn_momo'    => 'MTN Mobile Money',
    'telecel'     => 'Telecel Cash (Vodafone Cash)',
    'at_money'    => 'AirtelTigo Money',
    'card'        => 'Debit / credit card',
];

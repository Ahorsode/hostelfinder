<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line.');
}
require __DIR__ . '/../includes/functions.php';

if (SMS_DRY_RUN) {
    echo "SMS_DRY_RUN=true; queued live messages were not sent.\n";
    exit(0);
}

try {
    $counts = sms_process_queue();
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "SMS worker: {$counts['sent']} sent, {$counts['retried']} scheduled for retry, "
    . "{$counts['failed']} failed, {$counts['unknown']} unknown.";
if ($counts['rate_limited']) {
    echo ' Rate limit reached; remaining messages stay queued.';
}
if ($counts['worker_busy']) {
    echo ' Another SMS worker is already running.';
}
echo PHP_EOL;

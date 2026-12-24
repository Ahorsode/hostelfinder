<?php
/**
 * HostelFinder GH - SMS provider adapter, durable outbox and CLI delivery worker.
 * Loaded by includes/functions.php (do not open this file directly).
 */

final class SmsProviderResult
{
    public string $outcome;
    public ?string $messageId;
    public ?string $error;

    public function __construct(string $outcome, ?string $messageId = null, ?string $error = null)
    {
        $this->outcome = $outcome;
        $this->messageId = $messageId;
        $this->error = $error;
    }
}

interface SmsProvider
{
    public function send(string $apiKey, string $sender, string $message, string $recipient): SmsProviderResult;
}

final class ArkeselSmsProvider implements SmsProvider
{
    private ?Closure $transport;

    public function __construct(?Closure $transport = null)
    {
        $this->transport = $transport;
    }

    public function send(string $apiKey, string $sender, string $message, string $recipient): SmsProviderResult
    {
        $payload = [
            'sender' => $sender,
            'message' => $message,
            'recipients' => [$recipient],
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new InvalidArgumentException('SMS request could not be encoded as JSON.');
        }
        $headers = [
            'api-key' => $apiKey,
            'Content-Type' => 'application/json',
        ];

        $response = $this->transport
            ? ($this->transport)('https://sms.arkesel.com/api/v2/sms/send', $headers, $json, 10)
            : $this->post($headers, $json);
        if (!is_array($response) || !isset($response['http_code'], $response['body'])) {
            return new SmsProviderResult('unknown', null, 'Provider response was incomplete.');
        }

        $status = (int) $response['http_code'];
        $data = json_decode((string) $response['body'], true);
        if ($status === 200 && is_array($data) && ($data['status'] ?? '') === 'success') {
            $messageId = null;
            $details = $data['data'] ?? null;
            if (is_array($details)) {
                if (isset($details['id']) && is_scalar($details['id'])) {
                    $messageId = (string) $details['id'];
                } else {
                    foreach ($details as $item) {
                        if (is_array($item) && isset($item['id']) && is_scalar($item['id'])) {
                            $messageId = (string) $item['id'];
                            break;
                        }
                    }
                }
            }
            return new SmsProviderResult('sent', $messageId);
        }
        if ($status === 500) {
            return new SmsProviderResult('temporary_failure', null, 'Arkesel returned HTTP 500.');
        }
        if (in_array($status, [200, 401, 402, 403, 422], true)) {
            return new SmsProviderResult('failed', null, 'Arkesel rejected the SMS request (HTTP ' . $status . ').');
        }
        return new SmsProviderResult('unknown', null, 'Arkesel response did not confirm whether the SMS was accepted.');
    }

    private function post(array $headers, string $json): array
    {
        if (!function_exists('curl_init')) {
            return $this->postWithoutCurl($headers, $json);
        }
        $curl = curl_init('https://sms.arkesel.com/api/v2/sms/send');
        if ($curl === false) {
            throw new RuntimeException('Could not initialize the SMS HTTP client.');
        }
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($body === false) {
            return ['http_code' => 0, 'body' => ''];
        }
        return ['http_code' => $httpCode, 'body' => $body];
    }

    /** Same request with plain PHP: on some XAMPP installs the cURL extension does not load inside Apache. */
    private function postWithoutCurl(array $headers, string $json): array
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headerLines),
                'content' => $json,
                'timeout' => 10,
                'follow_location' => 0,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $stream = @fopen('https://sms.arkesel.com/api/v2/sms/send', 'rb', false, $context);
        if ($stream === false) {
            return ['http_code' => 0, 'body' => ''];
        }
        $statusLine = (string) (stream_get_meta_data($stream)['wrapper_data'][0] ?? '');
        $body = stream_get_contents($stream);
        fclose($stream);
        $httpCode = preg_match('~^HTTP/\S+\s+(\d{3})~', $statusLine, $m) ? (int) $m[1] : 0;
        return ['http_code' => $httpCode, 'body' => $body === false ? '' : $body];
    }
}

/** Convert the existing accepted Ghana formats to Arkesel's digits-only 233 format. */
function sms_provider_phone(string $phone): ?string
{
    $normalized = normalize_phone($phone);
    return $normalized === null ? null : '233' . substr($normalized, 1);
}

/** The made-up numbers in database/seed.sql and vvu_hostels.sql (such as 0240000002) may belong to real people, so they never get a real SMS. */
function sms_is_demo_number(string $phone): bool
{
    return (bool) preg_match('/^(0\d{2}000000\d|0\d{2}111000\d|024411000\d|024400010\d)$/', normalize_phone($phone) ?? '');
}

/** Send queued messages once the page has been delivered, so nobody waits for the SMS company. */
function sms_send_after_page(): void
{
    static $planned = false;
    if ($planned || SMS_DRY_RUN || PHP_SAPI === 'cli') {
        return;
    }
    $planned = true;
    register_shutdown_function(function (): void {
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        while (ob_get_level() > 0 && @ob_end_flush()) {
        }
        flush();
        try {
            sms_process_queue(null, 10);
        } catch (Throwable $e) {
            error_log('Queued SMS could not be sent; it stays in the outbox.');
        }
    });
}

/** Estimate SMS segments using standard GSM-7 or UCS-2 concatenation sizes. */
function sms_segment_count(string $message): int
{
    if ($message === '') {
        return 0;
    }
    $matched = preg_match_all('/./us', $message, $characters);
    if ($matched === false) {
        throw new InvalidArgumentException('SMS message must be valid UTF-8.');
    }

    $basicCharacters = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    $basic = array_flip(preg_split('//u', $basicCharacters, -1, PREG_SPLIT_NO_EMPTY));
    $extended = array_flip(['^', '{', '}', '\\', '[', '~', ']', '|', '€', "\f"]);
    $septets = 0;
    $isGsm7 = true;
    foreach ($characters[0] as $character) {
        if (isset($basic[$character])) {
            $septets++;
        } elseif (isset($extended[$character])) {
            $septets += 2;
        } else {
            $isGsm7 = false;
            break;
        }
    }
    if ($isGsm7) {
        return $septets <= 160 ? 1 : (int) ceil($septets / 153);
    }

    if (!function_exists('mb_convert_encoding')) {
        throw new RuntimeException('The PHP mbstring extension is required to estimate SMS segments.');
    }
    $utf16 = mb_convert_encoding($message, 'UTF-16BE', 'UTF-8');
    $units = (int) (strlen($utf16) / 2);
    return $units <= 70 ? 1 : (int) ceil($units / 67);
}

function sms_new_action_token(): string
{
    return bin2hex(random_bytes(32));
}

function sms_action_url(string $token): string
{
    if (APP_URL !== '') {
        $parts = parse_url(APP_URL);
        if ($parts === false || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            throw new RuntimeException('APP_URL must be an HTTP or HTTPS base URL without credentials, query or fragment.');
        }
        if ($parts['scheme'] === 'http' && !in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '::1'], true)) {
            throw new RuntimeException('APP_URL must use HTTPS for public SMS action links.');
        }
        $base = rtrim(APP_URL, '/') . '/sms_action.php';
    } else {
        if (!SMS_DRY_RUN) {
            throw new RuntimeException('Set APP_URL to the public HTTPS site URL before enabling live SMS.');
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match('/^(?:[A-Za-z0-9.-]+|\[[0-9A-Fa-f:]+\])(?::[0-9]{1,5})?$/D', $host)) {
            throw new RuntimeException('Set APP_URL before queueing SMS action links from a CLI job.');
        }
        $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
        $base = $scheme . '://' . $host . url('sms_action.php');
    }
    return $base . '?t=' . rawurlencode($token);
}

function sms_action_for(string $messageType, ?int $bookingId): string
{
    if ($messageType === 'promotional') {
        return 'promotional_opt_out';
    }
    return $bookingId !== null ? 'booking_actions' : 'open_site';
}

function sms_message_with_action(string $message, string $messageType, string $actionUrl): string
{
    $label = $messageType === 'promotional'
        ? 'Opt out of promotional SMS'
        : ($messageType === 'booking_status' || $messageType === 'payment_received'
            ? 'Manage this booking'
            : 'Open HostelFinder');
    return rtrim($message) . "\n" . $label . ': ' . $actionUrl;
}

/**
 * Save an SMS to the existing outbox. Live messages are sent when the page has finished; the CLI worker sends any left over.
 * Action tokens are stored as hashes and are only created for a live queued message.
 */
function sms_enqueue(
    ?int $userId,
    string $phone,
    string $message,
    string $messageType = 'transactional',
    ?string $idempotencyKey = null,
    ?int $bookingId = null,
    ?string $actionToken = null
): int {
    if (!preg_match('/^[a-z][a-z0-9_]{0,31}$/', $messageType)) {
        throw new InvalidArgumentException('Invalid SMS message type.');
    }
    if ($idempotencyKey === null) {
        $idempotencyKey = bin2hex(random_bytes(32));
    }
    if (strlen($idempotencyKey) > 100) {
        throw new InvalidArgumentException('SMS idempotency key is too long.');
    }
    $existing = row('SELECT id FROM notification_outbox WHERE channel = ? AND idempotency_key = ?', ['sms', $idempotencyKey]);
    if ($existing) {
        return (int) $existing['id'];
    }

    $providerPhone = sms_provider_phone($phone);
    $status = SMS_DRY_RUN || sms_is_demo_number($phone) ? 'simulated' : 'queued';
    $lastError = $providerPhone === null ? 'Invalid Ghana phone number.' : null;
    if ($providerPhone === null) {
        $status = 'failed';
    }
    if ($messageType === 'promotional' && $userId !== null
        && (bool) val('SELECT sms_promotional_opt_out FROM users WHERE id = ?', [$userId])) {
        $status = 'failed';
        $lastError = 'Recipient opted out of promotional SMS.';
    }

    $action = $userId !== null && $providerPhone !== null && $status !== 'failed'
        ? sms_action_for($messageType, $bookingId)
        : null;
    $actionToken = $action !== null ? ($actionToken ?: sms_new_action_token()) : null;
    $storedMessage = $actionToken !== null
        ? sms_message_with_action($message, $messageType, sms_action_url($actionToken))
        : $message;
    $segmentCount = sms_segment_count($storedMessage);
    $recipient = $providerPhone ?? trim($phone);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $existing = $idempotencyKey !== null
            ? row('SELECT id FROM notification_outbox WHERE channel = ? AND idempotency_key = ? FOR UPDATE', ['sms', $idempotencyKey])
            : null;
        if ($existing) {
            $pdo->commit();
            return (int) $existing['id'];
        }
        if ($actionToken !== null && !SMS_DRY_RUN && $providerPhone !== null && $status === 'queued') {
            q('INSERT INTO sms_action_tokens (token_hash, user_id, booking_id, action, expires_at)
                VALUES (?, ?, ?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 DAY))',
                [hash('sha256', $actionToken), $userId, $bookingId, $action]);
        }
        q('INSERT INTO notification_outbox
            (user_id, channel, recipient, message, status, message_type, segment_count, idempotency_key, next_attempt_at, last_error)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, IF(? = \'queued\', UTC_TIMESTAMP(), NULL), ?)',
            [$userId, 'sms', $recipient, $storedMessage, $status, $messageType, $segmentCount, $idempotencyKey, $status, $lastError]);
        $id = (int) $pdo->lastInsertId();
        $pdo->commit();
        if ($status === 'queued') {
            sms_send_after_page();
        }
        return $id;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $existing = row('SELECT id FROM notification_outbox WHERE channel = ? AND idempotency_key = ?', ['sms', $idempotencyKey]);
        if ($existing) {
            return (int) $existing['id'];
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function sms_recent_attempt_count(): int
{
    return (int) val("SELECT COUNT(*) FROM notification_outbox
        WHERE channel = 'sms' AND last_attempt_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE)");
}

function sms_claim_next(): ?array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $message = row("SELECT * FROM notification_outbox
            WHERE channel = 'sms' AND status = 'queued'
              AND (next_attempt_at IS NULL OR next_attempt_at <= UTC_TIMESTAMP())
            ORDER BY CASE WHEN message_type = 'promotional' THEN 1 ELSE 0 END, created_at ASC, id ASC
            LIMIT 1 FOR UPDATE");
        if (!$message) {
            $pdo->commit();
            return null;
        }
        q("UPDATE notification_outbox
            SET status = 'sending', attempt_count = attempt_count + 1,
                locked_at = UTC_TIMESTAMP(), last_attempt_at = UTC_TIMESTAMP()
            WHERE id = ?", [$message['id']]);
        $pdo->commit();
        $message['attempt_count'] = (int) $message['attempt_count'] + 1;
        return $message;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function sms_process_queue(?SmsProvider $provider = null, int $maxMessages = 100): array
{
    if ($maxMessages < 1) {
        throw new InvalidArgumentException('SMS worker message limit must be positive.');
    }
    $counts = ['sent' => 0, 'failed' => 0, 'unknown' => 0, 'retried' => 0, 'rate_limited' => false, 'worker_busy' => false];
    $lockName = 'hostelfinder_sms_queue';
    if ((int) val('SELECT GET_LOCK(?, 0)', [$lockName]) !== 1) {
        $counts['worker_busy'] = true;
        return $counts;
    }
    try {
        q("UPDATE notification_outbox
            SET status = 'unknown', locked_at = NULL,
                last_error = 'Worker stopped before outcome was recorded; automatic retry disabled.'
            WHERE channel = 'sms' AND status = 'sending'
              AND locked_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)");

        if (SMS_DRY_RUN) {
            return $counts;
        }
        if (SMS_API_KEY === '') {
            throw new RuntimeException('SMS_API_KEY is required when SMS_DRY_RUN=false.');
        }
        if ($provider === null && !function_exists('curl_init') && !in_array('https', stream_get_wrappers(), true)) {
            throw new RuntimeException('PHP needs the cURL or OpenSSL extension to send SMS.');
        }
        $provider = $provider ?? new ArkeselSmsProvider();

        for ($processed = 0; $processed < $maxMessages; $processed++) {
            if (sms_recent_attempt_count() >= SMS_RATE_LIMIT_PER_MINUTE) {
                $counts['rate_limited'] = true;
                break;
            }
            $message = sms_claim_next();
            if (!$message) {
                break;
            }
            if ($message['message_type'] === 'promotional' && $message['user_id'] !== null
                && (bool) val('SELECT sms_promotional_opt_out FROM users WHERE id = ?', [$message['user_id']])) {
                q("UPDATE notification_outbox SET status = 'failed', locked_at = NULL, next_attempt_at = NULL,
                    last_error = 'Recipient opted out of promotional SMS.' WHERE id = ?", [$message['id']]);
                $counts['failed']++;
                continue;
            }

            try {
                $result = $provider->send(SMS_API_KEY, SMS_SENDER_ID, $message['message'], $message['recipient']);
            } catch (Throwable $e) {
                $result = new SmsProviderResult('unknown', null, 'Provider call ended without a confirmed response.');
            }
            $attempt = (int) $message['attempt_count'];
            if ($result->outcome === 'sent') {
                q("UPDATE notification_outbox SET status = 'sent', provider_message_id = ?, sent_at = UTC_TIMESTAMP(),
                    locked_at = NULL, next_attempt_at = NULL, last_error = NULL WHERE id = ?",
                    [$result->messageId, $message['id']]);
                $counts['sent']++;
            } elseif ($result->outcome === 'temporary_failure' && $attempt < 3) {
                $delay = min(900, 60 * (2 ** ($attempt - 1)));
                $retryAt = gmdate('Y-m-d H:i:s', time() + $delay);
                q("UPDATE notification_outbox SET status = 'queued', locked_at = NULL,
                    next_attempt_at = ?, last_error = ? WHERE id = ?",
                    [$retryAt, $result->error, $message['id']]);
                $counts['retried']++;
            } elseif ($result->outcome === 'unknown') {
                q("UPDATE notification_outbox SET status = 'unknown', locked_at = NULL, next_attempt_at = NULL,
                    last_error = ? WHERE id = ?", [$result->error ?: 'Provider outcome is unknown; automatic retry disabled.', $message['id']]);
                $counts['unknown']++;
            } else {
                q("UPDATE notification_outbox SET status = 'failed', locked_at = NULL, next_attempt_at = NULL,
                    last_error = ? WHERE id = ?", [$result->error ?: 'Provider rejected the SMS request.', $message['id']]);
                $counts['failed']++;
            }
        }
        return $counts;
    } finally {
        val('SELECT RELEASE_LOCK(?)', [$lockName]);
    }
}

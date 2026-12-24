<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/lib/ghana.php';
require __DIR__ . '/../includes/lib/sms.php';

function expect_same($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' (expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true) . ')');
    }
}

expect_same('233241234567', sms_provider_phone('024 123 4567'), 'Local Ghana phone conversion');
expect_same('233241234567', sms_provider_phone('+233 24 123 4567'), 'International Ghana phone conversion');
expect_same(null, sms_provider_phone('12345'), 'Invalid Ghana phone rejection');

expect_same(true, sms_is_demo_number('0240000002'), 'Demo account numbers are never texted');
expect_same(true, sms_is_demo_number('+233 54 000 0004'), 'Demo numbers in international format');
expect_same(false, sms_is_demo_number('024 123 4567'), 'Normal numbers are texted');

expect_same(1, sms_segment_count(str_repeat('a', 160)), 'GSM single-segment boundary');
expect_same(2, sms_segment_count(str_repeat('a', 161)), 'GSM concatenated boundary');
expect_same(1, sms_segment_count(str_repeat('^', 80)), 'GSM extension-character accounting');
expect_same(2, sms_segment_count(str_repeat('^', 81)), 'GSM extension concatenation');
expect_same(1, sms_segment_count(str_repeat('😀', 35)), 'UCS-2 single-segment boundary');
expect_same(2, sms_segment_count(str_repeat('😀', 36)), 'UCS-2 concatenated boundary');

$captured = null;
$provider = new ArkeselSmsProvider(function ($url, $headers, $body, $timeout) use (&$captured) {
    $captured = [$url, $headers, json_decode($body, true), $timeout];
    return [
        'http_code' => 200,
        'body' => json_encode(['status' => 'success', 'data' => [['recipient' => '233241234567', 'id' => 'mock-123']]]),
    ];
});
$result = $provider->send('mock-key', 'VictorAPP', 'Test SMS', '233241234567');
expect_same('sent', $result->outcome, 'Successful provider response');
expect_same('mock-123', $result->messageId, 'Provider message ID extraction');
expect_same('https://sms.arkesel.com/api/v2/sms/send', $captured[0], 'Arkesel v2 endpoint');
expect_same('mock-key', $captured[1]['api-key'], 'API key header');
expect_same([
    'sender' => 'VictorAPP',
    'message' => 'Test SMS',
    'recipients' => ['233241234567'],
], $captured[2], 'Arkesel JSON request body');
expect_same(10, $captured[3], 'Provider request timeout');

$temporary = new ArkeselSmsProvider(function () {
    return ['http_code' => 500, 'body' => '{"status":"error","message":"SMS request failed!"}'];
});
expect_same('temporary_failure', $temporary->send('mock-key', 'VictorAPP', 'Test', '233241234567')->outcome,
    'Documented internal error can be retried');

$ambiguous = new ArkeselSmsProvider(function () {
    return ['http_code' => 0, 'body' => ''];
});
expect_same('unknown', $ambiguous->send('mock-key', 'VictorAPP', 'Test', '233241234567')->outcome,
    'Ambiguous transport outcome is not retried');

$invalid = new ArkeselSmsProvider(function () {
    return ['http_code' => 422, 'body' => '{"status":"error","message":"The message field is required."}'];
});
expect_same('failed', $invalid->send('mock-key', 'VictorAPP', 'Test', '233241234567')->outcome,
    'Documented validation error is terminal');

echo "SMS tests passed.\n";

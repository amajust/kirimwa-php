<?php

declare(strict_types=1);

/**
 * Standalone test (no PHPUnit needed):  php tests/ClientTest.php
 *
 * The client's `$transport` hook is replaced with a fake, so these run with no
 * network and no ext-curl.
 */

require __DIR__ . '/../src/Exception/ApiException.php';
require __DIR__ . '/../src/Client.php';

use Kirimwa\Client;
use Kirimwa\Exception\ApiException;

$passed = 0;
$failed = 0;

function check(string $label, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  ok  $label\n";
    } else {
        $failed++;
        echo "FAIL  $label\n";
    }
}

/** @return array{0:callable,1:object} transport + a recorder holding the last call */
function fakeTransport(int $status, string $body): array
{
    $recorder = new class {
        /** @var array<string,mixed> */
        public array $last = [];
    };
    $transport = function (string $method, string $url, array $headers, ?string $payload) use ($status, $body, $recorder): array {
        $recorder->last = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $payload];
        return ['status' => $status, 'body' => $body];
    };
    return [$transport, $recorder];
}

// constructor
try {
    new Client('');
    check('empty apiKey throws', false);
} catch (\InvalidArgumentException $e) {
    check('empty apiKey throws', true);
}

// send success
[$transport, $rec] = fakeTransport(202, json_encode(['success' => true, 'data' => ['id' => 'abc', 'status' => 'queued']]));
$client = new Client('kirimwa_x', 'https://kirimwa.cloud', 30, $transport);
$res = $client->send('6281234567890', '482913');
check('send posts to /api/v1/otp', $rec->last['url'] === 'https://kirimwa.cloud/api/v1/otp');
check('send uses POST', $rec->last['method'] === 'POST');
check('send sends bearer key', in_array('Authorization: Bearer kirimwa_x', $rec->last['headers'], true));
check('send sends json content-type', in_array('Content-Type: application/json', $rec->last['headers'], true));
check('send body has phone and otp', json_decode((string) $rec->last['body'], true) === ['phone' => '6281234567890', 'otp' => '482913']);
check('send returns parsed body', $res['data']['id'] === 'abc');

// message inclusion
[$transport, $rec] = fakeTransport(202, '{"success":true}');
(new Client('k', Client::DEFAULT_BASE_URL, 30, $transport))->send('6281', '1', 'Halo');
check('send includes message when given', json_decode((string) $rec->last['body'], true) === ['phone' => '6281', 'otp' => '1', 'message' => 'Halo']);

[$transport, $rec] = fakeTransport(202, '{"success":true}');
(new Client('k', Client::DEFAULT_BASE_URL, 30, $transport))->send('6281', '1');
check('send omits empty message', json_decode((string) $rec->last['body'], true) === ['phone' => '6281', 'otp' => '1']);

// trailing slash trimmed
[$transport, $rec] = fakeTransport(200, '{"success":true}');
(new Client('k', 'http://localhost:3000/', 30, $transport))->status();
check('baseUrl trailing slash trimmed', $rec->last['url'] === 'http://localhost:3000/api/v1/status');

// error mapping: 402 with code + details
[$transport] = fakeTransport(402, json_encode(['success' => false, 'code' => 'QUOTA_EXCEEDED', 'message' => 'Kuota habis', 'details' => ['limit' => 1000]]));
try {
    (new Client('k', Client::DEFAULT_BASE_URL, 30, $transport))->send('6281', '1');
    check('402 throws', false);
} catch (ApiException $e) {
    check('402 throws', true);
    check('402 status mapped', $e->getStatusCode() === 402);
    check('402 code mapped', $e->getErrorCode() === 'QUOTA_EXCEEDED');
    check('402 details mapped', $e->getDetails() === ['limit' => 1000]);
}

// 429 has no code
[$transport] = fakeTransport(429, json_encode(['success' => false, 'message' => 'Too many requests']));
try {
    (new Client('k', Client::DEFAULT_BASE_URL, 30, $transport))->send('6281', '1');
    check('429 throws', false);
} catch (ApiException $e) {
    check('429 status mapped', $e->getStatusCode() === 429);
    check('429 has no code', $e->getErrorCode() === null);
}

// status() and messages() paths
[$transport, $rec] = fakeTransport(200, '{"success":true,"data":{"state":"CONNECTED"}}');
$c = new Client('k', Client::DEFAULT_BASE_URL, 30, $transport);
$c->status();
check('status hits /api/v1/status', $rec->last['url'] === 'https://kirimwa.cloud/api/v1/status' && $rec->last['method'] === 'GET');
$c->messages();
check('messages hits /api/v1/otp/messages', $rec->last['url'] === 'https://kirimwa.cloud/api/v1/otp/messages');

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);

# kirimwa/kirimwa (PHP)

Official PHP client for the [KirimWA](https://kirimwa.cloud) WhatsApp Gateway & OTP API.
Send WhatsApp OTP codes and transactional notifications from PHP, Laravel, or CodeIgniter with a lightweight, dependency-free client built on `ext-curl` (PHP 7.4+).

- Website & free tier (1,000 text messages/month): **https://kirimwa.cloud**
- PHP guide: **https://kirimwa.cloud/tutorial/php**
- Laravel guide: **https://kirimwa.cloud/tutorial/laravel**
- CodeIgniter 4 guide: **https://kirimwa.cloud/tutorial/codeigniter**
- API reference: **https://kirimwa.cloud/docs**
- Pricing: **https://kirimwa.cloud/pricing**
- Limitations & terms (text-only, unofficial QR client, no delivery guarantee): **https://kirimwa.cloud/legal/terms**

## Install

```bash
composer require kirimwa/kirimwa
```

## Quickstart

```php
<?php
require 'vendor/autoload.php';

use Kirimwa\Client;

$kirimwa = new Client(getenv('KIRIMWA_API_KEY'));

$res = $kirimwa->send('6281234567890', '482913');
echo $res['data']['id']; // queued
```

## Notifications

The send endpoint requires `otp` even for free-form text — pass a reference value (an order ID, for example) and put the message in the third argument:

```php
$kirimwa->send(
    '6281234567890',
    '1023',
    'Pesanan #1023 sudah dikirim. Lacak di https://toko.example.com/lacak/1023'
);
```

## Methods

| Method | HTTP | Returns |
| --- | --- | --- |
| `send($phone, $otp, $message = null)` | `POST /api/v1/otp` | decoded response body (`202`, `status: "queued"`) |
| `status()` | `GET /api/v1/status` | connection state (`CONNECTED`, `UNPAIRED`, …) |
| `messages()` | `GET /api/v1/otp/messages` | recent messages and delivery state |

## Errors

Any non-2xx response throws `Kirimwa\Exception\ApiException`:

```php
use Kirimwa\Exception\ApiException;

try {
    $kirimwa->send($phone, $otp);
} catch (ApiException $e) {
    // $e->getStatusCode()  401, 402, 503, ...
    // $e->getErrorCode()   'QUOTA_EXCEEDED', ... (a 429 has none)
    // $e->getDetails()     the 402 quota payload
    error_log($e->getStatusCode() . ' ' . $e->getErrorCode() . ' ' . $e->getMessage());
}
```

A transport failure throws `ApiException` with `getErrorCode() === 'NETWORK_ERROR'` and `getStatusCode() === 0`.

## Laravel

Bind it in a service provider and resolve it from the container:

```php
// AppServiceProvider::register()
$this->app->singleton(\Kirimwa\Client::class, fn () => new \Kirimwa\Client(
    config('services.kirimwa.key'),
    config('services.kirimwa.url', \Kirimwa\Client::DEFAULT_BASE_URL),
));
```

```php
public function send(\Kirimwa\Client $kirimwa, string $phone, string $otp)
{
    return $kirimwa->send($phone, $otp);
}
```

See **https://kirimwa.cloud/tutorial/laravel** for the full walkthrough.

## Custom transport

`Client` takes an optional fourth argument — a callable swapping the HTTP layer (handy in tests, or to reuse an existing Guzzle/Guzzle-like client):

```php
$client = new \Kirimwa\Client($apiKey, \Kirimwa\Client::DEFAULT_BASE_URL, 30,
    fn (string $method, string $url, array $headers, ?string $body): array =>
        ['status' => 202, 'body' => '{"success":true}']
);
```

## Testing

```bash
php tests/ClientTest.php   # standalone, no PHPUnit and no network required
```

## License

MIT

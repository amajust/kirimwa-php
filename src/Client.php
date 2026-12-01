<?php

declare(strict_types=1);

namespace Kirimwa;

use Kirimwa\Exception\ApiException;

/**
 * PHP client for the KirimWA WhatsApp OTP & notification API.
 *
 * https://kirimwa.cloud/docs — https://kirimwa.cloud/tutorial/php
 *
 * Uses ext-curl by default. Pass a `$transport` callable to swap the HTTP layer
 * (useful in tests, or to reuse a project's existing client).
 *
 * Transport signature:
 *   fn(string $method, string $url, array $headers, ?string $body): array{status:int, body:string}
 */
class Client
{
    public const DEFAULT_BASE_URL = 'https://kirimwa.cloud';

    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    /** @var callable|null */
    private $transport;

    public function __construct(
        string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        int $timeout = 30,
        ?callable $transport = null
    ) {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('apiKey is required');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
        $this->transport = $transport;
    }

    /**
     * Send one text message. `$otp` is required even for a free-form
     * notification — pass a reference value and put the text in `$message`.
     *
     * @param string|int $otp
     * @return array<string,mixed> the decoded response body
     */
    public function send(string $phone, $otp, ?string $message = null): array
    {
        $payload = ['phone' => $phone, 'otp' => $otp];
        if ($message !== null && $message !== '') {
            $payload['message'] = $message;
        }

        return $this->request('POST', '/api/v1/otp', $payload);
    }

    /**
     * Connection state of the paired number (200 CONNECTED, 202 otherwise).
     *
     * @return array<string,mixed>
     */
    public function status(): array
    {
        return $this->request('GET', '/api/v1/status');
    }

    /**
     * Recent messages and their delivery state.
     *
     * @return array<string,mixed>
     */
    public function messages(): array
    {
        return $this->request('GET', '/api/v1/otp/messages');
    }

    /**
     * @param array<string,mixed>|null $body
     * @return array<string,mixed>
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->baseUrl . $path;
        $headers = ['Authorization: Bearer ' . $this->apiKey];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        $encoded = $body !== null ? json_encode($body) : null;

        if ($this->transport !== null) {
            $result = ($this->transport)($method, $url, $headers, $encoded);
        } else {
            $result = $this->curlRequest($method, $url, $headers, $encoded);
        }

        $status = (int) $result['status'];
        $raw = (string) $result['body'];

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $data = ['raw' => $raw];
        }

        if ($status >= 200 && $status < 300) {
            return $data;
        }

        throw new ApiException(
            isset($data['message']) ? (string) $data['message'] : 'Request failed with status ' . $status,
            $status,
            isset($data['code']) ? (string) $data['code'] : null,
            $data['details'] ?? null
        );
    }

    /**
     * @param string[] $headers
     * @return array{status:int, body:string}
     */
    private function curlRequest(string $method, string $url, array $headers, ?string $body): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new ApiException('Failed to initialise cURL', 0, 'NETWORK_ERROR');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new ApiException('Network error: ' . $error, 0, 'NETWORK_ERROR');
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ['status' => $status, 'body' => (string) $raw];
    }
}

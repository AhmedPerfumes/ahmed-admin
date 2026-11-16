<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmartViewCouponService
{
    /**
     * Countries available for selection: [code => label].
     */
    public static function countryOptions(): array
    {
        return collect(config('smartview.countries'))->map(fn ($c) => $c['label'])->all();
    }

    public static function isValidCountry(?string $code): bool
    {
        return $code !== null && isset(config('smartview.countries')[$code]);
    }

    /**
     * Normalise a phone number to the local format SmartView expects for the
     * country (UAE example: 0569177683). Strips non-digits, the international
     * prefix and re-adds the country's local prefix.
     */
    public function normalizePhone(string $country, ?string $raw): string
    {
        $cfg = config("smartview.countries.$country");
        $digits = preg_replace('/\D+/', '', (string) $raw);

        if ($digits === '' || !$cfg) {
            return $digits;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, $cfg['dial_code']) && strlen($digits) > $cfg['national_length']) {
            $digits = substr($digits, strlen($cfg['dial_code']));
        }

        $prefix = $cfg['local_prefix'];
        if ($prefix !== '' && str_starts_with($digits, $prefix)) {
            $digits = substr($digits, strlen($prefix));
        }

        return $prefix . $digits;
    }

    /**
     * Register one customer for a coupon.
     *
     * @return array{success: bool, message: string}
     */
    public function register(string $country, string $couponId, ?string $name, ?string $email, string $phone): array
    {
        if (!self::isValidCountry($country)) {
            return ['success' => false, 'message' => 'Unsupported country'];
        }

        $baseUrl = config('smartview.coupon_api_url');
        if (!$baseUrl) {
            return ['success' => false, 'message' => 'SMART_VIEW_COUPON_API_URL is not configured'];
        }

        $phone = $this->normalizePhone($country, $phone);
        if ($phone === '') {
            return ['success' => false, 'message' => 'Missing phone number'];
        }

        $payload = [
            'couponId'     => $couponId,
            'company'      => config("smartview.countries.$country.company"),
            'mobileNo'     => $phone,
            'customerName' => $name ?: 'Valued Customer',
            'email'        => $email ?: "user_{$phone}@example.com",
        ];

        try {
            $response = Http::timeout(config('smartview.timeout'))
                ->acceptJson()
                ->asJson()
                ->post(rtrim($baseUrl, '/') . '/Coupon/Register', $payload);
        } catch (\Throwable $e) {
            Log::error('SmartView Coupon/Register unreachable', ['error' => $e->getMessage(), 'payload' => $payload]);

            return ['success' => false, 'message' => 'Connection error: API unreachable'];
        }

        $body = $response->json();
        Log::info('SmartView Coupon/Register', [
            'status' => $response->status(), 'payload' => $payload, 'response' => $body ?? $response->body(),
        ]);

        if ($response->successful()) {
            return ['success' => true, 'message' => 'Registered'];
        }

        $message = data_get($body, 'response.message')
            ?? data_get($body, 'message')
            ?? (is_string($response->body()) && $response->body() !== '' ? mb_substr($response->body(), 0, 200) : 'API rejected request');

        return ['success' => false, 'message' => (string) $message];
    }
}

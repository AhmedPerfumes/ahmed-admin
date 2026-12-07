<?php

namespace App\Services;

use Botble\Ecommerce\Models\Customer;
use Botble\Ecommerce\Models\MobileVerification;
use Illuminate\Support\Facades\Log;

class OtpChannelService
{
    /**
     * Format a UAE mobile number to 9715XXXXXXXX for SMS / WhatsApp gateways.
     */
    public function normalizeGatewayMobile(string $rawMobile): string
    {
        $digits = preg_replace('/\D+/', '', $rawMobile);
        if (strpos($digits, '971') === 0 && strlen($digits) > 9) {
            $digits = substr($digits, 3);
        }
        if (strpos($digits, '0') === 0) {
            $digits = substr($digits, 1);
        }
        return '971' . $digits;
    }

    /**
     * Generate a 4-digit non-zero OTP code.
     */
    public function generateOtp(): int
    {
        return random_int(1111, 9999);
    }

    /**
     * Dispatch OTP via MyInboxMedia WhatsApp Business API (WABA).
     */
    public function sendWhatsAppOtp(string $finalMobile, $otp): bool
    {
        $curl = curl_init();

        $waPayload = [
            'ProfileId'              => env('WABA_PROFILE_ID', 'MIM2400074'),
            'APIKey'                 => env('WABA_API_KEY', '#JpXt4fbMCFj'),
            'MobileNumber'           => (string) $finalMobile,
            'templateName'           => 'websiteauthentication',
            'Parameters'             => [(string) $otp],
            'HeaderType'             => 'Text',
            'Text'                   => '',
            'MediaUrl'               => '',
            'Latitude'               => 0,
            'Longitude'              => 0,
            'isTemplate'             => 'true',
            'ButtonOrListJSON'       => '',
            'SubClientCode'          => '',
            'HeaderParameter'        => '',
            'CTAButtonURLParameter'  => '',
            'CTAButtonURLParameter2' => '',
        ];

        curl_setopt_array($curl, [
            CURLOPT_URL            => env('WABA_URL', 'https://waba.myinboxmedia.in/api/sendwaba'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => json_encode($waPayload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        ]);

        $response = curl_exec($curl);
        $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlErr = curl_errno($curl);

        if ($curlErr) {
            Log::error('[OtpChannelService] WA API Connection Error: ' . curl_error($curl));
        }
        curl_close($curl);

        Log::info("[OtpChannelService] WA API Status: {$httpStatus} | Raw Response: " . $response);

        if ($curlErr || $httpStatus < 200 || $httpStatus >= 300 || $response === false) {
            return false;
        }

        $decoded = json_decode((string) $response, true);
        if (is_array($decoded)) {
            $statusField = strtolower((string) ($decoded['status'] ?? $decoded['Status'] ?? ''));
            if (in_array($statusField, ['error', 'failed', 'false'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Dispatch OTP via MyInboxMedia SMS API (last resort / explicit fallback).
     */
    public function sendSmsOtp(string $finalMobile, $otp): bool
    {
        $ch = curl_init();

        $passw = '11F2';
        $pass = '$';
        $p = 'E89_6C3';
        $password = $passw . $pass . $p;

        $message = $otp . " is your OTP for Registration\n" .
            $otp . " هو رمز التحقق الخاص بك لإتمام التسجيل";

        $smsParams = [
            'userid'  => 'MIM2300278',
            'pwd'     => $password,
            'mobile'  => $finalMobile,
            'sender'  => 'Ahmedper',
            'msg'     => $message,
            'msgtype' => '16',
        ];
        $smsUrl = 'https://myinboxmedia.ae/api/mim/SendSMS?' . http_build_query($smsParams);

        curl_setopt($ch, CURLOPT_URL, $smsUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');

        $result = curl_exec($ch);
        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_errno($ch);

        if ($curlErr) {
            Log::error('[OtpChannelService] SMS API Connection Error: ' . curl_error($ch));
        }
        curl_close($ch);

        Log::info("[OtpChannelService] SMS API Status: {$httpStatus} | Raw Response: " . $result);

        return !$curlErr && $httpStatus >= 200 && $httpStatus < 300 && $result !== false;
    }

    /**
     * Dispatch an OTP over the requested channel ('whatsapp' | 'sms' | 'both').
     * Defaults to WhatsApp only, falling back to SMS automatically if the WhatsApp gateway fails.
     */
    public function dispatchByChannel(string $rawMobile, $otp, string $requestedChannel = 'whatsapp'): array
    {
        $finalMobile = $this->normalizeGatewayMobile($rawMobile);
        $channel = strtolower(trim($requestedChannel));
        if (!in_array($channel, ['whatsapp', 'sms', 'both'], true)) {
            $channel = 'whatsapp';
        }

        if ($channel === 'sms') {
            $this->sendSmsOtp($finalMobile, $otp);
            return [
                'channel' => 'sms',
                'message' => 'OTP Sent via SMS',
            ];
        }

        if ($channel === 'both') {
            $this->sendWhatsAppOtp($finalMobile, $otp);
            $this->sendSmsOtp($finalMobile, $otp);
            return [
                'channel' => 'both',
                'message' => 'OTP Sent via WhatsApp and SMS',
            ];
        }

        $waSent = $this->sendWhatsAppOtp($finalMobile, $otp);
        if (!$waSent) {
            Log::warning("[OtpChannelService] WhatsApp failed for {$finalMobile}; falling back to SMS.");
            $this->sendSmsOtp($finalMobile, $otp);
            return [
                'channel' => 'sms',
                'message' => 'OTP Sent via SMS',
            ];
        }

        return [
            'channel' => 'whatsapp',
            'message' => 'OTP Sent via WhatsApp',
        ];
    }

    /**
     * Generate, dispatch, and persist an OTP for send/resend flows.
     */
    public function sendAndStoreOtp(string $mobile, string $requestedChannel = 'whatsapp', ?string $flag = null): array
    {
        $customer = null;
        if ($flag === 'fpassword') {
            $customer = Customer::select('id', 'name', 'email', 'phone')
                ->where('phone', $mobile)
                ->first();

            if (!$customer) {
                return [
                    'ok'      => false,
                    'message' => 'Invalid Mobile Number',
                ];
            }
        }

        $otp = $this->generateOtp();
        $dispatch = $this->dispatchByChannel($mobile, $otp, $requestedChannel);

        if ($flag === 'fpassword' && $customer) {
            $customer->otp = $otp;
            $customer->save();
        } else {
            MobileVerification::where('phone', $mobile)->delete();
            MobileVerification::create([
                'otp'   => $otp,
                'phone' => $mobile,
            ]);
        }

        return [
            'ok'      => true,
            'channel' => $dispatch['channel'],
            'message' => $dispatch['message'],
        ];
    }

    /**
     * Verify and consume a 4-digit OTP code.
     */
    public function verifyAndConsumeOtp(string $mobile, string $otp, ?string $flag = null): array
    {
        $cleanOtp = trim($otp);
        if (!preg_match('/^[1-9]\d{3}$/', $cleanOtp)) {
            return [
                'ok'      => false,
                'message' => 'Invalid Mobile Number or OTP',
            ];
        }

        if ($flag === 'fpassword') {
            $customer = Customer::select('id', 'name', 'email', 'phone')
                ->where('phone', $mobile)
                ->where('otp', $cleanOtp)
                ->first();

            if (!$customer) {
                return [
                    'ok'      => false,
                    'message' => 'Invalid Mobile Number or OTP',
                ];
            }

            $customer->otp = 0;
            $customer->save();

            return [
                'ok'       => true,
                'customer' => $customer,
            ];
        }

        $verification = MobileVerification::where('phone', $mobile)
            ->where('otp', $cleanOtp)
            ->where('otp', '!=', 0)
            ->orderBy('id', 'desc')
            ->first();

        if (!$verification) {
            return [
                'ok'      => false,
                'message' => 'Invalid Mobile Number or OTP',
            ];
        }

        $verification->otp = 0;
        $verification->save();

        return [
            'ok'           => true,
            'verification' => $verification,
        ];
    }
}

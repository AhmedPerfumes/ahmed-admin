<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Botble\Ecommerce\Models\Customer;
use Botble\Ecommerce\Models\MobileVerification;
use Illuminate\Support\Facades\Auth;
use Botble\Ecommerce\Models\OrderAddress;
use Botble\Ecommerce\Models\Review;
use Botble\Ecommerce\Models\Address;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use App\Services\JwtService;
use App\Services\OtpChannelService;

class AuthController extends Controller
{
    public function signup(Request $request) {

        // $validator = Validator::make($request->all(), [
        //     'name'      => 'required|string|max:255',
        //     'email'     => 'required|string|max:255',
        //     'mobile'     => 'required|numeric',
        //     'password'  => 'required|string'
        //     ]);

        // if ($validator->fails()) {
        //     return response()->json($validator->errors());
        // }

        $customer = Customer::where('email', $request->email)->orWhere('phone', $request->mobile)->first();

        if ($customer) {
            return response()->json([
                'message'       => 'Duplicate Email Id Or Mobile Number',
            ]);
        }

        // $customer = Customer::create([
        //     'name'      => $request->name,
        //     'email'     => $request->email,
        //     'phone'     => $request->mobile,
        //     'password'  => Hash::make($request->password)
        // ]);

        // $token = $customer->createToken('auth_token')->plainTextToken;

        $otp = rand(1111, 9999);

        $ch = curl_init();

        $passw = "11F2";
        $pass = "$";
        $p = "E89_6C3";
        $password = $passw.$pass.$p;

        $message = $otp . " is your OTP for Registration\n" .
           $otp . " هو رمز التحقق الخاص بك لإتمام التسجيل";

        $url = "https://myinboxmedia.ae/api/mim/SendSMS?userid=MIM2300278&pwd=" . $password .
            "&mobile=971" . ltrim($request->mobile, $request->mobile[0]) .
            "&sender=Ahmedper&msg=" . urlencode($message) .
            "&msgtype=16";

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");

        $result = curl_exec($ch);
        if (curl_errno($ch)) {
            // echo 'Error:' . curl_error($ch);die;
            \Log::info("Signup SMS API Error", [
                'error' => curl_error($ch),
            ]);die();
        }

        $resp = json_decode($result, true);

        \Log::info("Signup SMS API Response", ['response' => $resp]);
        curl_close ($ch);

        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://waba.myinboxmedia.in/api/sendwaba',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>'{
            "ProfileId": "MIM2400074",
            "APIKey": "#JpXt4fbMCFj",
            "MobileNumber": 971'.ltrim($request->mobile, $request->mobile[0]).',
            "templateName": "websiteauthentication",
            "Parameters": [
                '.$otp.'      
            ],
            "HeaderType": "Text",
            "Text": "",
            "MediaUrl": "",
            "Latitude": 0,
            "Longitude": 0,
            "isTemplate": "true",
            "ButtonOrListJSON": "",
            "SubClientCode": "",
            "HeaderParameter": "",
            "CTAButtonURLParameter":"",
            "CTAButtonURLParameter2" : ""
        }',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            // echo 'Error:' . curl_error($curl);
            \Log::info("Signup What's App API Error", [
                'error' => curl_error($curl),
            ]);
        }
        $resp = json_decode($response, true);

        \Log::info("Signup What's App API Response", ['response' => $resp]);

        curl_close($curl);
        // echo $response;

        // $customer->otp = $otp;
        // $customer->save();

        $Mobile_verification = MobileVerification::create([
            'otp'     => $otp,
            'phone'     => $request->mobile,
        ]);

        return response()->json([
            'message'          => 'OTP Sent on Above Mobile Number'
        ]);
    }

    public function verifyOTP(Request $request) {
        if($request->flag == 'checkout') {
            $validator = Validator::make($request->all(), [
                'mobile'     => 'required|numeric',
                'otp'  => 'required|numeric'
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors());
            }
            $mobile_verification = MobileVerification::where('phone', $request->mobile)->where('otp', $request->otp)->orderBy('id', 'desc')->first();

            if (!$mobile_verification) {
                return response()->json([
                    'message'       => 'Invalid Mobile Number or OTP',
                ]);
            }

            $mobile_verification->otp = 0;
            $mobile_verification->save();

            $customerName = trim((string) $request->input('name', ''));
            $customerEmail = $request->filled('email') ? trim((string) $request->input('email')) : null;

            $customer = Customer::where(function ($q) use ($request, $customerEmail) {
                if ($customerEmail) {
                    $q->where('email', $customerEmail)->orWhere('phone', $request->mobile);
                } else {
                    $q->where('phone', $request->mobile);
                }
            })->first();

            if (!$customer) {
                $customer = Customer::create([
                    'name'      => $customerName !== '' ? $customerName : 'Guest User',
                    'email'     => $customerEmail,
                    'phone'     => $request->mobile,
                    'password'  => Hash::make($request->password ?: '123456')
                ]);
            } else {
                $dirty = false;
                if ($customerName !== '' && (empty($customer->name) || $customer->name === 'Guest User')) {
                    $customer->name = $customerName;
                    $dirty = true;
                }
                if (
                    $customerEmail &&
                    empty($customer->email) &&
                    !Customer::where('email', $customerEmail)->where('id', '!=', $customer->id)->exists()
                ) {
                    $customer->email = $customerEmail;
                    $dirty = true;
                }
                if ($dirty) {
                    $customer->save();
                }
            }

            $sessionData = JwtService::createDeviceSession($customer, $request);

            return response()->json([
                'message'       => 'OTP Verified Successfully',
                'data'          => $customer,
                'access_token'  => $sessionData['access_token'],
                'refresh_token' => $sessionData['refresh_token'],
                'session_id'    => $sessionData['session_id'],
                'token_type'    => 'Bearer'
            ]);

        } else {
            $validator = Validator::make($request->all(), [
                'mobile'     => 'required|numeric',
                'otp'  => 'required|numeric'
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors());
            }

            if($request->flag == 'fpassword') {
                $customer = Customer::select('id', 'name', 'email', 'phone')->where('phone', $request->mobile)->where('otp', $request->otp)->first();

                if (!$customer) {
                    return response()->json([
                        'message'       => 'Invalid Mobile Number or OTP',
                    ]);
                }

                $customer->otp = 0;
                $customer->save();

                $sessionData = JwtService::createDeviceSession($customer, $request);

                return response()->json([
                    'message'       => 'OTP Verified Successfully',
                    'data'          => $customer,
                    'access_token'  => $sessionData['access_token'],
                    'refresh_token' => $sessionData['refresh_token'],
                    'session_id'    => $sessionData['session_id'],
                    'token_type'    => 'Bearer'
                ]);
            }

            $mobile_verification = MobileVerification::where('phone', $request->mobile)->where('otp', $request->otp)->orderBy('id', 'desc')->first();

            if (!$mobile_verification) {
                return response()->json([
                    'message'       => 'Invalid Mobile Number or OTP',
                ]);
            }

            $mobile_verification->otp = 0;
            $mobile_verification->save();

            $validator = Validator::make($request->all(), [
                // 'customer_id'      => 'required',
                'name' => 'required',
                'email' => 'required|email|unique:ec_customers,email,',
                'mobile' => 'required|unique:ec_customers,phone,',
                'password' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json($validator->errors());
            }

            $customer = Customer::create([
                'name'      => $request->name,
                'email'     => $request->email,
                'phone'     => $request->mobile,
                'password'  => Hash::make($request->password)
            ]);

            $apiUrl = env('SMART_VIEW_COUPON_API_URL').'Coupon/Register';

            $postData = [
                'couponId' => "3FDF342E-52C6-4D73-AD84-DA2605E15DF8",
                'customerName'  => $customer->name,
                'email' => $customer->email,
                'mobileNo' => $customer->phone,
            ];

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
            ]);
            
            $apiResponse = curl_exec($ch);

            if (curl_errno($ch)) {
                // echo 'Error:' . curl_error($ch);
                \Log::info('Coupon Register API Error', [
                    'error' => curl_error($ch),
                ]);
            }
            curl_close($ch);
            $resp = json_decode($apiResponse, true);

            \Log::info('Coupon Register API Response', ['response' => $resp]);

            $sessionData = JwtService::createDeviceSession($customer, $request);

            return response()->json([
                'message'       => 'Customer Registered Successfully',
                'data'          => $customer,
                'access_token'  => $sessionData['access_token'],
                'refresh_token' => $sessionData['refresh_token'],
                'session_id'    => $sessionData['session_id'],
                'token_type'    => 'Bearer'
            ]);
        }
    }

    public function signin(Request $request) {

        $validator = Validator::make($request->all(), [
            'mobile'     => 'required|numeric',
            'password'  => 'required|string'
          ]);

        if ($validator->fails()) {
            return response()->json($validator->errors());
        }

        $customer = Customer::select('id', 'name', 'email', 'password', 'phone')->where('phone', $request->mobile)->where('status', 'activated')->first();

        if (!$customer || !Hash::check($request->password, $customer->password)) {
            return response()->json([
                'message'       => 'Invalid Mobile Number or Password or Inactive Status',
            ]);
        }

        // $address = Address::where('customer_id', $customer->id)->get();

        // if(!$address->isEmpty()) {
        //     if ($address->count() == 1) {
        //         $original = $address->first()->replicate(); // clone the model
        //         $original->id = -1; // change ID
        //         $address->push($original); // add to collection
        //     }

        //     $customer->addresses = $address;
        // }

        $sessionData = JwtService::createDeviceSession($customer, $request);

        return response()->json([
            'message'       => 'Login Successfully',
            'data'          => $customer,
            'access_token'  => $sessionData['access_token'],
            'refresh_token' => $sessionData['refresh_token'],
            'session_id'    => $sessionData['session_id'],
            'token_type'    => 'Bearer'
        ]);
    }

    public function refresh(Request $request) {
        // Read refresh token from request payload, header, or cookie
        $refreshToken = $request->input('refresh_token') ?? $request->bearerToken() ?? $request->cookie('refresh_token');
        if (!$refreshToken) {
            return response()->json(['message' => 'Refresh token is required'], 401);
        }

        $sessionData = JwtService::refreshDeviceSession($refreshToken, $request);
        if (!$sessionData) {
            return response()->json(['message' => 'Invalid or expired refresh token'], 401);
        }

        // Return new access token and fresh refresh token in JSON response
        return response()->json([
            'access_token'  => $sessionData['access_token'],
            'refresh_token' => $sessionData['refresh_token'],
            'session_id'    => $sessionData['session_id'],
            'token_type'    => 'Bearer',
        ]);
    }

    public function signout(Request $request) {
        $token = $request->bearerToken() ?? $request->query('token');
        if ($token) {
            JwtService::invalidateToken($token);
        }

        // Also invalidate the refresh token if provided
        $refreshToken = $request->input('refresh_token') ?? $request->cookie('refresh_token');
        if ($refreshToken) {
            JwtService::invalidateToken($refreshToken);
        }

        return response()->json(['message' => 'Logged Out Successfully']);
    }

    public function getSessions(Request $request) {
        $customer = Auth::user();
        if (!$customer) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $currentSessionId = $request->attributes->get('current_session_id') ?? $customer->current_session_id ?? null;
        $sessions = JwtService::getCustomerSessions($customer->id, $currentSessionId);

        return response()->json([
            'status'   => 'success',
            'sessions' => $sessions
        ]);
    }

    public function revokeSession(Request $request) {
        $customer = Auth::user();
        if (!$customer) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $sessionId = $request->input('session_id');
        if (!$sessionId) {
            return response()->json(['message' => 'Session ID is required'], 400);
        }

        $success = JwtService::revokeSession($customer->id, $sessionId);

        return response()->json([
            'status'  => $success ? 'success' : 'error',
            'message' => $success ? 'Device session revoked successfully' : 'Session not found',
        ]);
    }

    public function revokeOtherSessions(Request $request) {
        $customer = Auth::user();
        if (!$customer) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $currentSessionId = $request->attributes->get('current_session_id') ?? $customer->current_session_id ?? '';
        $revokedCount = JwtService::revokeOtherSessions($customer->id, $currentSessionId);

        return response()->json([
            'status'  => 'success',
            'message' => "All other device sessions ($revokedCount) revoked successfully",
        ]);
    }

    public function getCustomer(Request $request)
    {
        $customer = Auth::user() ?? Auth::guard('api')->user();

        if (!$customer) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return response()->json($customer);
    }

    public function sendOTP(Request $request) {

        $validator = Validator::make($request->all(), [
            'mobile'     => 'required|numeric',
            ]);

        if ($validator->fails()) {
            return response()->json($validator->errors());
        }        

        $otp = rand(1111, 9999);

        $ch = curl_init();

        $passw = "11F2";
        $pass = "$";
        $p = "E89_6C3";
        $password = $passw.$pass.$p;

        $message = $otp . " is your OTP for Registration\n" .
           $otp . " هو رمز التحقق الخاص بك لإتمام التسجيل";

        $url = "https://myinboxmedia.ae/api/mim/SendSMS?userid=MIM2300278&pwd=" . $password .
            "&mobile=971" . ltrim($request->mobile, $request->mobile[0]) .
            "&sender=Ahmedper&msg=" . urlencode($message) .
            "&msgtype=16";

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");

        $result = curl_exec($ch);
        if (curl_errno($ch)) {
            // echo 'Error:' . curl_error($ch);die;
            \Log::info("Signup SMS API Error", [
                'error' => curl_error($ch),
            ]);die();
        }

        $resp = json_decode($result, true);

        \Log::info("Signup SMS API Response", ['response' => $resp]);
        curl_close ($ch);

        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://waba.myinboxmedia.in/api/sendwaba',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>'{
            "ProfileId": "MIM2400074",
            "APIKey": "#JpXt4fbMCFj",
            "MobileNumber": 971'.ltrim($request->mobile, $request->mobile[0]).',
            "templateName": "websiteauthentication",
            "Parameters": [
                '.$otp.'      
            ],
            "HeaderType": "Text",
            "Text": "",
            "MediaUrl": "",
            "Latitude": 0,
            "Longitude": 0,
            "isTemplate": "true",
            "ButtonOrListJSON": "",
            "SubClientCode": "",
            "HeaderParameter": "",
            "CTAButtonURLParameter":"",
            "CTAButtonURLParameter2" : ""
        }',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            // echo 'Error:' . curl_error($curl);
            \Log::info("Signup What's App API Error", [
                'error' => curl_error($curl),
            ]);
        }
        $resp = json_decode($response, true);

        \Log::info("Signup What's App API Response", ['response' => $resp]);

        curl_close($curl);
        // echo $response;

        if($request->flag == 'fpassword') {
            $customer = Customer::select('id', 'name', 'email', 'phone')->where('phone', $request->mobile)->first();

            if (!$customer) {
                return response()->json([
                    'message'       => 'Invalid Mobile Number',
                ]);
            }

            $customer->otp = $otp;
            $customer->save();
        } else {
            $mobile_verification = MobileVerification::where('phone', $request->mobile)->get();

            if ($mobile_verification) {
                foreach ($mobile_verification as $key => $value) {
                    MobileVerification::where('phone', $value->phone)->delete();
                }
            }

            $Mobile_verification = MobileVerification::create([
                'otp'     => $otp,
                'phone'     => $request->mobile,
            ]);

            $Mobile_verification->save();
        }

        return response()->json([
            'message'          => 'OTP Sent on Above Mobile Number'
        ]);
    }

    public function submitReview(Request $request)
    {
        
        Review::create([
            'product_id'     => $request?->order_id, // or set if needed
            // 'customer_id'    => $request?->id,
            'customer_name'  => $request?->customer_name ?? 'Guest',
            // 'customer_email' => null,
            'star'           => $request->star ?? 0,
            'comment'        => $request->comment ?? '',
            // 'status'         => 'published', // or 'pending' if needed
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Review submitted successfully.',
        ]);
    }

    public function sendBulkMail(Request $request)
    {
        try {
            // ✅ Validate request
            $request->validate([
                'html_file' => 'required|file|mimes:html,txt',
                'emails' => 'required|array',
                'emails.*' => 'email'
            ]);

            // ✅ Read HTML file content
            $htmlContent = file_get_contents($request->file('html_file')->getRealPath());

            $emails = $request->emails;

            $successCount = 0;
            $failedEmails = [];

            foreach ($emails as $email) {

                try {
                    $mail = new PHPMailer(true);

                    // SMTP config
                    $mail->SMTPDebug = 0;
                    $mail->isSMTP();
                    $mail->Host = env('MAIL_HOST');
                    $mail->SMTPAuth = true;
                    $mail->Username = env('MAIL_USERNAME');
                    $mail->Password = env('MAIL_PASSWORD');
                    $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                    $mail->Port = env('MAIL_PORT');

                    // Sender & receiver
                    $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                    $mail->addAddress($email);

                    // Optional CC
                    $mail->addCC(env('MAIL_FROM_ADDRESS'));

                    // Email content
                    $mail->isHTML(true);
                    $mail->Subject = 'Ahmed Perfumes - New Launch';
                    $mail->Body = $htmlContent;

                    $mail->send();
                    $successCount++;

                } catch (\Exception $e) {
                    $failedEmails[] = [
                        'email' => $email,
                        'error' => $e->getMessage()
                    ];
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Bulk email process completed',
                'sent' => $successCount,
                'failed' => $failedEmails
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    
    /**
     * WhatsApp-first Signup OTP endpoint (/api/otp/signup)
     */
    public function signupOtpChannel(Request $request, OtpChannelService $otpService)
    {
        $validator = Validator::make($request->all(), [
            'mobile'  => 'required|numeric',
            'channel' => 'nullable|string|in:whatsapp,sms,both',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors());
        }

        $customer = Customer::where('email', $request->email)
            ->orWhere('phone', $request->mobile)
            ->first();

        if ($customer) {
            return response()->json([
                'message' => 'Duplicate Email Id Or Mobile Number',
            ]);
        }

        $result = $otpService->sendAndStoreOtp(
            (string) $request->mobile,
            (string) $request->input('channel', 'whatsapp'),
            'signup'
        );

        return response()->json([
            'message' => $result['message'],
            'channel' => $result['channel'] ?? 'whatsapp',
        ]);
    }

    /**
     * WhatsApp-first Send / Resend OTP endpoint (/api/otp/send)
     */
    public function sendOtpChannel(Request $request, OtpChannelService $otpService)
    {
        $validator = Validator::make($request->all(), [
            'mobile'  => 'required|numeric',
            'channel' => 'nullable|string|in:whatsapp,sms,both',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors());
        }

        $result = $otpService->sendAndStoreOtp(
            (string) $request->mobile,
            (string) $request->input('channel', 'whatsapp'),
            $request->flag ? (string) $request->flag : null
        );

        if (!$result['ok']) {
            return response()->json([
                'message' => $result['message'],
            ]);
        }

        return response()->json([
            'message' => $result['message'],
            'channel' => $result['channel'],
        ]);
    }

    /**
     * Verify OTP endpoint for WhatsApp-first flows (/api/otp/verify)
     */
    public function verifyOtpChannel(Request $request, OtpChannelService $otpService)
    {
        $validator = Validator::make($request->all(), [
            'mobile' => 'required|numeric',
            'otp'    => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors());
        }

        $flag = $request->flag ? (string) $request->flag : null;
        $verified = $otpService->verifyAndConsumeOtp(
            (string) $request->mobile,
            (string) $request->otp,
            $flag
        );

        if (!$verified['ok']) {
            return response()->json([
                'message' => $verified['message'],
            ]);
        }

        if ($flag === 'checkout') {
            $customerName = trim((string) $request->input('name', ''));
            $customerEmail = $request->filled('email') ? trim((string) $request->input('email')) : null;

            $customer = Customer::where(function ($q) use ($request, $customerEmail) {
                if ($customerEmail) {
                    $q->where('email', $customerEmail)->orWhere('phone', $request->mobile);
                } else {
                    $q->where('phone', $request->mobile);
                }
            })->first();

            if (!$customer) {
                $customer = Customer::create([
                    'name'     => $customerName !== '' ? $customerName : 'Guest User',
                    'email'    => $customerEmail,
                    'phone'    => $request->mobile,
                    'password' => Hash::make($request->password ?: '123456'),
                ]);
            } else {
                $dirty = false;
                if ($customerName !== '' && (empty($customer->name) || $customer->name === 'Guest User')) {
                    $customer->name = $customerName;
                    $dirty = true;
                }
                if (
                    $customerEmail &&
                    empty($customer->email) &&
                    !Customer::where('email', $customerEmail)->where('id', '!=', $customer->id)->exists()
                ) {
                    $customer->email = $customerEmail;
                    $dirty = true;
                }
                if ($dirty) {
                    $customer->save();
                }
            }

            $sessionData = JwtService::createDeviceSession($customer, $request);

            return response()->json([
                'message'       => 'OTP Verified Successfully',
                'data'          => $customer,
                'access_token'  => $sessionData['access_token'],
                'refresh_token' => $sessionData['refresh_token'],
                'session_id'    => $sessionData['session_id'],
                'token_type'    => 'Bearer',
            ]);
        }

        if ($flag === 'fpassword') {
            $customer = $verified['customer'];
            $sessionData = JwtService::createDeviceSession($customer, $request);

            return response()->json([
                'message'       => 'OTP Verified Successfully',
                'data'          => $customer,
                'access_token'  => $sessionData['access_token'],
                'refresh_token' => $sessionData['refresh_token'],
                'session_id'    => $sessionData['session_id'],
                'token_type'    => 'Bearer',
            ]);
        }

        // Signup / Standalone mobile verification
        if (!$request->filled('email') && !$request->filled('password')) {
            $customer = Customer::where('phone', $request->mobile)->first();
            if (!$customer) {
                $customer = Customer::create([
                    'name'     => $request->input('name', 'Customer'),
                    'email'    => $request->email,
                    'phone'    => $request->mobile,
                    'password' => Hash::make('123456'),
                ]);
            }

            $sessionData = JwtService::createDeviceSession($customer, $request);

            return response()->json([
                'message'       => 'OTP Verified Successfully',
                'data'          => $customer,
                'access_token'  => $sessionData['access_token'],
                'refresh_token' => $sessionData['refresh_token'],
                'session_id'    => $sessionData['session_id'],
                'token_type'    => 'Bearer',
            ]);
        }

        $regValidator = Validator::make($request->all(), [
            'name'     => 'required',
            'email'    => 'required|email|unique:ec_customers,email,',
            'mobile'   => 'required|unique:ec_customers,phone,',
            'password' => 'required',
        ]);

        if ($regValidator->fails()) {
            return response()->json($regValidator->errors());
        }

        $customer = Customer::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'phone'    => $request->mobile,
            'password' => Hash::make($request->password),
        ]);

        $apiUrl = env('SMART_VIEW_COUPON_API_URL') . 'Coupon/Register';
        $postData = [
            'couponId'     => '3FDF342E-52C6-4D73-AD84-DA2605E15DF8',
            'customerName' => $customer->name,
            'email'        => $customer->email,
            'mobileNo'     => $customer->phone,
        ];

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $apiResponse = curl_exec($ch);
        if (curl_errno($ch)) {
            \Log::info('Coupon Register API Error', ['error' => curl_error($ch)]);
        }
        curl_close($ch);
        \Log::info('Coupon Register API Response', ['response' => json_decode($apiResponse, true)]);

        $sessionData = JwtService::createDeviceSession($customer, $request);

        return response()->json([
            'message'       => 'Customer Registered Successfully',
            'data'          => $customer,
            'access_token'  => $sessionData['access_token'],
            'refresh_token' => $sessionData['refresh_token'],
            'session_id'    => $sessionData['session_id'],
            'token_type'    => 'Bearer',
        ]);
    }
    

}

<?php

/*
 * SmartView coupon settings.
 *
 * Each key is the country code the admin selects. `company` is the value sent
 * to SmartView's Coupon/Register API. Phone rules are used to normalise the
 * numbers coming from uploaded files.
 *
 * Add a country here (and nowhere else) to make it available in the
 * "Bulk Coupon Registration" page and the review approval screen.
 */
return [
    'coupon_api_url' => env('SMART_VIEW_COUPON_API_URL'),

    // Per-call timeout (seconds). Keep batch size x timeout well under the
    // request time limit set in CouponRegistrationController::register().
    'timeout' => 10,

    'countries' => [
        'UAE' => ['label' => 'UAE',          'company' => 'UAE', 'dial_code' => '971', 'local_prefix' => '0', 'national_length' => 9],
        'KSA' => ['label' => 'Saudi Arabia', 'company' => 'KSA', 'dial_code' => '966', 'local_prefix' => '0', 'national_length' => 9],
        'OMN' => ['label' => 'Oman',         'company' => 'OMN', 'dial_code' => '968', 'local_prefix' => '',  'national_length' => 8],
    ],
];

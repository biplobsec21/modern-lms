<?php

return [

    /*
    |--------------------------------------------------------------------------
    | One-time passcodes
    |--------------------------------------------------------------------------
    |
    | A passcode is numeric, bound to one mobile number and one purpose, and
    | stored only as a keyed hash. These values are defaults; changing them
    | needs no schema change.
    |
    */

    'length' => (int) env('OTP_LENGTH', 6),

    'expires_in_seconds' => (int) env('OTP_EXPIRES_IN_SECONDS', 300),

    // Wrong codes allowed per passcode before it is invalidated.
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),

    // Waiting time before another passcode may be sent to the same number for the same purpose.
    'resend_after_seconds' => (int) env('OTP_RESEND_AFTER_SECONDS', 60),

    /*
    |--------------------------------------------------------------------------
    | Request limits
    |--------------------------------------------------------------------------
    |
    | How many passcodes may be issued per mobile number (across purposes) and
    | per requesting address inside the time window.
    |
    */

    'limits' => [
        'per_mobile' => [
            'max_requests' => (int) env('OTP_MOBILE_MAX_REQUESTS', 5),
            'window_seconds' => (int) env('OTP_MOBILE_WINDOW_SECONDS', 900),
        ],
        'per_ip' => [
            'max_requests' => (int) env('OTP_IP_MAX_REQUESTS', 20),
            'window_seconds' => (int) env('OTP_IP_WINDOW_SECONDS', 900),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS driver
    |--------------------------------------------------------------------------
    |
    | "log" writes the message to the application log (refused in production),
    | "null" discards it. A real provider is added as another driver later.
    |
    | Laravel reads the bare word null in an env file as "no value", so
    | SMS_DRIVER=null arrives here as PHP null; OtpServiceProvider treats
    | that as the "null" driver.
    |
    */

    'sms_driver' => env('SMS_DRIVER', 'log'),

];

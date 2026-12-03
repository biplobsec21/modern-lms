<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default phone region
    |--------------------------------------------------------------------------
    |
    | ISO 3166-1 alpha-2 region used to interpret mobile numbers entered in
    | local form (for example 017XXXXXXXX). Numbers are stored in E.164.
    |
    */

    'phone_region' => env('APP_PHONE_REGION', 'BD'),

    /*
    |--------------------------------------------------------------------------
    | Default organization time zone
    |--------------------------------------------------------------------------
    |
    | IANA time zone given to a new organization when none is chosen. Times
    | are stored in UTC and displayed in the organization's zone.
    |
    */

    'default_timezone' => env('LMS_DEFAULT_TIMEZONE', 'Asia/Dhaka'),

    /*
    |--------------------------------------------------------------------------
    | Interface languages
    |--------------------------------------------------------------------------
    |
    | Languages the interface ships in, keyed by locale, each labelled in its
    | own language. An organization's default language is one of these, and
    | every key needs a lang/{locale}.json file.
    |
    */

    'locales' => [
        'en' => 'English',
        'bn' => 'বাংলা',
    ],

];

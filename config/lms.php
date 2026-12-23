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

    /*
    |--------------------------------------------------------------------------
    | Stored files
    |--------------------------------------------------------------------------
    |
    | Uploads (RES-06 to RES-09, SEC-08). Which types each purpose accepts is
    | declared in code (App\Domain\Files\FilePurpose); the limits, scanner and
    | retention periods are set here. Deployed environments must use the
    | "clamav" scanner: the application refuses to boot in production with
    | any other.
    |
    */

    'files' => [
        'disk' => env('FILES_DISK', 'files'),

        // Maximum upload size in bytes, per purpose.
        'limits' => [
            'organization_logo' => 2 * 1024 * 1024,
            // The web server and PHP must accept uploads at least this large.
            'lesson_image' => 5 * 1024 * 1024,
            // A file in the resource library (RES-06).
            'resource' => 25 * 1024 * 1024,
        ],

        // Download links expire this many seconds after they are issued.
        'link_lifetime' => 300,

        'scanner' => env('FILE_SCANNER', 'local'),

        'clamav' => [
            'socket' => env('CLAMAV_SOCKET'),
            'host' => env('CLAMAV_HOST', '127.0.0.1'),
            'port' => (int) env('CLAMAV_PORT', 3310),
            'timeout' => (int) env('CLAMAV_TIMEOUT', 30),
        ],

        'retention' => [
            // Clean files nothing started using.
            'unused_hours' => 24,
            // Files whose check never finished are rejected.
            'pending_days' => 7,
            // Records of infected and rejected files.
            'refused_days' => 30,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional modules
    |--------------------------------------------------------------------------
    |
    | Feature flags (ORG-11) switch the optional modules of spec section 5.1.
    | "available" lists the keys of App\Enums\Feature whose module this
    | codebase contains; every other module is off for every organization,
    | whatever is stored. The change that builds a module adds its key here.
    | Deliberately not read from the environment: a deployment cannot switch
    | on a module the code does not have.
    |
    */

    'features' => [
        'available' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Course languages
    |--------------------------------------------------------------------------
    |
    | Languages a course can be taught in (CRS-02), keyed by language code,
    | each labelled in its own language. Separate from the interface
    | languages above: a center may teach in a language the interface does
    | not ship. A new course defaults to its organization's default language
    | when that is listed here, else to the first entry.
    |
    */

    'course_languages' => [
        'en' => 'English',
        'bn' => 'বাংলা',
        'ar' => 'العربية',
        'hi' => 'हिन्दी',
        'ur' => 'اردو',
        'ms' => 'Bahasa Melayu',
        'ko' => '한국어',
        'ja' => '日本語',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rich text
    |--------------------------------------------------------------------------
    |
    | Link texts that say nothing about where a link goes. The accessibility
    | check reports a link whose whole text is one of these (A11Y-09). Case
    | and punctuation are ignored. A language mark in rich text may name any
    | of the course languages above.
    |
    */

    'rich_text' => [
        'generic_link_phrases' => [
            'click here', 'here', 'click', 'read more', 'more', 'learn more', 'see more',
            'this link', 'link', 'this', 'this page', 'details', 'more details',
            'এখানে ক্লিক করুন', 'এখানে', 'ক্লিক করুন', 'আরও পড়ুন', 'আরও', 'আরও জানুন', 'লিংক', 'এই লিংক', 'বিস্তারিত',
        ],
    ],

];

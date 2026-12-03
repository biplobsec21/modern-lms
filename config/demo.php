<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | Demo mode gives non-production environments ready-made accounts and a
    | fixed one-time passcode. It is off unless DEMO_MODE is set. The
    | application refuses to boot in production when any of these three
    | values is set (see App\Support\Demo\AssertDemoModeIsSafe).
    |
    */

    'enabled' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOL),

    // Shared password of every demo user. An empty value (as in .env.example) means "not set".
    'password' => env('DEMO_USER_PASSWORD') === '' ? null : env('DEMO_USER_PASSWORD'),

    // Passcode accepted wherever a one-time passcode is asked for. Empty means "not set".
    'otp' => env('DEMO_OTP') === '' ? null : env('DEMO_OTP'),

    /*
    |--------------------------------------------------------------------------
    | Reserved demo number block
    |--------------------------------------------------------------------------
    |
    | Mobile numbers starting with this E.164 prefix are demo numbers: no
    | passcode message is ever sent to them.
    |
    */

    'reserved_prefix' => '+88013000',

    /*
    |--------------------------------------------------------------------------
    | Demo personas
    |--------------------------------------------------------------------------
    |
    | One entry per user type. Each entry needs a "mobile" key (local or E.164
    | form), a "name" and an organization "role"; numbers listed here are treated as
    | demo numbers as well.
    |
    */

    'personas' => [
        'platform_administrator' => ['name' => 'Demo Platform Administrator', 'mobile' => '01300000001', 'role' => 'admin'],
        'organization_owner' => ['name' => 'Demo Organization Owner', 'mobile' => '01300000002', 'role' => 'owner'],
        'organization_administrator' => ['name' => 'Demo Organization Administrator', 'mobile' => '01300000003', 'role' => 'admin'],
        // Also a member of the second demo organization, with a different
        // role there: the cross-organization demo account.
        'training_manager' => ['name' => 'Demo Training Manager', 'mobile' => '01300000004', 'role' => 'admin', 'also_member_of' => ['demo-skills-institute' => 'member']],
        'teacher' => ['name' => 'Demo Teacher', 'mobile' => '01300000005', 'role' => 'member'],
        'assessor' => ['name' => 'Demo Assessor', 'mobile' => '01300000006', 'role' => 'member'],
        'learner' => ['name' => 'Demo Learner', 'mobile' => '01300000007', 'role' => 'member'],
        'guardian' => ['name' => 'Demo Guardian', 'mobile' => '01300000008', 'role' => 'member'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo organizations
    |--------------------------------------------------------------------------
    |
    | Every demo user belongs to the first organization. The "role" of a
    | persona is the nearest existing organization role (owner, admin, member)
    | until the Phase 1 roles exist; only this file needs editing then. The
    | second organization exists so that switching between organizations and
    | the isolation between them can be tried by hand.
    |
    */

    'organization' => ['name' => 'Demo Training Center', 'slug' => 'demo-training-center'],

    'other_organizations' => [
        ['name' => 'Demo Skills Institute', 'slug' => 'demo-skills-institute'],
    ],

];

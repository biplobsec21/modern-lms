<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Reserved organization slugs
    |--------------------------------------------------------------------------
    |
    | An organization's slug is the first path segment of its pages
    | (/{organization}/...), so it must never clash with an application path.
    | The first segment of every registered route is reserved as well; this
    | list covers paths that exist only conditionally or are reserved for
    | later features (TEN-02).
    |
    */

    'reserved_slugs' => [
        '.well-known', 'admin', 'api', 'assets', 'build', 'dashboard',
        'forgot-password', 'health', 'invitations', 'login', 'logout',
        'no-organization', 'organizations', 'password', 'platform', 'register',
        'reset-password', 'set-password', 'settings', 'storage', 'support',
        'two-factor', 'up', 'user', 'users', 'verify',
    ],

    /*
    |--------------------------------------------------------------------------
    | Global tables
    |--------------------------------------------------------------------------
    |
    | Tables that are not owned by one organization and therefore carry no
    | organization_id. Every other table must have one; the isolation suite
    | fails when a table is neither (TEN-10).
    |
    */

    'global_tables' => [
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs',
        'audit_chain_heads', 'migrations', 'organizations', 'otp_challenges',
        'passkeys', 'password_reset_tokens', 'platform_audit_logs', 'sessions', 'users',
    ],

];

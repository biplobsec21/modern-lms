<?php

/*
|--------------------------------------------------------------------------
| Audit trail (AUD-01..09)
|--------------------------------------------------------------------------
|
| keys            Chain keys by version. Every entry stores the version it was
|                 signed with, so an old key stays here after rotation and old
|                 entries can still be verified. Never store a key in the
|                 database.
| retention       Months to keep each history. Below minimum_months the
|                 retention run refuses to start (AUD-09).
| export          The most rows one CSV export may contain.
|
*/

$previousKeys = [];

foreach (array_filter(explode(',', (string) env('AUDIT_CHAIN_PREVIOUS_KEYS', ''))) as $pair) {
    [$version, $key] = array_pad(explode(':', $pair, 2), 2, '');
    $previousKeys[(int) $version] = $key;
}

return [

    'key_version' => (int) env('AUDIT_CHAIN_KEY_VERSION', 1),

    // array_replace keeps the version numbers as keys; a spread would renumber them.
    'keys' => array_filter(array_replace($previousKeys, [
        (int) env('AUDIT_CHAIN_KEY_VERSION', 1) => env('AUDIT_CHAIN_KEY'),
    ]), fn ($key) => is_string($key) && $key !== ''),

    'retention' => [
        'organization_months' => (int) env('AUDIT_RETENTION_ORGANIZATION_MONTHS', 24),
        'platform_months' => (int) env('AUDIT_RETENTION_PLATFORM_MONTHS', 12),
        'minimum_months' => 12,
    ],

    'export' => [
        'max_rows' => (int) env('AUDIT_EXPORT_MAX_ROWS', 10000),
    ],

    'maintenance_connection' => 'audit_maintenance',

];

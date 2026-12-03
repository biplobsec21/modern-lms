<?php

use App\Http\Middleware\DenyHorizonDashboard;
use Illuminate\Support\Str;

/*
 * Horizon supervises the queue workers and keeps their metrics (OPS-06). Its
 * web dashboard is turned off: platform administrators use the console's
 * queues page instead (openspec: background-jobs, design decision 2).
 */
return [

    'name' => env('HORIZON_NAME'),

    'domain' => env('HORIZON_DOMAIN'),

    'path' => env('HORIZON_PATH', 'horizon'),

    'use' => 'default',

    'prefix' => env(
        'HORIZON_PREFIX',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_horizon:'
    ),

    // Every dashboard and API route answers "not found".
    'middleware' => ['web', DenyHorizonDashboard::class],

    // Seconds of wait that count as "long" per queue (NFR-04 targets).
    'waits' => [
        'redis:assessments' => 10,
        'redis:notifications' => 60,
        'redis:default' => 120,
        'redis:bulk' => 900,
    ],

    // Minutes. Failed jobs are kept in the database (`failed_jobs`, pruned
    // after 30 days), so Horizon's own Redis copy is short-lived.
    'trim' => [
        'recent' => 60,
        'pending' => 60,
        'completed' => 60,
        'recent_failed' => 1440,
        'failed' => 1440,
        'monitored' => 1440,
    ],

    'silenced' => [],

    'silenced_tags' => [],

    'metrics' => [
        'trim_snapshots' => [
            'job' => 24,
            'queue' => 24,
        ],
    ],

    'fast_termination' => false,

    'memory_limit' => 64,

    /*
     * One supervisor per queue, so a backlog on one never delays another
     * (TEN-07). Timeouts stay below the Redis `retry_after` (1900 s).
     */
    'defaults' => [
        'assessments' => [
            'connection' => 'redis',
            'queue' => ['assessments'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'minProcesses' => 1,
            'maxProcesses' => 1,
            'memory' => 128,
            'tries' => 1,
            'timeout' => 60,
            'nice' => 0,
        ],
        'notifications' => [
            'connection' => 'redis',
            'queue' => ['notifications'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'minProcesses' => 1,
            'maxProcesses' => 1,
            'memory' => 128,
            'tries' => 1,
            'timeout' => 60,
            'nice' => 0,
        ],
        'default' => [
            'connection' => 'redis',
            'queue' => ['default'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'minProcesses' => 1,
            'maxProcesses' => 1,
            'memory' => 128,
            'tries' => 1,
            'timeout' => 300,
            'nice' => 0,
        ],
        'bulk' => [
            'connection' => 'redis',
            'queue' => ['bulk'],
            'balance' => 'simple',
            'minProcesses' => 1,
            'maxProcesses' => 1,
            'memory' => 256,
            'tries' => 1,
            'timeout' => 1800,
            'nice' => 10,
        ],
    ],

    /*
     * Matched in order with Str::is: local development first, then every
     * other environment (staging, production).
     */
    'environments' => [
        'local' => [],

        '*' => [
            'assessments' => ['minProcesses' => 2, 'maxProcesses' => 6, 'balanceMaxShift' => 1, 'balanceCooldown' => 3],
            'notifications' => ['maxProcesses' => 4, 'balanceMaxShift' => 1, 'balanceCooldown' => 3],
            'default' => ['maxProcesses' => 4, 'balanceMaxShift' => 1, 'balanceCooldown' => 3],
            'bulk' => ['maxProcesses' => 2],
        ],
    ],

    'watch' => [
        'app',
        'bootstrap',
        'config/**/*.php',
        'database/**/*.php',
        'public/**/*.php',
        'resources/**/*.php',
        'routes',
        'composer.lock',
        'composer.json',
        '.env',
    ],
];

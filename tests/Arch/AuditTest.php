<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Audit trail architecture rules (AUD-01, AUD-03, AUD-07)
|--------------------------------------------------------------------------
|
| Audit entries are written only through App\Support\Audit\AuditLog and read
| only through the audit support classes, the console commands and the
| audit page. Every Action that changes data records an entry; the ones
| that do not are listed below with the reason.
|
*/

use App\Models\AuditEntry;
use App\Models\PlatformAuditEntry;
use App\Support\Audit\AuditChain;
use App\Support\Audit\AuditRetention;

const AUDIT_BASE_PATH = __DIR__.'/../..';

/**
 * Actions that change data without an audit entry of their own, with the
 * reason. Read-only Actions, data objects and traits need no entry here.
 */
const ACTIONS_WITHOUT_AUDIT_ENTRY = [
    // A rehash of the password on sign-in; the sign-in itself is recorded by RecordSecurityEvents.
    'app/Actions/Auth/AuthenticateWithMobile.php',
    // Issue and check passcodes; the change they unlock is recorded when it is made.
    'app/Actions/Otp/IssueOtp.php',
    'app/Actions/Otp/VerifyOtp.php',
    'app/Actions/Auth/RequestPasswordReset.php',
    'app/Actions/Account/RequestMobileChange.php',
    // Stores a pending upload; nothing changes until its check passes, and the
    // outcome is recorded then (ApplyOrganizationLogo, file.infected, file.rejected).
    'app/Actions/Files/StoreUpload.php',
];

/** Signs that a file writes to the database. */
const AUDIT_WRITE_PATTERNS = [
    '/DB::transaction\(/',
    '/->(save|update|delete|forceDelete|create|insert|forceFill)\(/',
    '/::(create|insert)\(/',
];

arch('audit entries are read and written only by the audit support classes, commands and page')
    ->expect([AuditEntry::class, PlatformAuditEntry::class, AuditChain::class])
    ->toOnlyBeUsedIn([
        'App\Support\Audit',
        'App\Console\Commands',
        'App\Http\Controllers\Organizations\AuditLogController',
    ]);

arch('the retention run is started only by its command')
    ->expect(AuditRetention::class)
    ->toOnlyBeUsedIn(['App\Console\Commands\PruneAuditLog']);

test('every Action that writes data records an audit entry', function () {
    $missing = [];
    $checked = 0;
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(AUDIT_BASE_PATH.'/app/Actions', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $relative = ltrim(str_replace(realpath(AUDIT_BASE_PATH), '', (string) realpath($file->getPathname())), '/');
        $source = (string) file_get_contents($file->getPathname());

        $writes = array_filter(AUDIT_WRITE_PATTERNS, fn (string $pattern) => preg_match($pattern, $source) === 1) !== [];
        $isClass = preg_match('/^(final |readonly |abstract )*class /m', $source) === 1;

        if (! $isClass || ! $writes || in_array($relative, ACTIONS_WITHOUT_AUDIT_ENTRY, true)) {
            continue;
        }

        $checked++;

        if (! str_contains($source, 'use App\Support\Audit\AuditLog;')) {
            $missing[] = $relative;
        }
    }

    expect($checked)->toBeGreaterThanOrEqual(15)
        ->and($missing)->toBe([], 'These Actions change data but record no audit entry: '.implode(', ', $missing));
});

test('the list of Actions without an audit entry names existing files', function () {
    foreach (ACTIONS_WITHOUT_AUDIT_ENTRY as $file) {
        expect(AUDIT_BASE_PATH.'/'.$file)->toBeFile();
    }
});

test('no Action records the retired single-role change', function () {
    $found = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(AUDIT_BASE_PATH.'/app', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() === 'php'
            && ! str_ends_with($file->getPathname(), 'app/Enums/AuditAction.php')
            && str_contains((string) file_get_contents($file->getPathname()), 'MemberRoleChanged')) {
            $found[] = str_replace(realpath(AUDIT_BASE_PATH).'/', '', (string) realpath($file->getPathname()));
        }
    }

    expect($found)->toBe([], 'member.role_changed is retired (ROL-13); record member.role_granted or member.role_revoked.');
});

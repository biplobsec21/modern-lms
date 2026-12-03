<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Models\AuditEntry;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\PlatformAuditEntry;
use App\Support\Audit\AuditEntryImmutable;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Append-only audit storage (AUD-03, AUD-07).
 */
function anOrganizationEntry(): array
{
    $organization = Organization::factory()->create();
    $entry = app(AuditLog::class)->record($organization, AuditAction::OrganizationRenamed, AuditSubject::for($organization));

    return [$organization, $entry];
}

test('the database refuses to update an audit entry', function (string $table) {
    [, $entry] = anOrganizationEntry();
    $platform = app(AuditLog::class)->recordPlatform(AuditAction::SignedOut);
    $id = $table === 'audit_logs' ? $entry->id : $platform->id;

    expect(fn () => DB::table($table)->where('id', $id)->update(['action' => 'tampered']))
        ->toThrow(QueryException::class, 'Audit entries are append-only.');

    expect(DB::table($table)->where('id', $id)->value('action'))->not->toBe('tampered');
})->with(['audit_logs', 'platform_audit_logs']);

test('the database refuses to delete an audit entry outside the retention run', function (string $table) {
    [, $entry] = anOrganizationEntry();
    $platform = app(AuditLog::class)->recordPlatform(AuditAction::SignedOut);
    $id = $table === 'audit_logs' ? $entry->id : $platform->id;

    expect(fn () => DB::table($table)->where('id', $id)->delete())
        ->toThrow(QueryException::class, 'only be removed by the retention run');

    expect(DB::table($table)->where('id', $id)->exists())->toBeTrue();
})->with(['audit_logs', 'platform_audit_logs']);

test('a session that set the retention flag may delete', function () {
    [, $entry] = anOrganizationEntry();

    DB::statement('SET @lms_audit_retention = 1');

    try {
        expect(DB::table('audit_logs')->where('id', $entry->id)->delete())->toBe(1);
    } finally {
        DB::statement('SET @lms_audit_retention = NULL');
    }
});

test('the models refuse to change or delete an entry', function () {
    [$organization, $entry] = anOrganizationEntry();

    withinOrganization($organization, function () use ($entry) {
        $entry->action = 'tampered';

        expect(fn () => $entry->save())->toThrow(AuditEntryImmutable::class)
            ->and(fn () => $entry->delete())->toThrow(AuditEntryImmutable::class);
    });

    $platform = app(AuditLog::class)->recordPlatform(AuditAction::SignedOut);

    expect(fn () => $platform->delete())->toThrow(AuditEntryImmutable::class);
});

test('organization entries are organization-owned and invisible from another organization', function () {
    [$organization, $entry] = anOrganizationEntry();
    $other = Organization::factory()->create();

    expect(withinOrganization($organization, fn () => AuditEntry::query()->pluck('id')->all()))->toContain($entry->id)
        ->and(withinOrganization($other, fn () => AuditEntry::query()->count()))->toBe(0);
});

test('platform entries do not belong to any organization', function () {
    expect(Schema::hasColumn('platform_audit_logs', 'organization_id'))->toBeFalse()
        ->and(PlatformAuditEntry::query()->count())->toBe(0);
});

test('invitations get a public identifier', function () {
    $organization = Organization::factory()->create();
    $invitation = Invitation::factory()->create(['organization_id' => $organization->id]);

    expect(Str::isUlid($invitation->public_id))->toBeTrue();
});

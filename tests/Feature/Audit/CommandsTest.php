<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Models\Organization;
use App\Support\Audit\AuditChain;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditVerifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * lms:audit:verify and lms:audit:prune (AUD-05, AUD-07, AUD-09).
 */
beforeEach(function () {
    // RefreshDatabase keeps each test inside one transaction on the default
    // connection; a second connection would not see its rows.
    config(['audit.maintenance_connection' => config('database.default')]);

    $this->organization = Organization::factory()->create();
});

/**
 * One organization entry and one platform entry at each of the given ages.
 */
function auditEntriesAged(Organization $organization, array $monthsAgo): void
{
    foreach ($monthsAgo as $months) {
        test()->travelTo(Carbon::parse('2026-12-03 12:00:00')->subMonthsNoOverflow($months));
        app(AuditLog::class)->record($organization, AuditAction::OrganizationRenamed, metadata: ['age' => $months]);
        app(AuditLog::class)->recordPlatform(AuditAction::SignedOut, metadata: ['age' => $months]);
    }

    test()->travelTo(Carbon::parse('2026-12-03 12:00:00'));
}

test('verify reports untouched histories as intact and logs the head of each', function () {
    $log = fakeSecurityLog();
    auditEntriesAged($this->organization, [2, 1, 0]);

    $this->artisan('lms:audit:verify')
        ->expectsOutputToContain('All 2 histories are intact.')
        ->assertSuccessful();

    $checked = collect($log->getRecords())->filter(fn ($record) => $record->message === 'audit.chain_checked');

    expect($checked)->toHaveCount(2)
        ->and($checked->pluck('context.head_sequence')->all())->each->toBe(3);
});

test('verify names the first broken link and fails', function () {
    auditEntriesAged($this->organization, [2, 1, 0]);

    $row = (array) DB::table('audit_logs')->where('organization_id', $this->organization->id)->where('sequence', 2)->sole();

    DB::statement('SET @lms_audit_retention = 1');

    try {
        DB::table('audit_logs')->where('id', $row['id'])->delete();
    } finally {
        DB::statement('SET @lms_audit_retention = NULL');
    }

    DB::table('audit_logs')->insert([...$row, 'metadata' => '{"age":99}']);

    $chain = AuditChain::forOrganization($this->organization->id);

    $this->artisan('lms:audit:verify')
        ->expectsOutputToContain("{$chain}: entry 2.")
        ->assertFailed();
});

test('prune removes entries older than each period, keeps the rest and records itself', function () {
    // Defaults: organization 24 months, platform 12 months.
    auditEntriesAged($this->organization, [30, 25, 18, 13, 6, 0]);

    $this->artisan('lms:audit:prune')
        ->expectsOutputToContain('Removed 2 organization entries before 2024-12-03 and 4 platform entries before 2025-12-03.')
        ->assertSuccessful();

    expect(auditEntries($this->organization)->pluck('metadata.age')->all())->toBe([18, 13, 6, 0])
        ->and(platformAuditEntries(AuditAction::SignedOut)->pluck('metadata.age')->all())->toBe([6, 0]);

    $run = platformAuditEntries(AuditAction::AuditRetentionRun)->sole();

    expect($run->actor_type)->toBe('system')
        ->and($run->ip_address)->toBeNull()
        ->and($run->metadata)->toBe([
            'organization_cutoff' => '2024-12-03T12:00:00Z',
            'platform_cutoff' => '2025-12-03T12:00:00Z',
            'organization_removed' => 2,
            'platform_removed' => 4,
        ]);

    expect(collect(app(AuditVerifier::class)->verifyAll())->every(fn ($report) => $report->intact))->toBeTrue();
});

test('prune refuses a period below the minimum and removes nothing', function (string $key) {
    config(["audit.retention.{$key}" => 6]);
    auditEntriesAged($this->organization, [30]);

    $this->artisan('lms:audit:prune')
        ->expectsOutputToContain('the minimum is 12 months')
        ->assertFailed();

    expect(auditEntries($this->organization))->toHaveCount(1)
        ->and(platformAuditEntries())->toHaveCount(1);
})->with(['organization_months', 'platform_months']);

test('prune leaves the retention flag off afterwards', function () {
    $this->artisan('lms:audit:prune')->assertSuccessful();

    expect(DB::selectOne('SELECT @lms_audit_retention AS flag')->flag)->toBeNull();
});

test('both commands are scheduled daily', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('lms:audit:prune')
        ->expectsOutputToContain('lms:audit:verify')
        ->assertSuccessful();
});

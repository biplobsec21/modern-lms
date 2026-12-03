<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Users/Support.php';

/**
 * Reviewing and exporting the organization audit history (AUD-04).
 */
beforeEach(function () {
    $this->withoutVite();

    ['organization' => $this->organization, 'owner' => $this->owner, 'admin' => $this->admin, 'member' => $this->member] = organizationWithStaff();
    $this->organization->update(['timezone' => 'Asia/Dhaka']);

    $log = app(AuditLog::class);

    // Ten days ago, the owner renames the organization; three days ago the
    // admin creates a user; today the admin resets that user's password.
    $this->travelTo(Carbon::parse('2026-11-23 04:00:00', 'UTC'));
    $log->record($this->organization, AuditAction::OrganizationRenamed, AuditSubject::for($this->organization), ['name' => ['from' => 'Old', 'to' => 'Acme Training']], actor: $this->owner);

    $this->travelTo(Carbon::parse('2026-11-30 04:00:00', 'UTC'));
    $log->record($this->organization, AuditAction::UserCreated, AuditSubject::for($this->member), ['name' => ['from' => null, 'to' => '=HYPERLINK("http://evil")']], actor: $this->admin);

    $this->travelTo(Carbon::parse('2026-12-03 04:00:00', 'UTC'));
    $log->record($this->organization, AuditAction::UserPasswordReset, AuditSubject::for($this->member), reason: 'Forgot it', actor: $this->admin);
});

function auditPage(mixed $test, User $user, array $query = [])
{
    return $test->actingAs($user)->get(route('organization.audit.index', ['organization' => $test->organization->slug, ...$query]));
}

test('owners and administrators see the history, newest first', function (string $who) {
    auditPage($this, $this->{$who})
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('organizations/audit', false)
            ->has('entries.data', 3)
            ->where('entries.data.0.action', 'user.password_reset')
            ->where('entries.data.0.reason', 'Forgot it')
            ->where('entries.data.0.actor.id', $this->admin->public_id)
            ->where('entries.data.0.actor.name', $this->admin->name)
            ->where('entries.data.0.subject.id', $this->member->public_id)
            ->where('entries.data.0.occurredAt', '2026-12-03T10:00:00+06:00')
            ->where('entries.data.2.action', 'organization.renamed')
            ->where('can.export', true)
            ->where('currentOrganization.timezone', 'Asia/Dhaka')
            ->missing('timezone'));
})->with(['owner', 'admin']);

test('a member without the audit permission is refused and sees nothing', function () {
    auditPage($this, $this->member)->assertForbidden();
});

test('a teacher holding an "Auditor" custom role sees the history but cannot export', function () {
    $teacher = organizationUser($this->organization, SystemRole::Teacher);

    auditPage($this, $teacher)->assertForbidden();

    grantRole($teacher, $this->organization, customRole($this->organization, 'Auditor', [Permission::ViewAudit]));

    auditPage($this, $teacher)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 3)
            ->where('can.export', false));

    exportAudit($this, $teacher)->assertForbidden();

    expect(auditEntries($this->organization, AuditAction::AuditExported))->toBeEmpty();
});

test('an "Auditor" role with export may export', function () {
    $teacher = organizationUser($this->organization, SystemRole::Teacher);
    grantRole($teacher, $this->organization, customRole($this->organization, 'Auditor', [Permission::ViewAudit, Permission::ExportAudit]));

    exportAudit($this, $teacher)->assertOk();

    expect(auditEntries($this->organization, AuditAction::AuditExported))->toHaveCount(1);
});

test('a person outside the organization gets not found', function () {
    auditPage($this, User::factory()->inOrganization()->create())->assertNotFound();
});

test('filtering by actor and the last seven days lists only those entries', function () {
    auditPage($this, $this->owner, ['actor' => $this->admin->public_id, 'from' => '2026-11-27', 'to' => '2026-12-03'])
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 2)
            ->where('entries.data.0.action', 'user.password_reset')
            ->where('entries.data.1.action', 'user.created')
            ->where('filters.actor', $this->admin->public_id)
            ->where('filters.from', '2026-11-27'));
});

test('dates are the organization\'s calendar days', function () {
    // 2026-11-30 04:00 UTC is 10:00 in Dhaka on the 30th.
    auditPage($this, $this->owner, ['from' => '2026-11-30', 'to' => '2026-11-30'])
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 1)->where('entries.data.0.action', 'user.created'));
});

test('filtering by action, group and subject', function () {
    auditPage($this, $this->owner, ['action' => 'organization.renamed'])
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 1));

    auditPage($this, $this->owner, ['group' => 'user_administration'])
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 2));

    auditPage($this, $this->owner, ['subject' => $this->member->public_id])
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 2));
});

test('platform actions and malformed filters are refused', function (array $query, string $field) {
    $this->actingAs($this->owner)
        ->from(route('organization.audit.index', $this->organization->slug))
        ->get(route('organization.audit.index', ['organization' => $this->organization->slug, ...$query]))
        ->assertSessionHasErrors($field);
})->with([
    'platform action' => [['action' => 'auth.signed_in'], 'action'],
    'platform group' => [['group' => 'authentication'], 'group'],
    'unknown group' => [['group' => 'everything'], 'group'],
    'bad date' => [['from' => '03/12/2026'], 'from'],
    'reversed dates' => [['from' => '2026-12-03', 'to' => '2026-12-01'], 'to'],
    'numeric actor' => [['actor' => '42'], 'actor'],
]);

test('the history is paged', function () {
    foreach (range(1, 30) as $ignored) {
        app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed, actor: $this->owner);
    }

    auditPage($this, $this->owner, ['page' => 2])
        ->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 8)
            ->where('entries.meta.current_page', 2)
            ->where('entries.meta.total', 33));
});

test('page data names people and records by public identifier, never numeric id', function () {
    $props = auditPage($this, $this->owner)->viewData('page')['props'];
    $json = json_encode([$props['entries'], $props['options']]);

    expect($json)->not->toMatch('/"(id|actor_id|organization_id|user_id)":\s*\d+/')
        ->and($json)->not->toContain('"hash"')
        ->and($props['options']['actors'])->toContain(['id' => $this->admin->public_id, 'name' => $this->admin->name]);
});

test('another organization\'s entries and platform events never appear', function () {
    ['organization' => $other, 'owner' => $otherOwner] = organizationWithStaff('Other Institute');
    app(AuditLog::class)->record($other, AuditAction::OrganizationRenamed, actor: $otherOwner);
    app(AuditLog::class)->recordPlatform(AuditAction::SignedIn, actor: $this->owner);

    auditPage($this, $this->owner)
        ->assertInertia(fn (Assert $page) => $page->has('entries.data', 3)->where('entries.meta.total', 3));
});

// --- Export ------------------------------------------------------------------

function exportAudit(mixed $test, User $user, array $filters = [])
{
    return $test->actingAs($user)
        ->from(route('organization.audit.index', $test->organization->slug))
        ->post(route('organization.audit.export', $test->organization->slug), $filters);
}

test('the export holds only the matching entries and records itself with its filters', function () {
    $response = exportAudit($this, $this->admin, ['group' => 'user_administration']);

    $response->assertOk()->assertDownload();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $lines = array_values(array_filter(explode("\n", trim(str_replace("\u{FEFF}", '', $response->streamedContent())))));

    expect($lines)->toHaveCount(3)
        ->and($lines[0])->toStartWith('Time,Action,')
        ->and($lines[1])->toContain('user.password_reset')
        ->and($lines[2])->toContain('user.created')
        ->and(implode("\n", $lines))->not->toContain('organization.renamed')->not->toContain('audit.exported');

    $entry = auditEntries($this->organization, AuditAction::AuditExported)->sole();

    expect($entry->actor_public_id)->toBe($this->admin->public_id)
        ->and($entry->metadata)->toBe(['filters' => ['group' => 'user_administration'], 'rows' => 2]);
});

test('cells that a spreadsheet would run as a formula are neutralised', function () {
    $this->admin->forceFill(['name' => '-2+3'])->save();
    app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed, reason: '=HYPERLINK("http://evil")', actor: $this->admin->fresh());

    $rows = array_map(
        fn (string $line) => str_getcsv($line, escape: ''),
        array_values(array_filter(explode("\n", str_replace("\u{FEFF}", '', exportAudit($this, $this->owner, ['action' => 'organization.renamed'])->streamedContent())))),
    );

    expect($rows[1][3])->toBe("'-2+3")
        ->and($rows[1][9])->toBe("'=HYPERLINK(\"http://evil\")");
});

test('too many matching entries produce no file and ask to narrow the filters', function () {
    config(['audit.export.max_rows' => 2]);

    exportAudit($this, $this->owner)
        ->assertRedirect(route('organization.audit.index', $this->organization->slug))
        ->assertSessionHasErrors(['export' => 'Narrow the filters: 3 entries match, and an export holds at most 2.']);

    expect(auditEntries($this->organization, AuditAction::AuditExported))->toBeEmpty();
});

test('a member cannot export', function () {
    exportAudit($this, $this->member)->assertForbidden();

    expect(auditEntries($this->organization, AuditAction::AuditExported))->toBeEmpty();
});

test('the export is written to the security log', function () {
    $log = fakeSecurityLog();

    exportAudit($this, $this->owner)->assertOk();

    expect(collect($log->getRecords())->pluck('message')->all())->toBe(['audit.exported']);
});

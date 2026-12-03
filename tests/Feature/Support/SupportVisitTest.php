<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\PlatformAuditEntry;
use App\Models\SupportGrant;
use App\Models\User;
use App\Support\Access\Access;
use App\Support\Access\SupportVisit;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Platform staff open an organization's pages only under an active support
 * grant of their own: read-only, every visit and refusal recorded under the
 * grant (ROL-12, PRV-16, AUD-06, AUD-08).
 */

function grantHolder(?Organization $organization = null): array
{
    $organization ??= User::factory()->inOrganization()->create()->currentOrganization;
    $support = User::factory()->platformStaff()->create(['name' => 'Sadia Support']);
    $grant = SupportGrant::factory()->active()->create(['organization_id' => $organization->id, 'requested_by' => $support->id]);

    return [$organization, $support, $grant];
}

function visitEntries(Organization $organization, AuditAction $action)
{
    return withinOrganization($organization, fn () => AuditEntry::query()->where('action', $action->value)->orderBy('id')->get());
}

it('opens the dashboard under an active grant and records the visit', function () {
    [$organization, $support, $grant] = grantHolder();

    $this->actingAs($support)
        ->get("/{$organization->slug}/dashboard?search=secret")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('supportVisit.grant', $grant->public_id)
            ->where('supportVisit.organizationName', $organization->name)
            ->where('currentOrganization.slug', $organization->slug)
            ->where('permissions', ['user:view', 'access:view-matrix', 'audit:view']));

    $entry = visitEntries($organization, AuditAction::SupportPageViewed)->sole();

    expect($entry->actor_id)->toBe($support->id)
        ->and($entry->support_grant_id)->toBe($grant->id)
        ->and($entry->metadata)->toBe(['method' => 'GET', 'route' => 'dashboard', 'path' => "/{$organization->slug}/dashboard"]);
});

it('answers not found unless the grant is active', function (string $state) {
    $organization = Organization::factory()->create();
    $support = User::factory()->platformStaff()->create();
    SupportGrant::factory()->{$state}()->create(['organization_id' => $organization->id, 'requested_by' => $support->id]);

    $this->actingAs($support)->get("/{$organization->slug}/dashboard")->assertNotFound();
})->with(['lapsed', 'denied', 'cancelled', 'expired', 'ended']);

it('answers not found for a pending request', function () {
    $organization = Organization::factory()->create();
    $support = User::factory()->platformStaff()->create();
    SupportGrant::factory()->create(['organization_id' => $organization->id, 'requested_by' => $support->id]);

    $this->actingAs($support)->get("/{$organization->slug}/dashboard")->assertNotFound();
});

it('answers not found for a colleague\'s grant and for another organization', function () {
    [$organization, $support] = grantHolder();
    $other = Organization::factory()->create();

    $this->actingAs(User::factory()->platformStaff()->create())->get("/{$organization->slug}/dashboard")->assertNotFound();
    $this->actingAs($support)->get("/{$other->slug}/dashboard")->assertNotFound();
});

it('answers not found once the platform role is revoked', function () {
    [$organization, $support] = grantHolder();
    $support->forceFill(['platform_role' => null])->save();

    $this->actingAs($support)->get("/{$organization->slug}/dashboard")->assertNotFound();
});

it('sends a grant holder who turned two-factor off to the setup page', function () {
    [$organization, $support] = grantHolder();
    $support->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();

    $this->actingAs($support)->get("/{$organization->slug}/dashboard")->assertRedirect(route('security.edit'));

    expect(visitEntries($organization, AuditAction::SupportPageViewed))->toHaveCount(0);
});

it('refuses every change, records it and writes the security log', function () {
    [$organization, $support, $grant] = grantHolder();
    $period = AcademicPeriod::factory()->create(['organization_id' => $organization->id, 'name' => 'Intake 1']);
    $log = fakeSecurityLog();

    $this->actingAs($support)
        ->put("/{$organization->slug}/settings/periods/{$period->public_id}", ['name' => 'Changed'])
        ->assertForbidden();

    expect($period->refresh()->name)->toBe('Intake 1');

    $entry = visitEntries($organization, AuditAction::SupportChangeRefused)->sole();

    expect($entry->support_grant_id)->toBe($grant->id)
        ->and($entry->metadata['method'])->toBe('PUT')
        ->and($entry->metadata['route'])->toBe('organization.periods.update')
        ->and(collect($log->getRecords())->pluck('message')->all())->toContain(AuditAction::SupportChangeRefused->value);
});

it('leaves the person\'s own account settings working', function () {
    [, $support] = grantHolder();

    $this->actingAs($support)
        ->patch(route('profile.update'), ['name' => 'Renamed Support'])
        ->assertSessionHasNoErrors();

    expect($support->refresh()->name)->toBe('Renamed Support');
});

it('records each page opened', function () {
    [$organization, $support] = grantHolder();

    $this->actingAs($support)->get("/{$organization->slug}/users")->assertOk();
    $this->actingAs($support)->get("/{$organization->slug}/settings/audit")->assertOk();

    expect(visitEntries($organization, AuditAction::SupportPageViewed)->pluck('metadata.route')->all())
        ->toBe(['users.index', 'organization.audit.index']);
});

it('shows users without any controls', function () {
    [$organization, $support] = grantHolder();

    $this->actingAs($support)
        ->get("/{$organization->slug}/users")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can', ['view' => true, 'create' => false, 'manageRoles' => false, 'resetPassword' => false, 'updateMobile' => false]));
});

it('refuses the audit export and pages outside the view set', function () {
    [$organization, $support] = grantHolder();

    $this->actingAs($support)->post("/{$organization->slug}/settings/audit/export")->assertForbidden();
    $this->actingAs($support)->get("/{$organization->slug}/settings/organization")->assertForbidden();
    $this->actingAs($support)->get("/{$organization->slug}/settings/periods")->assertForbidden();
    $this->actingAs($support)->get("/{$organization->slug}/settings/support-access")->assertForbidden();
});

it('keeps membership first for platform staff who are members', function () {
    $organization = Organization::factory()->create();
    $staff = User::factory()->platformStaff()->create();
    $organization->addMember($staff, SystemRole::Teacher);
    SupportGrant::factory()->active()->create(['organization_id' => $organization->id, 'requested_by' => $staff->id]);

    $this->actingAs($staff)
        ->get("/{$organization->slug}/dashboard")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('supportVisit', null));

    expect(visitEntries($organization, AuditAction::SupportPageViewed))->toHaveCount(0);
});

it('stamps organization entries with the grant only during a visit', function () {
    $owner = User::factory()->inOrganization()->create();
    [$organization, $support, $grant] = grantHolder($owner->currentOrganization);

    $this->actingAs($support)->get("/{$organization->slug}/dashboard")->assertOk();
    $this->actingAs($owner)
        ->patch(route('organization.settings.update', ['organization' => $organization->slug]), ['name' => 'Renamed Org', 'timezone' => 'Asia/Dhaka', 'locale' => 'en'])
        ->assertSessionHasNoErrors();

    $updated = visitEntries($organization, AuditAction::OrganizationRenamed)->sole();

    expect($updated->support_grant_id)->toBeNull()
        ->and(visitEntries($organization, AuditAction::SupportPageViewed)->sole()->support_grant_id)->toBe($grant->id)
        ->and(PlatformAuditEntry::query()->whereNotNull('support_grant_id')->count())->toBe(0);

    $this->artisan('lms:audit:verify')->assertSuccessful();
});

it('answers no for any write permission and for another organization', function () {
    [$organization, $support, $grant] = grantHolder();
    $other = Organization::factory()->create();
    $access = app(Access::class);
    app(SupportVisit::class)->start($grant);

    expect($access->allows($support, Permission::ViewUsers, $organization))->toBeTrue()
        ->and($access->allows($support, Permission::UpdateOrganization, $organization))->toBeFalse()
        ->and($access->allows($support, Permission::ExportAudit, $organization))->toBeFalse()
        ->and($access->allows($support, Permission::ViewUsers, $other))->toBeFalse()
        ->and($access->isOwner($support, $organization))->toBeFalse()
        ->and($access->allows(User::factory()->platformStaff()->create(), Permission::ViewUsers, $organization))->toBeFalse();
});

it('shows the grant on audit entries made during the visit', function () {
    $owner = User::factory()->inOrganization()->create();
    [$organization, $support, $grant] = grantHolder($owner->currentOrganization);

    $this->actingAs($support)->get("/{$organization->slug}/dashboard")->assertOk();

    $this->actingAs($owner)
        ->get(route('organization.audit.index', ['organization' => $organization->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entries.data.0.action', AuditAction::SupportPageViewed->value)
            ->where('entries.data.0.supportGrant', ['id' => $grant->public_id, 'reason' => $grant->reason]));
});

<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\OrganizationStatus;
use App\Enums\Permission;
use App\Enums\SupportGrantEndReason;
use App\Enums\SupportGrantStatus;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\AuditEntry;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\SupportGrant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Platform administrators suspend, reactivate and archive organizations
 * (ORG-01); nothing is lost (ORG-08) and the organization sees each change in
 * its own history (AUD-01).
 */

function changeStatus(Organization $organization, string $status, ?string $reason = null, ?User $as = null)
{
    $as ??= User::factory()->platformAdministrator()->create();

    return test()->actingAs($as)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('platform.organizations.index'))
        ->put(route('platform.organizations.status.update', ['organization' => $organization->public_id]), array_filter([
            'status' => $status,
            'reason' => $reason,
        ]));
}

it('suspends an organization, and its members see the unavailable page next', function () {
    $member = User::factory()->inOrganization()->create();
    $organization = $member->currentOrganization;
    $admin = User::factory()->platformAdministrator()->create();

    changeStatus($organization, 'suspended', 'Unpaid invoice', $admin)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('platform.organizations.index'));

    expect($organization->refresh()->status)->toBe(OrganizationStatus::Suspended)
        ->and($organization->status_changed_by)->toBe($admin->id)
        ->and($organization->status_changed_at)->not->toBeNull();

    $this->actingAs($member)
        ->get("/{$organization->slug}/dashboard")
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('organizations/unavailable'));

    $entry = withinOrganization($organization, fn () => AuditEntry::query()->where('action', AuditAction::OrganizationSuspended->value)->sole());

    expect($entry->actor_id)->toBe($admin->id)
        ->and($entry->reason)->toBe('Unpaid invoice')
        ->and($entry->changes)->toBe(['status' => ['from' => 'active', 'to' => 'suspended']]);
});

it('reactivates a suspended organization', function () {
    $member = User::factory()->inOrganization()->create();
    $organization = $member->currentOrganization;
    $organization->forceFill(['status' => OrganizationStatus::Suspended])->save();

    changeStatus($organization, 'active')->assertSessionHasNoErrors();

    expect($organization->refresh()->status)->toBe(OrganizationStatus::Active);
    $this->actingAs($member)->get("/{$organization->slug}/dashboard")->assertOk();
});

it('needs a reason to archive', function () {
    $organization = Organization::factory()->create();

    changeStatus($organization, 'archived')->assertSessionHasErrors('reason');

    expect($organization->refresh()->status)->toBe(OrganizationStatus::Active);
});

it('refuses a change that is not allowed', function () {
    $organization = Organization::factory()->create(['status' => OrganizationStatus::Archived]);

    changeStatus($organization, 'suspended', 'Testing')->assertSessionHasErrors('status');

    expect($organization->refresh()->status)->toBe(OrganizationStatus::Archived);
});

it('refuses platform support and organization owners', function () {
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;

    changeStatus($organization, 'suspended', 'Testing', User::factory()->platformStaff()->create())->assertForbidden();
    changeStatus($organization, 'suspended', 'Testing', $owner)->assertNotFound();

    expect($organization->refresh()->status)->toBe(OrganizationStatus::Active);
});

it('asks for the password again when the confirmation is old', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->platformAdministrator()->create();

    $this->actingAs($admin)
        ->from(route('platform.organizations.index'))
        ->put(route('platform.organizations.status.update', ['organization' => $organization->public_id]), ['status' => 'suspended', 'reason' => 'Testing'])
        ->assertRedirect(route('password.confirm'));

    expect($organization->refresh()->status)->toBe(OrganizationStatus::Active);
});

it('shows both changes to an owner in the organization\'s audit history', function () {
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;
    $admin = User::factory()->platformAdministrator()->create(['name' => 'Platform Person']);

    changeStatus($organization, 'suspended', 'Unpaid invoice', $admin);
    changeStatus($organization, 'active', null, $admin);

    $this->actingAs($owner)
        ->get(route('organization.audit.index', ['organization' => $organization->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('entries.data.0.action', AuditAction::OrganizationReactivated->value)
            ->where('entries.data.0.actor.name', 'Platform Person')
            ->where('entries.data.1.action', AuditAction::OrganizationSuspended->value)
            ->where('entries.data.1.reason', 'Unpaid invoice'));
});

it('keeps every record through archive and reactivation (ORG-08)', function () {
    $owner = User::factory()->inOrganization()->create();
    $organization = $owner->currentOrganization;
    $learner = User::factory()->create();
    $organization->addMember($learner, SystemRole::Learner);
    $role = customRole($organization, 'Auditor', [Permission::ViewAudit]);
    grantRole($learner, $organization, $role);
    $period = AcademicPeriod::factory()->create(['organization_id' => $organization->id, 'name' => 'Intake 1']);
    $logo = MediaFile::factory()->attached()->create(['organization_id' => $organization->id]);
    $organization->forceFill(['logo_media_file_id' => $logo->id])->save();

    $snapshot = fn (): array => [
        'memberships' => DB::table('organization_memberships')->where('organization_id', $organization->id)->orderBy('id')->get()->toArray(),
        'roles' => DB::table('model_has_roles')->where('organization_id', $organization->id)->orderBy('model_id')->orderBy('role_id')->get()->toArray(),
        'custom_roles' => DB::table('roles')->where('organization_id', $organization->id)->get()->toArray(),
        'periods' => DB::table('academic_periods')->where('organization_id', $organization->id)->get()->toArray(),
        'files' => DB::table('media_files')->where('organization_id', $organization->id)->get()->toArray(),
        'logo' => DB::table('organizations')->where('id', $organization->id)->value('logo_media_file_id'),
    ];
    $before = $snapshot();

    $admin = User::factory()->platformAdministrator()->create();
    changeStatus($organization, 'archived', 'Course ended', $admin)->assertSessionHasNoErrors();
    changeStatus($organization, 'active', null, $admin)->assertSessionHasNoErrors();

    expect($snapshot())->toEqual($before)
        ->and($period->refresh()->name)->toBe('Intake 1');
});

it('ends the organization\'s open support grants when it is suspended', function () {
    $organization = Organization::factory()->create();
    $active = SupportGrant::factory()->active()->create(['organization_id' => $organization->id]);
    $pending = SupportGrant::factory()->create(['organization_id' => $organization->id]);
    $denied = SupportGrant::factory()->denied()->create(['organization_id' => $organization->id]);

    changeStatus($organization, 'suspended', 'Unpaid invoice')->assertSessionHasNoErrors();

    withinOrganization($organization, function () use ($active, $pending, $denied) {
        expect($active->refresh()->status)->toBe(SupportGrantStatus::Ended)
            ->and($active->end_reason)->toBe(SupportGrantEndReason::OrganizationStatus)
            ->and($pending->refresh()->status)->toBe(SupportGrantStatus::Cancelled)
            ->and($pending->end_reason)->toBe(SupportGrantEndReason::OrganizationStatus)
            ->and($denied->refresh()->status)->toBe(SupportGrantStatus::Denied)
            ->and(AuditEntry::query()->where('action', AuditAction::SupportEnded->value)->count())->toBe(2);
    });
});

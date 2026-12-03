<?php

declare(strict_types=1);

/*
 * Suspending and reinstating memberships (ACC-07, business rule 2) and the
 * active-owner rule (ROL-13).
 */

use App\Actions\Access\RevokeRole;
use App\Actions\Organizations\RemoveMember;
use App\Actions\Organizations\SuspendMember;
use App\Domain\Access\AccessDenied;
use App\Enums\AuditAction;
use App\Enums\MembershipStatus;
use App\Enums\SystemRole;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\MemberRoles;
use Illuminate\Testing\TestResponse;

/**
 * @return array{organization: Organization, owner: User, admin: User, teacher: User}
 */
function suspensionSetup(): array
{
    $organization = Organization::factory()->create();
    $people = [];

    foreach (['owner' => SystemRole::Owner, 'admin' => SystemRole::Administrator, 'teacher' => SystemRole::Teacher] as $key => $role) {
        $people[$key] = User::factory()->create();
        $organization->addMember($people[$key], $role);
    }

    return ['organization' => $organization, ...$people];
}

function membershipStatus(Organization $organization, User $user): ?MembershipStatus
{
    return Membership::query()->withoutGlobalScopes()
        ->where('organization_id', $organization->id)
        ->where('user_id', $user->id)
        ->first()?->status;
}

function suspend(User $actor, Organization $organization, User $target, array $data = []): TestResponse
{
    return test()->actingAs($actor)
        ->from(route('organization.settings.edit', $organization))
        ->post(route('organization.members.suspend', [$organization, $target]), $data);
}

function reinstate(User $actor, Organization $organization, User $target): TestResponse
{
    return test()->actingAs($actor)
        ->from(route('organization.settings.edit', $organization))
        ->delete(route('organization.members.reinstate', [$organization, $target]));
}

it('suspends a teacher, who is refused at once and keeps the role and other memberships', function () {
    ['organization' => $organization, 'admin' => $admin, 'teacher' => $teacher] = suspensionSetup();
    $other = Organization::factory()->create();
    $other->addMember($teacher, SystemRole::Learner);

    test()->actingAs($teacher)->get(route('dashboard', $organization))->assertOk();

    suspend($admin, $organization, $teacher, ['reason' => '  On leave  '])
        ->assertRedirect(route('organization.settings.edit', $organization))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Member suspended.']);

    expect(membershipStatus($organization, $teacher))->toBe(MembershipStatus::Suspended)
        ->and(heldRoleNames($teacher, $organization))->toBe(['teacher']);

    test()->actingAs($teacher)->get(route('dashboard', $organization))->assertNotFound();
    test()->actingAs($teacher)->get(route('dashboard', $other))->assertOk();

    $entry = auditEntries($organization, AuditAction::MemberSuspended)->sole();
    expect($entry->actor_public_id)->toBe($admin->public_id)
        ->and($entry->subject_public_id)->toBe($teacher->public_id)
        ->and($entry->changes)->toBe(['status' => ['from' => 'active', 'to' => 'suspended']])
        ->and($entry->metadata)->toBe(['reason' => 'On leave']);
});

it('reinstates with the same roles, without a new grant', function () {
    ['organization' => $organization, 'admin' => $admin, 'teacher' => $teacher] = suspensionSetup();
    suspend($admin, $organization, $teacher);

    reinstate($admin, $organization, $teacher)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Member reinstated.']);

    expect(membershipStatus($organization, $teacher))->toBe(MembershipStatus::Active);
    test()->actingAs($teacher)->get(route('dashboard', $organization))->assertOk();

    expect(auditEntries($organization, AuditAction::MemberReinstated)->sole()->changes)->toBe(['status' => ['from' => 'suspended', 'to' => 'active']])
        ->and(auditEntries($organization, AuditAction::MemberRoleGranted))->toHaveCount(0);
});

it('refuses suspending oneself', function () {
    ['organization' => $organization, 'admin' => $admin] = suspensionSetup();

    suspend($admin, $organization, $admin)
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'You cannot do this to your own account.']);

    expect(membershipStatus($organization, $admin))->toBe(MembershipStatus::Active);
});

it('refuses an administrator suspending an owner', function () {
    ['organization' => $organization, 'owner' => $owner, 'admin' => $admin] = suspensionSetup();

    suspend($admin, $organization, $owner)
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'You cannot manage someone who holds permissions you do not have.']);

    expect(membershipStatus($organization, $owner))->toBe(MembershipStatus::Active);
});

it('refuses an administrator reinstating a suspended owner', function () {
    ['organization' => $organization, 'owner' => $owner, 'admin' => $admin] = suspensionSetup();
    $second = User::factory()->create();
    $organization->addMember($second, SystemRole::Owner);
    suspend($second, $organization, $owner)->assertSessionHasNoErrors();

    reinstate($admin, $organization, $owner)
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'You cannot manage someone who holds permissions you do not have.']);

    expect(membershipStatus($organization, $owner))->toBe(MembershipStatus::Suspended);
});

it('refuses a member without the manage members permission', function () {
    ['organization' => $organization, 'admin' => $admin, 'teacher' => $teacher] = suspensionSetup();
    $learner = User::factory()->create();
    $organization->addMember($learner, SystemRole::Learner);

    suspend($teacher, $organization, $learner)->assertForbidden();
    expect(membershipStatus($organization, $learner))->toBe(MembershipStatus::Active);

    suspend($admin, $organization, $learner);
    reinstate($teacher, $organization, $learner)->assertForbidden();
    expect(membershipStatus($organization, $learner))->toBe(MembershipStatus::Suspended);
});

it('answers not found for another organization\'s member', function () {
    ['organization' => $organization, 'teacher' => $teacher] = suspensionSetup();
    ['organization' => $other, 'owner' => $otherOwner] = suspensionSetup();

    suspend($otherOwner, $other, $teacher)->assertNotFound();
    suspend($otherOwner, $organization, $teacher)->assertNotFound();

    expect(membershipStatus($organization, $teacher))->toBe(MembershipStatus::Active);
});

it('records nothing when suspending a suspended member or reinstating an active one', function () {
    ['organization' => $organization, 'admin' => $admin, 'teacher' => $teacher] = suspensionSetup();

    reinstate($admin, $organization, $teacher)->assertSessionHasNoErrors();
    suspend($admin, $organization, $teacher);
    suspend($admin, $organization, $teacher)->assertSessionHasNoErrors();

    expect(auditEntries($organization, AuditAction::MemberSuspended))->toHaveCount(1)
        ->and(auditEntries($organization, AuditAction::MemberReinstated))->toHaveCount(0);
});

it('refuses a reason longer than 500 characters', function () {
    ['organization' => $organization, 'admin' => $admin, 'teacher' => $teacher] = suspensionSetup();

    suspend($admin, $organization, $teacher, ['reason' => str_repeat('a', 501)])->assertSessionHasErrors('reason');

    expect(membershipStatus($organization, $teacher))->toBe(MembershipStatus::Active);
});

describe('the organization keeps an active owner', function () {
    it('lets one owner suspend the other but not the last active owner suspend themselves', function () {
        ['organization' => $organization, 'owner' => $owner] = suspensionSetup();
        $second = User::factory()->create();
        $organization->addMember($second, SystemRole::Owner);

        suspend($owner, $organization, $second)->assertSessionHasNoErrors();

        expect(fn () => withinOrganization($organization, fn () => app(SuspendMember::class)->handle($owner, $organization, $owner)))
            ->toThrow(AccessDenied::class, 'The organization needs an owner. Make someone else an owner first.');

        expect(membershipStatus($organization, $owner))->toBe(MembershipStatus::Active);
    });

    it('does not count a suspended owner when an owner gives up the role', function () {
        ['organization' => $organization, 'owner' => $owner] = suspensionSetup();
        $second = User::factory()->create();
        $organization->addMember($second, SystemRole::Owner);
        suspend($owner, $organization, $second);

        expect(fn () => withinOrganization($organization, fn () => app(RevokeRole::class)->handle($owner, $organization, $owner, roleTemplate(SystemRole::Owner))))
            ->toThrow(AccessDenied::class, 'The organization needs an owner. Make someone else an owner first.');

        expect(heldRoleNames($owner, $organization))->toBe(['owner']);
    });

    it('still lets a member with more permissions remove a suspended member', function () {
        ['organization' => $organization, 'admin' => $admin, 'teacher' => $teacher] = suspensionSetup();
        suspend($admin, $organization, $teacher);

        withinOrganization($organization, fn () => app(RemoveMember::class)->handle($admin, $organization, $teacher));

        expect(membershipStatus($organization, $teacher))->toBeNull()
            ->and(app(MemberRoles::class)->ofUser($organization, $teacher))->toBe([]);
    });
});

describe('the settings page', function () {
    it('lists suspended members with a reinstate action and active ones with suspend', function () {
        ['organization' => $organization, 'owner' => $owner, 'admin' => $admin, 'teacher' => $teacher] = suspensionSetup();
        suspend($admin, $organization, $teacher);

        test()->actingAs($admin)->get(route('organization.settings.edit', $organization))
            ->assertInertia(function ($page) use ($owner, $admin, $teacher) {
                $members = collect($page->toArray()['props']['members'])->keyBy('publicId');

                expect($members[$teacher->public_id])->toMatchArray(['status' => 'suspended', 'canSuspend' => false, 'canReinstate' => true, 'canRemove' => true])
                    ->and($members[$owner->public_id])->toMatchArray(['status' => 'active', 'canSuspend' => false, 'canReinstate' => false, 'canRemove' => false])
                    ->and($members[$admin->public_id])->toMatchArray(['canSuspend' => false, 'canRemove' => false]);

                return $page;
            });
    });

    it('offers no member actions without the permission', function () {
        ['organization' => $organization, 'teacher' => $teacher, 'admin' => $admin] = suspensionSetup();

        test()->actingAs($teacher)->get(route('organization.settings.edit', $organization))
            ->assertInertia(fn ($page) => $page->where('can.suspendMember', false)
                ->where('members', fn ($members) => collect($members)->every(fn ($member) => ! $member['canSuspend'] && ! $member['canReinstate'] && ! $member['canRemove'])));
    });
});

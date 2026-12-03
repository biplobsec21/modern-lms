<?php

declare(strict_types=1);

use App\Actions\Users\ChangeUserRole;
use App\Domain\Users\CannotChangeRole;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleNotAssignable;
use App\Enums\OrganizationRole;
use App\Events\Users\UserRoleChanged;
use Illuminate\Support\Facades\Event;

require_once __DIR__.'/Support.php';

it('changes a member to another assignable role and announces it', function () {
    Event::fake([UserRoleChanged::class]);

    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $membership = withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($admin, $staff, $member, OrganizationRole::Admin));

    expect($membership->role)->toBe(OrganizationRole::Admin)
        ->and($member->organizationRole($staff))->toBe(OrganizationRole::Admin);

    Event::assertDispatchedTimes(UserRoleChanged::class, 1);
    Event::assertDispatched(fn (UserRoleChanged $event) => $event->organizationId === $staff->id
        && $event->userId === $member->id
        && $event->actorId === $admin->id
        && $event->previousRole === 'member'
        && $event->role === 'admin');
});

it('lets the owner demote an administrator', function () {
    ['organization' => $staff, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($owner, $staff, $admin, OrganizationRole::Member));

    expect($admin->organizationRole($staff))->toBe(OrganizationRole::Member);
});

it('does nothing when the role is unchanged', function () {
    Event::fake([UserRoleChanged::class]);

    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($admin, $staff, $member, OrganizationRole::Member));

    expect($member->organizationRole($staff))->toBe(OrganizationRole::Member);

    Event::assertNotDispatched(UserRoleChanged::class);
});

it('refuses changing your own role', function (string $actor) {
    Event::fake([UserRoleChanged::class]);

    $organization = organizationWithStaff();
    $before = $organization[$actor]->organizationRole($organization['organization']);

    expect(fn () => withinOrganization($organization['organization'], fn () => app(ChangeUserRole::class)->handle($organization[$actor], $organization['organization'], $organization[$actor], OrganizationRole::Member)))
        ->toThrow(CannotChangeRole::class, 'You cannot change your own role.');

    expect($organization[$actor]->organizationRole($organization['organization']))->toBe($before);

    Event::assertNotDispatched(UserRoleChanged::class);
})->with(['owner', 'admin']);

it('refuses granting a role above the actor\'s own', function () {
    $organization = organizationWithStaff();
    $staff = $organization['organization'];
    $other = organizationUser($staff, OrganizationRole::Member);

    expect(fn () => withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($organization['member'], $staff, $other, OrganizationRole::Admin)))
        ->toThrow(RoleNotAssignable::class, 'You cannot assign a role above your own.');

    expect($other->organizationRole($staff))->toBe(OrganizationRole::Member);
});

it('refuses granting the owner role', function (string $actor) {
    $organization = organizationWithStaff();

    expect(fn () => withinOrganization($organization['organization'], fn () => app(ChangeUserRole::class)->handle($organization[$actor], $organization['organization'], $organization['member'], OrganizationRole::Owner)))
        ->toThrow(RoleNotAssignable::class, 'The owner role cannot be assigned.');

    expect($organization['member']->organizationRole($organization['organization']))->toBe(OrganizationRole::Member);
})->with(['owner', 'admin']);

it('refuses changing a user whose current role is above the actor\'s own', function () {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    expect(fn () => withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($member, $staff, $admin, OrganizationRole::Member)))
        ->toThrow(CannotChangeRole::class, 'You cannot change the role of a user whose role is above your own.');

    expect($admin->organizationRole($staff))->toBe(OrganizationRole::Admin);
});

it('never demotes the organization owner', function () {
    ['organization' => $staff, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    expect(fn () => withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($admin, $staff, $owner, OrganizationRole::Member)))
        ->toThrow(CannotChangeRole::class, 'The role of the organization owner cannot be changed.');

    expect($owner->organizationRole($staff))->toBe(OrganizationRole::Owner);
});

it('refuses users and actors from another organization', function () {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();
    ['organization' => $otherOrganization, 'admin' => $otherAdmin, 'member' => $otherMember] = organizationWithStaff('Other Org');

    expect(fn () => withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($admin, $staff, $otherMember, OrganizationRole::Admin)))
        ->toThrow(NotAMemberOfOrganization::class, 'This user is not a member of this organization.');

    expect(fn () => withinOrganization($staff, fn () => app(ChangeUserRole::class)->handle($otherAdmin, $staff, $member, OrganizationRole::Admin)))
        ->toThrow(NotAMemberOfOrganization::class, 'You are not a member of this organization.');

    expect($otherMember->organizationRole($otherOrganization))->toBe(OrganizationRole::Member)
        ->and($otherMember->organizationRole($staff))->toBeNull()
        ->and($member->organizationRole($staff))->toBe(OrganizationRole::Member);
});

<?php

declare(strict_types=1);

use App\Actions\Users\ChangeUserRole;
use App\Domain\Users\CannotChangeRole;
use App\Domain\Users\NotAMemberOfOrganization;
use App\Domain\Users\RoleNotAssignable;
use App\Enums\TeamRole;
use App\Events\Users\UserRoleChanged;
use Illuminate\Support\Facades\Event;

require_once __DIR__.'/Support.php';

it('changes a member to another assignable role and announces it', function () {
    Event::fake([UserRoleChanged::class]);

    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $membership = app(ChangeUserRole::class)->handle($admin, $team, $member, TeamRole::Admin);

    expect($membership->role)->toBe(TeamRole::Admin)
        ->and($member->teamRole($team))->toBe(TeamRole::Admin);

    Event::assertDispatchedTimes(UserRoleChanged::class, 1);
    Event::assertDispatched(fn (UserRoleChanged $event) => $event->teamId === $team->id
        && $event->userId === $member->id
        && $event->actorId === $admin->id
        && $event->previousRole === 'member'
        && $event->role === 'admin');
});

it('lets the owner demote an administrator', function () {
    ['team' => $team, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    app(ChangeUserRole::class)->handle($owner, $team, $admin, TeamRole::Member);

    expect($admin->teamRole($team))->toBe(TeamRole::Member);
});

it('does nothing when the role is unchanged', function () {
    Event::fake([UserRoleChanged::class]);

    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    app(ChangeUserRole::class)->handle($admin, $team, $member, TeamRole::Member);

    expect($member->teamRole($team))->toBe(TeamRole::Member);

    Event::assertNotDispatched(UserRoleChanged::class);
});

it('refuses changing your own role', function (string $actor) {
    Event::fake([UserRoleChanged::class]);

    $organization = organizationWithStaff();
    $before = $organization[$actor]->teamRole($organization['team']);

    expect(fn () => app(ChangeUserRole::class)->handle($organization[$actor], $organization['team'], $organization[$actor], TeamRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change your own role.');

    expect($organization[$actor]->teamRole($organization['team']))->toBe($before);

    Event::assertNotDispatched(UserRoleChanged::class);
})->with(['owner', 'admin']);

it('refuses granting a role above the actor\'s own', function () {
    $organization = organizationWithStaff();
    $team = $organization['team'];
    $other = organizationUser($team, TeamRole::Member);

    expect(fn () => app(ChangeUserRole::class)->handle($organization['member'], $team, $other, TeamRole::Admin))
        ->toThrow(RoleNotAssignable::class, 'You cannot assign a role above your own.');

    expect($other->teamRole($team))->toBe(TeamRole::Member);
});

it('refuses granting the owner role', function (string $actor) {
    $organization = organizationWithStaff();

    expect(fn () => app(ChangeUserRole::class)->handle($organization[$actor], $organization['team'], $organization['member'], TeamRole::Owner))
        ->toThrow(RoleNotAssignable::class, 'The owner role cannot be assigned.');

    expect($organization['member']->teamRole($organization['team']))->toBe(TeamRole::Member);
})->with(['owner', 'admin']);

it('refuses changing a user whose current role is above the actor\'s own', function () {
    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    expect(fn () => app(ChangeUserRole::class)->handle($member, $team, $admin, TeamRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change the role of a user whose role is above your own.');

    expect($admin->teamRole($team))->toBe(TeamRole::Admin);
});

it('never demotes the organization owner', function () {
    ['team' => $team, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    expect(fn () => app(ChangeUserRole::class)->handle($admin, $team, $owner, TeamRole::Member))
        ->toThrow(CannotChangeRole::class, 'The role of the organization owner cannot be changed.');

    expect($owner->teamRole($team))->toBe(TeamRole::Owner);
});

it('refuses users and actors from another organization', function () {
    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();
    ['team' => $otherTeam, 'admin' => $otherAdmin, 'member' => $otherMember] = organizationWithStaff('Other Org');

    expect(fn () => app(ChangeUserRole::class)->handle($admin, $team, $otherMember, TeamRole::Admin))
        ->toThrow(NotAMemberOfOrganization::class, 'This user is not a member of this organization.');

    expect(fn () => app(ChangeUserRole::class)->handle($otherAdmin, $team, $member, TeamRole::Admin))
        ->toThrow(NotAMemberOfOrganization::class, 'You are not a member of this organization.');

    expect($otherMember->teamRole($otherTeam))->toBe(TeamRole::Member)
        ->and($otherMember->teamRole($team))->toBeNull()
        ->and($member->teamRole($team))->toBe(TeamRole::Member);
});

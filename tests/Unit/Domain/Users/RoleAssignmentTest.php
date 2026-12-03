<?php

declare(strict_types=1);

use App\Domain\DomainException;
use App\Domain\Users\CannotChangeRole;
use App\Domain\Users\RoleAssignment;
use App\Domain\Users\RoleNotAssignable;
use App\Enums\TeamRole;

// Runs on the plain PHPUnit test case: the role rules need no application boot.

it('lists the roles an actor may assign: never owner, never above their own', function (TeamRole $actor, array $expected) {
    expect((new RoleAssignment)->assignableBy($actor))->toBe($expected);
})->with([
    'owner' => [TeamRole::Owner, [TeamRole::Admin, TeamRole::Member]],
    'admin' => [TeamRole::Admin, [TeamRole::Admin, TeamRole::Member]],
    'member' => [TeamRole::Member, [TeamRole::Member]],
]);

it('never lets anyone assign the owner role', function (TeamRole $actor) {
    $roles = new RoleAssignment;

    expect($roles->canAssign($actor, TeamRole::Owner))->toBeFalse()
        ->and(fn () => $roles->assertCanAssign($actor, TeamRole::Owner))
        ->toThrow(RoleNotAssignable::class, 'The owner role cannot be assigned.');
})->with([TeamRole::Owner, TeamRole::Admin, TeamRole::Member]);

it('refuses a role above the actor\'s own', function () {
    $roles = new RoleAssignment;

    expect($roles->canAssign(TeamRole::Member, TeamRole::Admin))->toBeFalse()
        ->and(fn () => $roles->assertCanAssign(TeamRole::Member, TeamRole::Admin))
        ->toThrow(RoleNotAssignable::class, 'You cannot assign a role above your own.');
});

it('allows roles at or below the actor\'s own', function (TeamRole $actor, TeamRole $role) {
    $roles = new RoleAssignment;

    expect($roles->canAssign($actor, $role))->toBeTrue();

    $roles->assertCanAssign($actor, $role);
})->with([
    [TeamRole::Owner, TeamRole::Admin],
    [TeamRole::Owner, TeamRole::Member],
    [TeamRole::Admin, TeamRole::Admin],
    [TeamRole::Admin, TeamRole::Member],
    [TeamRole::Member, TeamRole::Member],
]);

it('knows when a user outranks the actor', function () {
    $roles = new RoleAssignment;

    expect($roles->outranks(TeamRole::Owner, TeamRole::Admin))->toBeTrue()
        ->and($roles->outranks(TeamRole::Admin, TeamRole::Member))->toBeTrue()
        ->and($roles->outranks(TeamRole::Admin, TeamRole::Admin))->toBeFalse()
        ->and($roles->outranks(TeamRole::Member, TeamRole::Owner))->toBeFalse();
});

it('lets an administrator change a member to another assignable role', function () {
    (new RoleAssignment)->assertCanChange(1, TeamRole::Admin, 2, TeamRole::Member, TeamRole::Admin);
    (new RoleAssignment)->assertCanChange(1, TeamRole::Owner, 2, TeamRole::Admin, TeamRole::Member);

    expect(true)->toBeTrue();
});

it('refuses changing your own role', function () {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, TeamRole::Owner, 1, TeamRole::Owner, TeamRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change your own role.');

    expect(fn () => (new RoleAssignment)->assertCanChange(7, TeamRole::Admin, 7, TeamRole::Admin, TeamRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change your own role.');
});

it('refuses changing the role of the organization owner', function (TeamRole $actor) {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, $actor, 2, TeamRole::Owner, TeamRole::Member))
        ->toThrow(CannotChangeRole::class, 'The role of the organization owner cannot be changed.');
})->with([TeamRole::Owner, TeamRole::Admin, TeamRole::Member]);

it('refuses changing a user whose current role is above the actor\'s own', function () {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, TeamRole::Member, 2, TeamRole::Admin, TeamRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change the role of a user whose role is above your own.');
});

it('refuses escalation and the owner role when changing a role', function () {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, TeamRole::Member, 2, TeamRole::Member, TeamRole::Admin))
        ->toThrow(RoleNotAssignable::class, 'You cannot assign a role above your own.');

    expect(fn () => (new RoleAssignment)->assertCanChange(1, TeamRole::Admin, 2, TeamRole::Member, TeamRole::Owner))
        ->toThrow(RoleNotAssignable::class, 'The owner role cannot be assigned.');
});

it('reports violations as domain exceptions', function () {
    expect(RoleNotAssignable::ownerRole())->toBeInstanceOf(DomainException::class)
        ->and(CannotChangeRole::ownRole())->toBeInstanceOf(DomainException::class);
});

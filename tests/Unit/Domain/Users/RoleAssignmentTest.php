<?php

declare(strict_types=1);

use App\Domain\DomainException;
use App\Domain\Users\CannotChangeRole;
use App\Domain\Users\RoleAssignment;
use App\Domain\Users\RoleNotAssignable;
use App\Enums\OrganizationRole;

// Runs on the plain PHPUnit test case: the role rules need no application boot.

it('lists the roles an actor may assign: never owner, never above their own', function (OrganizationRole $actor, array $expected) {
    expect((new RoleAssignment)->assignableBy($actor))->toBe($expected);
})->with([
    'owner' => [OrganizationRole::Owner, [OrganizationRole::Admin, OrganizationRole::Member]],
    'admin' => [OrganizationRole::Admin, [OrganizationRole::Admin, OrganizationRole::Member]],
    'member' => [OrganizationRole::Member, [OrganizationRole::Member]],
]);

it('never lets anyone assign the owner role', function (OrganizationRole $actor) {
    $roles = new RoleAssignment;

    expect($roles->canAssign($actor, OrganizationRole::Owner))->toBeFalse()
        ->and(fn () => $roles->assertCanAssign($actor, OrganizationRole::Owner))
        ->toThrow(RoleNotAssignable::class, 'The owner role cannot be assigned.');
})->with([OrganizationRole::Owner, OrganizationRole::Admin, OrganizationRole::Member]);

it('refuses a role above the actor\'s own', function () {
    $roles = new RoleAssignment;

    expect($roles->canAssign(OrganizationRole::Member, OrganizationRole::Admin))->toBeFalse()
        ->and(fn () => $roles->assertCanAssign(OrganizationRole::Member, OrganizationRole::Admin))
        ->toThrow(RoleNotAssignable::class, 'You cannot assign a role above your own.');
});

it('allows roles at or below the actor\'s own', function (OrganizationRole $actor, OrganizationRole $role) {
    $roles = new RoleAssignment;

    expect($roles->canAssign($actor, $role))->toBeTrue();

    $roles->assertCanAssign($actor, $role);
})->with([
    [OrganizationRole::Owner, OrganizationRole::Admin],
    [OrganizationRole::Owner, OrganizationRole::Member],
    [OrganizationRole::Admin, OrganizationRole::Admin],
    [OrganizationRole::Admin, OrganizationRole::Member],
    [OrganizationRole::Member, OrganizationRole::Member],
]);

it('knows when a user outranks the actor', function () {
    $roles = new RoleAssignment;

    expect($roles->outranks(OrganizationRole::Owner, OrganizationRole::Admin))->toBeTrue()
        ->and($roles->outranks(OrganizationRole::Admin, OrganizationRole::Member))->toBeTrue()
        ->and($roles->outranks(OrganizationRole::Admin, OrganizationRole::Admin))->toBeFalse()
        ->and($roles->outranks(OrganizationRole::Member, OrganizationRole::Owner))->toBeFalse();
});

it('lets an administrator change a member to another assignable role', function () {
    (new RoleAssignment)->assertCanChange(1, OrganizationRole::Admin, 2, OrganizationRole::Member, OrganizationRole::Admin);
    (new RoleAssignment)->assertCanChange(1, OrganizationRole::Owner, 2, OrganizationRole::Admin, OrganizationRole::Member);

    expect(true)->toBeTrue();
});

it('refuses changing your own role', function () {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, OrganizationRole::Owner, 1, OrganizationRole::Owner, OrganizationRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change your own role.');

    expect(fn () => (new RoleAssignment)->assertCanChange(7, OrganizationRole::Admin, 7, OrganizationRole::Admin, OrganizationRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change your own role.');
});

it('refuses changing the role of the organization owner', function (OrganizationRole $actor) {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, $actor, 2, OrganizationRole::Owner, OrganizationRole::Member))
        ->toThrow(CannotChangeRole::class, 'The role of the organization owner cannot be changed.');
})->with([OrganizationRole::Owner, OrganizationRole::Admin, OrganizationRole::Member]);

it('refuses changing a user whose current role is above the actor\'s own', function () {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, OrganizationRole::Member, 2, OrganizationRole::Admin, OrganizationRole::Member))
        ->toThrow(CannotChangeRole::class, 'You cannot change the role of a user whose role is above your own.');
});

it('refuses escalation and the owner role when changing a role', function () {
    expect(fn () => (new RoleAssignment)->assertCanChange(1, OrganizationRole::Member, 2, OrganizationRole::Member, OrganizationRole::Admin))
        ->toThrow(RoleNotAssignable::class, 'You cannot assign a role above your own.');

    expect(fn () => (new RoleAssignment)->assertCanChange(1, OrganizationRole::Admin, 2, OrganizationRole::Member, OrganizationRole::Owner))
        ->toThrow(RoleNotAssignable::class, 'The owner role cannot be assigned.');
});

it('reports violations as domain exceptions', function () {
    expect(RoleNotAssignable::ownerRole())->toBeInstanceOf(DomainException::class)
        ->and(CannotChangeRole::ownRole())->toBeInstanceOf(DomainException::class);
});

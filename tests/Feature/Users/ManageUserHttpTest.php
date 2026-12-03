<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Access\MemberRoles;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/Support.php';

// The React pages are built in a later step; render without the Vite manifest.
beforeEach(fn () => $this->withoutVite());

// --- Roles (ROL-06, ROL-09, ROL-13) -----------------------------------------

it('grants a member another role, which applies on their next request', function () {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($member)->get(route('users.index', ['organization' => $staff]))->assertForbidden();

    $response = $this->actingAs($admin)
        ->post(route('users.roles.store', ['organization' => $staff, 'user' => $member]), ['role' => roleTemplate(SystemRole::TrainingManager)->public_id]);

    $response->assertRedirect(route('users.edit', ['organization' => $staff, 'user' => $member]));
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Role granted.']);

    expect(heldRoleNames($member, $staff))->toBe(['training_manager', 'learner']);

    $this->actingAs($member)->get(route('users.index', ['organization' => $staff]))->assertOk();

    $entry = auditEntries($staff, AuditAction::MemberRoleGranted)->sole();
    expect($entry->actor_public_id)->toBe($admin->public_id)
        ->and($entry->subject_public_id)->toBe($member->public_id)
        ->and($entry->changes)->toBe(['role' => ['from' => null, 'to' => 'training_manager']]);
});

it('revokes a role, which is lost on the member\'s next request', function () {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();
    $manager = grantRole($member, $staff, SystemRole::TrainingManager);

    $this->actingAs($member)->get(route('users.index', ['organization' => $staff]))->assertOk();

    $this->actingAs($admin)
        ->delete(route('users.roles.destroy', ['organization' => $staff, 'user' => $member, 'role' => $manager]))
        ->assertRedirect(route('users.edit', ['organization' => $staff, 'user' => $member]))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Role revoked.']);

    expect(heldRoleNames($member, $staff))->toBe(['learner']);

    $this->actingAs($member)->get(route('users.index', ['organization' => $staff]))->assertForbidden();

    expect(auditEntries($staff, AuditAction::MemberRoleRevoked)->sole()->changes)
        ->toBe(['role' => ['from' => 'training_manager', 'to' => null]]);
});

it('refuses granting a role beyond the actor\'s permissions with a field error', function (Closure $role) {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($admin)
        ->post(route('users.roles.store', ['organization' => $staff, 'user' => $member]), ['role' => $role($staff)->public_id])
        ->assertSessionHasErrors(['role' => 'Choose a role you are allowed to assign.']);

    expect(heldRoleNames($member, $staff))->toBe(['learner'])
        ->and(auditEntries($staff, AuditAction::MemberRoleGranted))->toBeEmpty();
})->with([
    'owner role' => [fn () => roleTemplate(SystemRole::Owner)],
    'custom role holding a permission the administrator lacks' => [fn (Organization $staff) => customRole($staff, 'Role manager', [Permission::ManageRoles])],
]);

it('answers not found for a role that is not one of the organization\'s', function () {
    ['organization' => $staff, 'owner' => $owner, 'member' => $member] = organizationWithStaff();
    $foreign = customRole(Organization::factory()->create(), 'Foreign auditor', [Permission::ViewAudit]);

    $this->actingAs($owner)
        ->post(route('users.roles.store', ['organization' => $staff, 'user' => $member]), ['role' => $foreign->public_id])
        ->assertNotFound();

    $this->actingAs($owner)
        ->delete(route('users.roles.destroy', ['organization' => $staff, 'user' => $member, 'role' => $foreign->public_id]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('users.roles.store', ['organization' => $staff, 'user' => $member]), [])
        ->assertSessionHasErrors('role');

    expect(heldRoleNames($member, $staff))->toBe(['learner']);
});

it('refuses changing your own roles', function (string $actor) {
    $organization = organizationWithStaff();
    $staff = $organization['organization'];
    $self = $organization[$actor];

    $this->actingAs($self)
        ->post(route('users.roles.store', ['organization' => $staff, 'user' => $self]), ['role' => roleTemplate(SystemRole::Teacher)->public_id])
        ->assertForbidden();

    $held = app(MemberRoles::class)->ofUser($staff, $self)[0];

    $this->actingAs($self)
        ->delete(route('users.roles.destroy', ['organization' => $staff, 'user' => $self, 'role' => $held]))
        ->assertForbidden();

    expect(heldRoleNames($self, $staff))->toBe([$held->name]);
})->with(['owner', 'admin']);

it('refuses a staff member who is also a learner every action on their own record', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    grantRole($admin, $staff, SystemRole::Learner);

    $this->actingAs($admin)->get(route('users.edit', ['organization' => $staff, 'user' => $admin]))->assertForbidden();
    $this->actingAs($admin)->put(route('users.password.update', ['organization' => $staff, 'user' => $admin]), ['password' => 'New-Temp-Pass-99'])->assertForbidden();
    $this->actingAs($admin)->patch(route('users.mobile.update', ['organization' => $staff, 'user' => $admin]), ['mobile' => '01812345678'])->assertForbidden();
    $this->actingAs($admin)->post(route('users.roles.store', ['organization' => $staff, 'user' => $admin]), ['role' => roleTemplate(SystemRole::Teacher)->public_id])->assertForbidden();
    $this->actingAs($admin)->delete(route('users.roles.destroy', ['organization' => $staff, 'user' => $admin, 'role' => roleTemplate(SystemRole::Learner)]))->assertForbidden();

    expect(heldRoleNames($admin, $staff))->toBe(['administrator', 'learner']);
});

it('never lets an administrator take the owner role or act on the owner', function () {
    ['organization' => $staff, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    $this->actingAs($admin)
        ->deleteJson(route('users.roles.destroy', ['organization' => $staff, 'user' => $owner, 'role' => roleTemplate(SystemRole::Owner)]))
        ->assertConflict()
        ->assertExactJson(['message' => 'You cannot manage someone who holds permissions you do not have.']);

    $this->actingAs($admin)
        ->postJson(route('users.roles.store', ['organization' => $staff, 'user' => $owner]), ['role' => roleTemplate(SystemRole::Teacher)->public_id])
        ->assertConflict();

    expect(heldRoleNames($owner, $staff))->toBe(['owner']);
});

it('lets an owner make another owner, and refuses revoking the last owner', function () {
    ['organization' => $staff, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();
    $ownerRole = roleTemplate(SystemRole::Owner);

    $this->actingAs($owner)
        ->post(route('users.roles.store', ['organization' => $staff, 'user' => $admin]), ['role' => $ownerRole->public_id])
        ->assertSessionHasNoErrors();

    expect(heldRoleNames($admin, $staff))->toBe(['owner', 'administrator']);

    // Two owners: one may revoke the other's owner role.
    $this->actingAs($admin)
        ->delete(route('users.roles.destroy', ['organization' => $staff, 'user' => $owner, 'role' => $ownerRole]))
        ->assertSessionHasNoErrors();

    expect(heldRoleNames($owner, $staff))->toBe([]);
});

it('refuses role changes by a member without the permission', function () {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($member)
        ->post(route('users.roles.store', ['organization' => $staff, 'user' => $admin]), ['role' => roleTemplate(SystemRole::Learner)->public_id])
        ->assertForbidden();

    $this->actingAs($member)
        ->delete(route('users.roles.destroy', ['organization' => $staff, 'user' => $admin, 'role' => roleTemplate(SystemRole::Administrator)]))
        ->assertForbidden();

    expect(heldRoleNames($admin, $staff))->toBe(['administrator'])
        ->and(auditEntries($staff, AuditAction::MemberRoleGranted))->toBeEmpty();
});

// --- Cross-organization ---------------------------------------------------

it('reports users of another organization as not found on every change route', function (string $method, string $route, array $payload) {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    ['organization' => $otherOrganization, 'member' => $otherMember] = organizationWithStaff('Other Org');
    $otherMember->forceFill(['first_signed_in_at' => null])->save();
    $before = $otherMember->refresh()->only(['mobile', 'password', 'must_change_password']);

    // Through the administrator's own organization: the user is not found.
    $response = $this->actingAs($admin)
        ->{$method}(route($route, ['organization' => $staff, 'user' => $otherMember]), $payload);

    $response->assertNotFound();
    expect($response->getContent())->not->toContain($otherMember->mobile);

    // Even with invalid input, so validation does not reveal anything first.
    $this->actingAs($admin)
        ->{$method}(route($route, ['organization' => $staff, 'user' => $otherMember]), [])
        ->assertNotFound();

    // Through the other organization: the administrator is not a member.
    $this->actingAs($admin)
        ->{$method}(route($route, ['organization' => $otherOrganization, 'user' => $otherMember]), $payload)
        ->assertNotFound();

    expect($otherMember->refresh()->only(['mobile', 'password', 'must_change_password']))->toBe($before)
        ->and(heldRoleNames($otherMember, $otherOrganization))->toBe(['learner'])
        ->and(heldRoleNames($otherMember, $staff))->toBe([]);
})->with([
    'role' => ['post', 'users.roles.store', ['role' => '']],
    'password' => ['put', 'users.password.update', ['password' => 'New-Temp-Pass-99']],
    'mobile' => ['patch', 'users.mobile.update', ['mobile' => '01812345678']],
]);

// --- Temporary password ---------------------------------------------------

it('sets a temporary password, forces a change at next sign-in and ends the user\'s sessions', function () {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    foreach ([[$member, 'member-phone'], [$member, 'member-laptop'], [$admin, 'admin-laptop']] as [$user, $id]) {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp(),
        ]);
    }

    $response = $this->actingAs($admin)
        ->put(route('users.password.update', ['organization' => $staff, 'user' => $member]), ['password' => 'New-Temp-Pass-99']);

    $response->assertRedirect(route('users.edit', ['organization' => $staff, 'user' => $member]));
    $response->assertSessionHasNoErrors();
    $response->assertInertiaFlash('toast', [
        'type' => 'success',
        'message' => 'Temporary password set. The user must choose a new password at next sign-in.',
    ]);

    expect(json_encode(session()->all()))->not->toContain('New-Temp-Pass-99');

    $member->refresh();

    expect($member->must_change_password)->toBeTrue()
        ->and(Hash::check('New-Temp-Pass-99', $member->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $member->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $admin->id)->count())->toBe(1);
});

it('validates the temporary password', function (array $payload) {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($admin)
        ->put(route('users.password.update', ['organization' => $staff, 'user' => $member]), $payload)
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $member->refresh()->password))->toBeTrue()
        ->and($member->must_change_password)->toBeFalse();
})->with([
    'missing' => [[]],
    'too short' => [['password' => 'short']],
]);

it('refuses resetting your own or the owner\'s password as an administrator', function () {
    ['organization' => $staff, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    // Your own account is refused by the policy (the self rule).
    $this->actingAs($admin)
        ->putJson(route('users.password.update', ['organization' => $staff, 'user' => $admin]), ['password' => 'New-Temp-Pass-99'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->putJson(route('users.password.update', ['organization' => $staff, 'user' => $owner]), ['password' => 'New-Temp-Pass-99'])
        ->assertConflict()
        ->assertExactJson(['message' => 'You cannot manage someone who holds permissions you do not have.']);

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue()
        ->and(Hash::check('password', $owner->refresh()->password))->toBeTrue()
        ->and($owner->must_change_password)->toBeFalse();
});

it('refuses password resets by a member without the administrator role', function () {
    ['organization' => $staff, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($member)
        ->put(route('users.password.update', ['organization' => $staff, 'user' => $admin]), ['password' => 'New-Temp-Pass-99'])
        ->assertForbidden();

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});

// --- Mobile number --------------------------------------------------------

it('corrects the number of a user who has never signed in, who can then sign in with it', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($staff, SystemRole::Learner, ['mobile' => '+8801711111111']);

    $response = $this->actingAs($admin)
        ->patch(route('users.mobile.update', ['organization' => $staff, 'user' => $user]), ['mobile' => '01812-345678']);

    $response->assertRedirect(route('users.edit', ['organization' => $staff, 'user' => $user]));
    $response->assertSessionHasNoErrors();
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Mobile number updated.']);

    expect($user->refresh()->mobile)->toBe('+8801812345678');

    Auth::logout();

    expect(Auth::attempt(['mobile' => '+8801812345678', 'password' => 'password']))->toBeTrue()
        ->and(Auth::id())->toBe($user->id)
        ->and(Auth::validate(['mobile' => '+8801711111111', 'password' => 'password']))->toBeFalse();
});

it('refuses correcting the number once the user has signed in', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($staff, SystemRole::Learner, ['mobile' => '+8801711111111']);
    $user->forceFill(['first_signed_in_at' => now()])->save();

    $response = $this->actingAs($admin)
        ->from(route('users.edit', ['organization' => $staff, 'user' => $user]))
        ->patch(route('users.mobile.update', ['organization' => $staff, 'user' => $user]), ['mobile' => '01812345678']);

    $response->assertRedirect(route('users.edit', ['organization' => $staff, 'user' => $user]));
    $response->assertInertiaFlash('toast', [
        'type' => 'error',
        'message' => 'This user has already signed in; they must change their own mobile number.',
    ]);

    expect($user->refresh()->mobile)->toBe('+8801711111111');
});

it('gives a mobile field error for an invalid or already used number', function (string $input, string $message) {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($staff, SystemRole::Learner, ['mobile' => '+8801711111111']);
    User::factory()->create(['mobile' => '+8801812345678']);

    $this->actingAs($admin)
        ->patch(route('users.mobile.update', ['organization' => $staff, 'user' => $user]), ['mobile' => $input])
        ->assertSessionHasErrors(['mobile' => $message]);

    expect($user->refresh()->mobile)->toBe('+8801711111111');
})->with([
    'invalid' => ['12345', 'Enter a valid mobile number.'],
    'used, local form' => ['01812345678', 'This mobile number already belongs to an account.'],
    'used, international form' => ['+880 1812 345678', 'This mobile number already belongs to an account.'],
]);

it('accepts the user\'s own current number', function () {
    ['organization' => $staff, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($staff, SystemRole::Learner, ['mobile' => '+8801711111111']);

    $this->actingAs($admin)
        ->patch(route('users.mobile.update', ['organization' => $staff, 'user' => $user]), ['mobile' => '01711111111'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->mobile)->toBe('+8801711111111');
});

it('refuses mobile corrections by a member without the administrator role', function () {
    ['organization' => $staff, 'member' => $member] = organizationWithStaff();
    $user = organizationUser($staff, SystemRole::Learner, ['mobile' => '+8801711111111']);

    $this->actingAs($member)
        ->patch(route('users.mobile.update', ['organization' => $staff, 'user' => $user]), ['mobile' => '01812345678'])
        ->assertForbidden();

    expect($user->refresh()->mobile)->toBe('+8801711111111');
});

it('redirects guests to the login page on every change route', function () {
    ['organization' => $staff, 'member' => $member] = organizationWithStaff();

    $this->post(route('users.store', ['organization' => $staff]), [])->assertRedirect(route('login'));
    $this->post(route('users.roles.store', ['organization' => $staff, 'user' => $member]), [])->assertRedirect(route('login'));
    $this->delete(route('users.roles.destroy', ['organization' => $staff, 'user' => $member, 'role' => roleTemplate(SystemRole::Learner)]))->assertRedirect(route('login'));
    $this->put(route('users.password.update', ['organization' => $staff, 'user' => $member]), [])->assertRedirect(route('login'));
    $this->patch(route('users.mobile.update', ['organization' => $staff, 'user' => $member]), [])->assertRedirect(route('login'));
});

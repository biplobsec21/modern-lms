<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Events\Users\UserRoleChanged;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/Support.php';

// The React pages are built in a later step; render without the Vite manifest.
beforeEach(fn () => $this->withoutVite());

// --- Role -----------------------------------------------------------------

it('changes a member\'s role, which applies on their next request', function () {
    Event::fake([UserRoleChanged::class]);

    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($member)->get(route('users.index', ['current_team' => $team]))->assertForbidden();

    $response = $this->actingAs($admin)
        ->patch(route('users.role.update', ['current_team' => $team, 'user' => $member]), ['role' => 'admin']);

    $response->assertRedirect(route('users.edit', ['current_team' => $team, 'user' => $member]));
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'User role updated.']);

    expect($member->teamRole($team))->toBe(TeamRole::Admin);

    $this->actingAs($member)->get(route('users.index', ['current_team' => $team]))->assertOk();

    Event::assertDispatched(fn (UserRoleChanged $event) => $event->userId === $member->id
        && $event->previousRole === 'member'
        && $event->role === 'admin');
});

it('refuses escalation to the owner role with a field error', function (string $actor) {
    $organization = organizationWithStaff();
    $team = $organization['team'];

    $this->actingAs($organization[$actor])
        ->patch(route('users.role.update', ['current_team' => $team, 'user' => $organization['member']]), ['role' => 'owner'])
        ->assertSessionHasErrors(['role' => 'Choose a role you are allowed to assign.']);

    expect($organization['member']->teamRole($team))->toBe(TeamRole::Member)
        ->and($organization['owner']->teamRole($team))->toBe(TeamRole::Owner);
})->with(['owner', 'admin']);

it('refuses an unknown role', function () {
    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($admin)
        ->patch(route('users.role.update', ['current_team' => $team, 'user' => $member]), ['role' => 'superuser'])
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->patch(route('users.role.update', ['current_team' => $team, 'user' => $member]), [])
        ->assertSessionHasErrors('role');
});

it('refuses changing your own role', function (string $actor) {
    $organization = organizationWithStaff();
    $team = $organization['team'];

    $response = $this->actingAs($organization[$actor])
        ->from(route('users.edit', ['current_team' => $team, 'user' => $organization[$actor]]))
        ->patch(route('users.role.update', ['current_team' => $team, 'user' => $organization[$actor]]), ['role' => 'member']);

    $response->assertRedirect(route('users.edit', ['current_team' => $team, 'user' => $organization[$actor]]));
    $response->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'You cannot change your own role.']);

    expect($organization[$actor]->teamRole($team)->value)->toBe($actor);

    $this->actingAs($organization[$actor])
        ->patchJson(route('users.role.update', ['current_team' => $team, 'user' => $organization[$actor]]), ['role' => 'member'])
        ->assertConflict()
        ->assertExactJson(['message' => 'You cannot change your own role.']);
})->with(['owner', 'admin']);

it('never lets an administrator demote the owner', function () {
    ['team' => $team, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    $this->actingAs($admin)
        ->patchJson(route('users.role.update', ['current_team' => $team, 'user' => $owner]), ['role' => 'member'])
        ->assertConflict()
        ->assertExactJson(['message' => 'The role of the organization owner cannot be changed.']);

    expect($owner->teamRole($team))->toBe(TeamRole::Owner);
});

it('refuses role changes by a member without the administrator role', function () {
    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($member)
        ->patch(route('users.role.update', ['current_team' => $team, 'user' => $admin]), ['role' => 'member'])
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('users.role.update', ['current_team' => $team, 'user' => $member]), ['role' => 'admin'])
        ->assertForbidden();

    expect($admin->teamRole($team))->toBe(TeamRole::Admin)
        ->and($member->teamRole($team))->toBe(TeamRole::Member);
});

// --- Cross-organization ---------------------------------------------------

it('reports users of another organization as not found on every change route', function (string $method, string $route, array $payload) {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    ['team' => $otherTeam, 'member' => $otherMember] = organizationWithStaff('Other Org');
    $otherMember->forceFill(['first_signed_in_at' => null])->save();
    $before = $otherMember->refresh()->only(['mobile', 'password', 'must_change_password']);

    // Through the administrator's own organization: the user is not found.
    $response = $this->actingAs($admin)
        ->{$method}(route($route, ['current_team' => $team, 'user' => $otherMember]), $payload);

    $response->assertNotFound();
    expect($response->getContent())->not->toContain($otherMember->mobile);

    // Even with invalid input, so validation does not reveal anything first.
    $this->actingAs($admin)
        ->{$method}(route($route, ['current_team' => $team, 'user' => $otherMember]), [])
        ->assertNotFound();

    // Through the other organization: the administrator is not a member.
    $this->actingAs($admin)
        ->{$method}(route($route, ['current_team' => $otherTeam, 'user' => $otherMember]), $payload)
        ->assertForbidden();

    expect($otherMember->refresh()->only(['mobile', 'password', 'must_change_password']))->toBe($before)
        ->and($otherMember->teamRole($otherTeam))->toBe(TeamRole::Member)
        ->and($otherMember->teamRole($team))->toBeNull();
})->with([
    'role' => ['patch', 'users.role.update', ['role' => 'admin']],
    'password' => ['put', 'users.password.update', ['password' => 'New-Temp-Pass-99']],
    'mobile' => ['patch', 'users.mobile.update', ['mobile' => '01812345678']],
]);

// --- Temporary password ---------------------------------------------------

it('sets a temporary password, forces a change at next sign-in and ends the user\'s sessions', function () {
    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    foreach ([[$member, 'member-phone'], [$member, 'member-laptop'], [$admin, 'admin-laptop']] as [$user, $id]) {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp(),
        ]);
    }

    $response = $this->actingAs($admin)
        ->put(route('users.password.update', ['current_team' => $team, 'user' => $member]), ['password' => 'New-Temp-Pass-99']);

    $response->assertRedirect(route('users.edit', ['current_team' => $team, 'user' => $member]));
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
    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($admin)
        ->put(route('users.password.update', ['current_team' => $team, 'user' => $member]), $payload)
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $member->refresh()->password))->toBeTrue()
        ->and($member->must_change_password)->toBeFalse();
})->with([
    'missing' => [[]],
    'too short' => [['password' => 'short']],
]);

it('refuses resetting your own or the owner\'s password as an administrator', function () {
    ['team' => $team, 'owner' => $owner, 'admin' => $admin] = organizationWithStaff();

    $this->actingAs($admin)
        ->putJson(route('users.password.update', ['current_team' => $team, 'user' => $admin]), ['password' => 'New-Temp-Pass-99'])
        ->assertConflict()
        ->assertExactJson(['message' => 'Change your own password from your security settings.']);

    $this->actingAs($admin)
        ->putJson(route('users.password.update', ['current_team' => $team, 'user' => $owner]), ['password' => 'New-Temp-Pass-99'])
        ->assertConflict()
        ->assertExactJson(['message' => 'You cannot reset the password of a user whose role is above your own.']);

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue()
        ->and(Hash::check('password', $owner->refresh()->password))->toBeTrue()
        ->and($owner->must_change_password)->toBeFalse();
});

it('refuses password resets by a member without the administrator role', function () {
    ['team' => $team, 'admin' => $admin, 'member' => $member] = organizationWithStaff();

    $this->actingAs($member)
        ->put(route('users.password.update', ['current_team' => $team, 'user' => $admin]), ['password' => 'New-Temp-Pass-99'])
        ->assertForbidden();

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});

// --- Mobile number --------------------------------------------------------

it('corrects the number of a user who has never signed in, who can then sign in with it', function () {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($team, TeamRole::Member, ['mobile' => '+8801711111111']);

    $response = $this->actingAs($admin)
        ->patch(route('users.mobile.update', ['current_team' => $team, 'user' => $user]), ['mobile' => '01812-345678']);

    $response->assertRedirect(route('users.edit', ['current_team' => $team, 'user' => $user]));
    $response->assertSessionHasNoErrors();
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Mobile number updated.']);

    expect($user->refresh()->mobile)->toBe('+8801812345678');

    Auth::logout();

    expect(Auth::attempt(['mobile' => '+8801812345678', 'password' => 'password']))->toBeTrue()
        ->and(Auth::id())->toBe($user->id)
        ->and(Auth::validate(['mobile' => '+8801711111111', 'password' => 'password']))->toBeFalse();
});

it('refuses correcting the number once the user has signed in', function () {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($team, TeamRole::Member, ['mobile' => '+8801711111111']);
    $user->forceFill(['first_signed_in_at' => now()])->save();

    $response = $this->actingAs($admin)
        ->from(route('users.edit', ['current_team' => $team, 'user' => $user]))
        ->patch(route('users.mobile.update', ['current_team' => $team, 'user' => $user]), ['mobile' => '01812345678']);

    $response->assertRedirect(route('users.edit', ['current_team' => $team, 'user' => $user]));
    $response->assertInertiaFlash('toast', [
        'type' => 'error',
        'message' => 'This user has already signed in; they must change their own mobile number.',
    ]);

    expect($user->refresh()->mobile)->toBe('+8801711111111');
});

it('gives a mobile field error for an invalid or already used number', function (string $input, string $message) {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($team, TeamRole::Member, ['mobile' => '+8801711111111']);
    User::factory()->create(['mobile' => '+8801812345678']);

    $this->actingAs($admin)
        ->patch(route('users.mobile.update', ['current_team' => $team, 'user' => $user]), ['mobile' => $input])
        ->assertSessionHasErrors(['mobile' => $message]);

    expect($user->refresh()->mobile)->toBe('+8801711111111');
})->with([
    'invalid' => ['12345', 'Enter a valid mobile number.'],
    'used, local form' => ['01812345678', 'This mobile number already belongs to an account.'],
    'used, international form' => ['+880 1812 345678', 'This mobile number already belongs to an account.'],
]);

it('accepts the user\'s own current number', function () {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    $user = organizationUser($team, TeamRole::Member, ['mobile' => '+8801711111111']);

    $this->actingAs($admin)
        ->patch(route('users.mobile.update', ['current_team' => $team, 'user' => $user]), ['mobile' => '01711111111'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->mobile)->toBe('+8801711111111');
});

it('refuses mobile corrections by a member without the administrator role', function () {
    ['team' => $team, 'member' => $member] = organizationWithStaff();
    $user = organizationUser($team, TeamRole::Member, ['mobile' => '+8801711111111']);

    $this->actingAs($member)
        ->patch(route('users.mobile.update', ['current_team' => $team, 'user' => $user]), ['mobile' => '01812345678'])
        ->assertForbidden();

    expect($user->refresh()->mobile)->toBe('+8801711111111');
});

it('redirects guests to the login page on every change route', function () {
    ['team' => $team, 'member' => $member] = organizationWithStaff();

    $this->post(route('users.store', ['current_team' => $team]), [])->assertRedirect(route('login'));
    $this->patch(route('users.role.update', ['current_team' => $team, 'user' => $member]), [])->assertRedirect(route('login'));
    $this->put(route('users.password.update', ['current_team' => $team, 'user' => $member]), [])->assertRedirect(route('login'));
    $this->patch(route('users.mobile.update', ['current_team' => $team, 'user' => $member]), [])->assertRedirect(route('login'));
});

<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Events\Users\UserCreated;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

require_once __DIR__.'/Support.php';

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newUserForm(array $overrides = []): array
{
    return [
        'name' => 'Rahim Uddin',
        'mobile' => '01712345678',
        'email' => '',
        'role' => 'member',
        'password' => 'Temp-Pass-12345',
        ...$overrides,
    ];
}

it('lets an owner or administrator create a user who can sign in with the temporary password', function (string $actor) {
    Event::fake([UserCreated::class]);

    $organization = organizationWithStaff();
    $team = $organization['team'];

    $response = $this->actingAs($organization[$actor])
        ->post(route('users.store', ['current_team' => $team]), newUserForm(['role' => 'admin']));

    $response->assertRedirect(route('users.index', ['current_team' => $team]));
    $response->assertSessionHasNoErrors();
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'User created.']);

    // The temporary password is never sent back.
    expect(json_encode(session()->all()))->not->toContain('Temp-Pass-12345');

    $user = User::findByMobile('01712345678');

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Rahim Uddin')
        ->and($user->mobile)->toBe('+8801712345678')
        ->and($user->email)->toBeNull()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->teamRole($team))->toBe(TeamRole::Admin)
        ->and($user->teams()->count())->toBe(1)
        ->and(Hash::check('Temp-Pass-12345', $user->password))->toBeTrue();

    Auth::logout();

    expect(Auth::attempt(['mobile' => '+8801712345678', 'password' => 'Temp-Pass-12345']))->toBeTrue()
        ->and(Auth::id())->toBe($user->id);

    Event::assertDispatched(fn (UserCreated $event) => $event->userId === $user->id
        && $event->teamId === $team->id
        && $event->actorId === $organization[$actor]->id);
})->with(['owner', 'admin']);

it('accepts an optional email address', function () {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();

    $this->actingAs($admin)
        ->post(route('users.store', ['current_team' => $team]), newUserForm(['email' => 'Rahim@Example.com']))
        ->assertSessionHasErrors('email');

    $this->actingAs($admin)
        ->post(route('users.store', ['current_team' => $team]), newUserForm(['email' => 'rahim@example.com']))
        ->assertSessionHasNoErrors();

    expect(User::findByMobile('01712345678')?->email)->toBe('rahim@example.com');
});

it('refuses a member without the administrator role and creates nothing', function () {
    Event::fake([UserCreated::class]);

    ['team' => $team, 'member' => $member] = organizationWithStaff();
    $before = User::count();

    $this->actingAs($member)
        ->post(route('users.store', ['current_team' => $team]), newUserForm())
        ->assertForbidden();

    // Refused before validation: invalid input does not turn the 403 into field errors.
    $this->actingAs($member)
        ->post(route('users.store', ['current_team' => $team]), [])
        ->assertForbidden();

    expect(User::count())->toBe($before);

    Event::assertNotDispatched(UserCreated::class);
});

it('refuses creating a user in another organization', function () {
    ['admin' => $admin] = organizationWithStaff();
    ['team' => $otherTeam] = organizationWithStaff('Other Org');
    $before = User::count();

    $this->actingAs($admin)
        ->post(route('users.store', ['current_team' => $otherTeam]), newUserForm())
        ->assertForbidden();

    expect(User::count())->toBe($before)
        ->and($otherTeam->members()->count())->toBe(3);
});

it('ignores an organization or owner sent in the request body', function () {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    ['team' => $otherTeam] = organizationWithStaff('Other Org');

    $this->actingAs($admin)
        ->post(route('users.store', ['current_team' => $team]), newUserForm([
            'team_id' => $otherTeam->id,
            'current_team_id' => $otherTeam->id,
            'must_change_password' => false,
        ]))
        ->assertSessionHasNoErrors();

    $user = User::findByMobile('01712345678');

    expect($user->current_team_id)->toBe($team->id)
        ->and($user->belongsToTeam($otherTeam))->toBeFalse()
        ->and($user->must_change_password)->toBeTrue();
});

it('gives a mobile field error when the number already belongs to an account, in any format', function (string $input) {
    Event::fake([UserCreated::class]);

    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    // The existing account is in another organization: numbers are unique across the platform.
    ['team' => $otherTeam] = organizationWithStaff('Other Org');
    organizationUser($otherTeam, TeamRole::Member, ['mobile' => '+8801712345678']);
    $before = User::count();

    $this->actingAs($admin)
        ->from(route('users.create', ['current_team' => $team]))
        ->post(route('users.store', ['current_team' => $team]), newUserForm(['mobile' => $input]))
        ->assertRedirect(route('users.create', ['current_team' => $team]))
        ->assertSessionHasErrors(['mobile' => 'This mobile number already belongs to an account.']);

    expect(User::count())->toBe($before);

    Event::assertNotDispatched(UserCreated::class);
})->with(['01712345678', '+8801712345678', '+880 1712-345678', '8801712345678', '01712 345 678']);

it('gives the same mobile field error when the number is taken between validation and insert', function () {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();

    User::creating(function (User $user): void {
        DB::table('users')->insert(['name' => 'Raced', 'mobile' => $user->mobile, 'password' => 'x']);
    });

    $this->actingAs($admin)
        ->post(route('users.store', ['current_team' => $team]), newUserForm())
        ->assertSessionHasErrors(['mobile' => 'This mobile number already belongs to an account.']);

    expect(User::where('name', 'Rahim Uddin')->exists())->toBeFalse();
});

it('returns field errors for invalid input', function (array $overrides, string $field) {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    $before = User::count();

    $this->actingAs($admin)
        ->post(route('users.store', ['current_team' => $team]), newUserForm($overrides))
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe($before);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'missing mobile' => [['mobile' => ''], 'mobile'],
    'not a mobile number' => [['mobile' => '12345'], 'mobile'],
    'foreign number' => [['mobile' => '+14155550100'], 'mobile'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'missing role' => [['role' => ''], 'role'],
    'unknown role' => [['role' => 'superuser'], 'role'],
    'owner role' => [['role' => 'owner'], 'role'],
    'missing password' => [['password' => ''], 'password'],
    'weak password' => [['password' => 'short'], 'password'],
]);

it('refuses an email address that already belongs to an account', function () {
    ['team' => $team, 'admin' => $admin] = organizationWithStaff();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($admin)
        ->post(route('users.store', ['current_team' => $team]), newUserForm(['email' => 'taken@example.com']))
        ->assertSessionHasErrors(['email' => 'This email address already belongs to an account.']);

    expect(User::findByMobile('01712345678'))->toBeNull();
});

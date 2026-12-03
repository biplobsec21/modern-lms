<?php

/*
| First sign-in password change over HTTP
| (openspec mobile-login-demo-users, specs/mobile-auth: "First sign-in
| password change").
*/

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

// The auth/set-password page component is built by the frontend step; until
// then the page is rendered without looking its file up in the Vite manifest.
beforeEach(fn () => $this->withoutVite());

/**
 * Headers of an Inertia visit made by the running client.
 *
 * @return array<string, string>
 */
function inertiaHeaders(): array
{
    return [
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(Request::create('/')),
    ];
}

function flaggedUser(array $attributes = []): User
{
    return User::factory()->inOrganization()->mustChangePassword()->create([
        'password' => 'temporary-password',
        ...$attributes,
    ]);
}

test('signing in with the temporary password leads to the set-password page', function () {
    $user = flaggedUser(['mobile' => '+8801712345678']);

    $response = $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'temporary-password']);

    $this->assertAuthenticatedAs($user);

    $this->followRedirects($response)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/set-password', false));
});

test('a flagged user is sent to set-password from every application page', function (string $route) {
    $user = flaggedUser();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route($route, ['organization' => $user->currentOrganization->slug]))
        ->assertRedirect(route('password.set.edit'));
})->with([
    'dashboard',
    'profile.edit',
    'security.edit',
    'appearance.edit',
    'organization.settings.edit',
    'home',
    'password.confirm',
]);

test('a flagged user cannot use other endpoints', function () {
    $user = flaggedUser();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Changed'])
        ->assertRedirect(route('password.set.edit'));

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'temporary-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('password.set.edit'));

    $user->refresh();

    expect($user->name)->not->toBe('Changed')
        ->and(Hash::check('temporary-password', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue();
});

test('an Inertia visit by a flagged user is redirected once, not in a loop', function () {
    $user = flaggedUser();

    $this->actingAs($user)
        ->get(route('dashboard'), inertiaHeaders())
        ->assertRedirect(route('password.set.edit'));

    // A non-GET Inertia visit must be told to follow with GET.
    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Changed'], inertiaHeaders())
        ->assertStatus(303)
        ->assertRedirect(route('password.set.edit'));

    $this->actingAs($user)
        ->get(route('password.set.edit'), inertiaHeaders())
        ->assertOk()
        ->assertJsonPath('component', 'auth/set-password');
});

test('a JSON request by a flagged user is refused with the place to go', function () {
    $user = flaggedUser();

    $this->actingAs($user)
        ->getJson(route('dashboard'))
        ->assertForbidden()
        ->assertExactJson([
            'message' => 'Set a new password before you continue.',
            'redirect' => route('password.set.edit'),
        ]);
});

test('the set-password page is shown to a flagged user', function () {
    $this->actingAs(flaggedUser())
        ->get(route('password.set.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/set-password', false)
            ->has('passwordRules')
            ->where('auth.user.must_change_password', true));
});

test('a flagged user can still sign out', function () {
    $this->actingAs(flaggedUser())
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('guests are sent to sign in', function () {
    $this->get(route('password.set.edit'))->assertRedirect(route('login'));
    $this->put(route('password.set.update'), [
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'));
});

test('setting a new password clears the flag and opens the app', function () {
    $user = flaggedUser(['remember_token' => 'old-remember-token']);

    $this->actingAs($user)
        ->put(route('password.set.update'), [
            'password' => 'my-own-password',
            'password_confirmation' => 'my-own-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', ['organization' => $user->currentOrganization->slug]));

    $user->refresh();

    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('my-own-password', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('old-remember-token');

    $this->assertAuthenticatedAs($user);
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $this->actingAs($user)->get(route('profile.edit'))->assertOk();
});

test('the new password works at the next sign-in and the temporary one does not', function () {
    $user = flaggedUser(['mobile' => '+8801712345678']);

    $this->actingAs($user)->put(route('password.set.update'), [
        'password' => 'my-own-password',
        'password_confirmation' => 'my-own-password',
    ]);

    $this->post(route('logout'));

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'temporary-password']);
    $this->assertGuest();

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'my-own-password'])
        ->assertRedirect(route('dashboard', ['organization' => $user->currentOrganization->slug]));
    $this->assertAuthenticatedAs($user);
});

test('the temporary password is rejected as the new password', function () {
    $user = flaggedUser();

    $this->actingAs($user)
        ->from(route('password.set.edit'))
        ->put(route('password.set.update'), [
            'password' => 'temporary-password',
            'password_confirmation' => 'temporary-password',
        ])
        ->assertSessionHasErrors(['password' => 'Choose a password that is different from your temporary password.'])
        ->assertRedirect(route('password.set.edit'));

    expect($user->refresh()->must_change_password)->toBeTrue();
});

test('the new password must be confirmed and meet the password rules', function (array $input) {
    $user = flaggedUser();

    $this->actingAs($user)
        ->from(route('password.set.edit'))
        ->put(route('password.set.update'), $input)
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('password.set.edit'));

    $user->refresh();

    expect($user->must_change_password)->toBeTrue()
        ->and(Hash::check('temporary-password', $user->password))->toBeTrue();
})->with([
    'missing' => [[]],
    'unconfirmed' => [['password' => 'my-own-password']],
    'mismatch' => [['password' => 'my-own-password', 'password_confirmation' => 'something-else']],
    'too short' => [['password' => 'short', 'password_confirmation' => 'short']],
]);

test('a user who does not have to change their password is sent to the dashboard', function () {
    $user = User::factory()->inOrganization()->create();

    $this->actingAs($user)
        ->get(route('password.set.edit'))
        ->assertRedirect(route('dashboard', ['organization' => $user->currentOrganization->slug]));
});

test('the endpoint does not change the password of a user who is not flagged', function () {
    $user = User::factory()->inOrganization()->create(['remember_token' => 'kept-token']);

    $this->actingAs($user)
        ->put(route('password.set.update'), [
            'password' => 'sneaky-password',
            'password_confirmation' => 'sneaky-password',
        ])
        ->assertRedirect(route('dashboard', ['organization' => $user->currentOrganization->slug]));

    $user->refresh();

    expect(Hash::check('password', $user->password))->toBeTrue()
        ->and($user->remember_token)->toBe('kept-token');
});

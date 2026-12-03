<?php

/*
| Sign in with mobile number and password
| (openspec mobile-login-demo-users, specs/mobile-auth: "Sign in with mobile
| number and password").
*/

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

test('a user signs in with the number in local form', function () {
    $user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password'])
        ->assertRedirect(route('dashboard', ['organization' => $user->currentOrganization->slug]));

    $this->assertAuthenticatedAs($user);
});

test('a user signs in with the number in international form', function (string $mobile) {
    $user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);

    $this->post(route('login.store'), ['mobile' => $mobile, 'password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
})->with(['+8801712345678', '+880 1712-345678', '8801712345678', '017 1234 5678']);

test('a user without an email address can sign in', function () {
    $user = User::factory()->inOrganization()->withoutEmail()->create(['mobile' => '+8801712345678']);

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

test('an unknown number and a wrong password fail with the same generic message', function () {
    User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);

    $unknown = $this->post(route('login.store'), ['mobile' => '01812345678', 'password' => 'password']);
    $this->assertGuest();

    $wrong = $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'wrong-password']);
    $this->assertGuest();

    $unknown->assertSessionHasErrors(['mobile' => __('auth.failed')]);
    $wrong->assertSessionHasErrors(['mobile' => __('auth.failed')]);

    expect($unknown->getSession()->get('errors')->getBag('default')->all())
        ->toBe($wrong->getSession()->get('errors')->getBag('default')->all())
        ->and($unknown->status())->toBe($wrong->status());
});

test('an email address is not accepted as the sign-in identifier', function () {
    $user = User::factory()->inOrganization()->create(['email' => 'person@example.com']);

    $this->post(route('login.store'), ['mobile' => 'person@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['mobile' => __('auth.failed')]);

    $this->post(route('login.store'), ['email' => 'person@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('mobile');

    $this->assertGuest();
    expect($user->refresh()->first_signed_in_at)->toBeNull();
});

test('repeated failures for one number and address are locked out for a while', function () {
    $user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);

    // Local and international spellings count against the same allowance.
    foreach (['01712345678', '+8801712345678', '01712345678', '+880 1712 345678', '01712345678'] as $mobile) {
        $this->post(route('login.store'), ['mobile' => $mobile, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('mobile');
    }

    Event::fake([Lockout::class]);

    // Even the correct password is refused during the cooling-off period.
    $response = $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);

    $response->assertTooManyRequests();
    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0)->toBeLessThanOrEqual(60);
    $this->assertGuest();

    // Another number from the same address is not affected.
    $other = User::factory()->inOrganization()->create(['mobile' => '+8801812345678']);
    $this->post(route('login.store'), ['mobile' => '01812345678', 'password' => 'password']);
    $this->assertAuthenticatedAs($other);

    expect($user->refresh()->first_signed_in_at)->toBeNull();
});

test('the first successful sign-in is recorded once', function () {
    $user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);

    expect($user->first_signed_in_at)->toBeNull();

    $this->travelTo(now()->startOfSecond());
    $first = now();

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);
    expect($user->refresh()->first_signed_in_at?->equalTo($first))->toBeTrue();

    $this->post(route('logout'));
    $this->travel(3)->days();

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);
    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->first_signed_in_at?->equalTo($first))->toBeTrue();
});

test('a failed sign-in does not record a first sign-in', function () {
    $user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'wrong-password']);

    expect($user->refresh()->first_signed_in_at)->toBeNull();
});

test('a password stored with outdated hashing options is rehashed at sign-in', function () {
    $user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);
    User::whereKey($user->id)->toBase()->update(['password' => Hash::make('password', ['rounds' => 5])]);
    $outdated = $user->refresh()->password;

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->password)->not->toBe($outdated)
        ->and(Hash::check('password', $user->password))->toBeTrue();
});

test('password confirmation works for an account identified by mobile', function () {
    $user = User::factory()->inOrganization()->withoutEmail()->create();

    $this->actingAs($user)
        ->post(route('password.confirm.store'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');

    $this->actingAs($user)
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('auth.password_confirmed_at');
});

test('the shared user prop exposes the mobile number', function () {
    $user = User::factory()->inOrganization()->withoutEmail()->create(['mobile' => '+8801712345678']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('auth.user.mobile', '+8801712345678')
            ->where('auth.user.email', null)
            ->where('auth.user.must_change_password', false)
            ->missing('auth.user.password')
            ->missing('auth.user.remember_token')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.two_factor_recovery_codes'));
});

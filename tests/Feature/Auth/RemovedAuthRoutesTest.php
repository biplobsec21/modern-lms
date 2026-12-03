<?php

/*
| No public self-registration, no email verification, no emailed reset link
| (openspec mobile-login-demo-users, specs/mobile-auth: "No public
| self-registration").
*/

use App\Models\User;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

test('the registration page does not exist', function () {
    $this->get('/register')->assertNotFound();
});

test('a registration request is not found and creates no account', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'mobile' => '01712345678',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('registration and email verification routes are not registered', function (string $name) {
    expect(Route::has($name))->toBeFalse();
})->with([
    'register', 'register.store',
    'verification.notice', 'verification.verify', 'verification.send',
]);

test('the old email verification paths are not found', function () {
    $user = User::factory()->inOrganization()->unverified()->create();

    $this->actingAs($user)->get('/email/verify')->assertNotFound();
    $this->actingAs($user)->post('/email/verification-notification')->assertNotFound();
});

// The passcode-based reset may reuse the /forgot-password and /reset-password
// paths, so this checks that Fortify's email-link controllers serve nothing.
test('the emailed password reset link flow no longer exists', function () {
    $served = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array($route->getControllerClass(), [
            PasswordResetLinkController::class,
            NewPasswordController::class,
            RegisteredUserController::class,
            VerifyEmailController::class,
            EmailVerificationPromptController::class,
            EmailVerificationNotificationController::class,
        ], true))
        ->map(fn ($route) => $route->uri())
        ->values()
        ->all();

    expect($served)->toBe([]);

    $user = User::factory()->inOrganization()->create();

    $response = $this->post('/forgot-password', ['email' => $user->email]);

    expect($response->status())->not->toBe(200);
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

test('no route requires a verified email address', function () {
    $gated = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => collect($route->gatherMiddleware())->contains(
            fn ($middleware) => is_string($middleware)
                && ($middleware === 'verified' || str_starts_with($middleware, 'verified:') || str_starts_with($middleware, EnsureEmailIsVerified::class)),
        ))
        ->map(fn ($route) => $route->uri())
        ->values()
        ->all();

    expect($gated)->toBe([]);
});

test('a user with an unverified or absent email reaches the app without a verification redirect', function (string $state) {
    $user = User::factory()->inOrganization()->{$state}()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $this->actingAs($user)->get(route('profile.edit'))->assertOk();
    $this->actingAs($user)->get(route('appearance.edit'))->assertOk();
    $this->actingAs($user)->get(route('organization.settings.edit'))->assertOk();
    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk();
})->with(['unverified', 'withoutEmail']);

// Reset is offered again, by one-time passcode (see PasswordResetByOtpTest).
test('the sign-in page offers the passcode password reset', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('canResetPassword', true));
});

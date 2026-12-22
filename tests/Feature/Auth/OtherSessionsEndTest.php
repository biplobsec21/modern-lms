<?php

/*
| A change to how an account signs in ends its other sessions and remembered
| sign-ins (openspec accounts-and-authentication, specs/session-management;
| ACC-11). Each "device" below is a real cookie jar against database sessions.
*/

use App\Actions\Users\CorrectUserMobile;
use App\Domain\Identity\MobileNumber;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Sms\SmsSender;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\RecordingSmsSender;
use Tests\TestCase;

beforeEach(function () {
    $this->withoutVite();
    config(['session.driver' => 'database']);
    $this->sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
    $this->user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);
});

/**
 * Forget everything the previous request left in the test process, so the next
 * one knows only what its cookies say.
 */
function forgetDevice(): void
{
    app('auth')->forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');
    app('cookie')->flushQueuedCookies();
}

/**
 * Make a request as a device, keeping the cookies the response sets.
 *
 * @param  array<string, string>  $device
 * @param  array<string, mixed>  $data
 */
function requestFrom(TestCase $test, array &$device, string $method, string $uri, array $data = []): TestResponse
{
    forgetDevice();

    $names = [config()->string('session.cookie'), rememberCookieName()];

    foreach ($names as $name) {
        $test->withCookie($name, $device[$name] ?? '');
    }

    $response = $method === 'get' ? $test->get($uri) : $test->{$method}($uri, $data);

    foreach ($names as $name) {
        $cookie = $response->getCookie($name);

        if ($cookie !== null) {
            $device[$name] = (string) $cookie->getValue();
        }
    }

    return $response;
}

function rememberCookieName(): string
{
    $guard = Auth::guard('web');

    assert($guard instanceof SessionGuard);

    return $guard->getRecallerName();
}

/**
 * A device signed in with "remember me".
 *
 * @return array<string, string>
 */
function signedInDevice(TestCase $test, User $user, string $password = 'password'): array
{
    $device = [];

    requestFrom($test, $device, 'post', route('login.store'), ['mobile' => $user->mobile, 'password' => $password, 'remember' => 'on'])
        ->assertSessionHasNoErrors();

    expect($device)->toHaveKey(rememberCookieName());

    return $device;
}

/**
 * Only the remember cookie: a browser whose session ran out.
 *
 * @param  array<string, string>  $device
 * @return array<string, string>
 */
function rememberedOnly(array $device): array
{
    return [rememberCookieName() => $device[rememberCookieName()]];
}

/**
 * @param  array<string, string>  $device
 */
function assertStillSignedIn(TestCase $test, array $device): void
{
    requestFrom($test, $device, 'get', route('profile.edit'))->assertOk();
}

/**
 * @param  array<string, string>  $device
 */
function assertSignedOut(TestCase $test, array $device): void
{
    requestFrom($test, $device, 'get', route('profile.edit'))->assertRedirect(route('login'));
}

it('ends other sessions on a password change and keeps this device signed in and remembered', function () {
    $phone = signedInDevice($this, $this->user);
    $laptop = signedInDevice($this, $this->user);
    assertStillSignedIn($this, $phone);

    requestFrom($this, $laptop, 'put', route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'A-new-password-42',
        'password_confirmation' => 'A-new-password-42',
    ])->assertSessionHasNoErrors();

    assertSignedOut($this, $phone);
    assertSignedOut($this, rememberedOnly($phone));
    assertStillSignedIn($this, $laptop);
    assertStillSignedIn($this, rememberedOnly($laptop));
});

it('ends other sessions and remembered sign-ins on a mobile number change', function () {
    $phone = signedInDevice($this, $this->user);
    $laptop = signedInDevice($this, $this->user);

    requestFrom($this, $laptop, 'post', route('mobile.change.store'), ['mobile' => '01812345678', 'current_password' => 'password'])
        ->assertSessionHasNoErrors();
    requestFrom($this, $laptop, 'post', route('mobile.change.update'), ['code' => $this->sms->lastCodeFor('+8801812345678')])
        ->assertSessionHasNoErrors();

    expect($this->user->refresh()->mobile)->toBe('+8801812345678');

    assertSignedOut($this, $phone);
    assertSignedOut($this, rememberedOnly($phone));
    assertStillSignedIn($this, $laptop);
    assertStillSignedIn($this, rememberedOnly($laptop));
});

it('ends the session of whoever else used a temporary password once the person chooses their own', function () {
    $this->user->forceFill(['must_change_password' => true])->save();

    $someoneElse = signedInDevice($this, $this->user);
    $person = signedInDevice($this, $this->user);

    requestFrom($this, $person, 'put', route('password.set.update'), [
        'password' => 'A-new-password-42',
        'password_confirmation' => 'A-new-password-42',
    ])->assertSessionHasNoErrors();

    assertSignedOut($this, $someoneElse);
    assertSignedOut($this, rememberedOnly($someoneElse));
    assertStillSignedIn($this, $person);
});

it('ends every session when an administrator corrects the number', function () {
    $organization = Organization::factory()->create();
    $admin = User::factory()->inOrganization($organization, SystemRole::Administrator)->create();
    $user = User::factory()->inOrganization($organization, SystemRole::Learner)->create(['first_signed_in_at' => null]);
    $token = $user->remember_token;

    DB::table('sessions')->insert(['id' => 'their-phone', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);

    app(CorrectUserMobile::class)->handle($admin, $organization, $user, MobileNumber::parse('01912345678', 'BD'));

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and($user->refresh()->remember_token)->not->toBe($token);
});

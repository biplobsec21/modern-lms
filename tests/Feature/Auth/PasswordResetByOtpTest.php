<?php

/*
| Password reset by one-time passcode
| (openspec mobile-login-demo-users, specs/mobile-auth: "Password reset by
| mobile"; specs/otp-verification: verification and abuse limits).
*/

use App\Actions\Auth\ResetPasswordWithOtp;
use App\Actions\Otp\IssueOtp;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpPurpose;
use App\Enums\AuditAction;
use App\Events\Auth\PasswordResetByOtp;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\RecordingSmsSender;

const RESET_KNOWN = '+8801712345678';
const RESET_UNKNOWN = '+8801812345678';
const RESET_SESSION_KEY = 'password_reset.mobile';

// The auth/forgot-password and auth/reset-password page components are built
// by the frontend step; until then pages render without the Vite manifest.
beforeEach(function () {
    $this->withoutVite();
    $this->sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

function resetUser(array $attributes = []): User
{
    return User::factory()->inOrganization()->create(['mobile' => RESET_KNOWN, 'password' => 'old-password', ...$attributes]);
}

/**
 * A code that is certainly not the issued one.
 */
function notTheResetCode(string $code): string
{
    return str_pad((string) (((int) $code + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);
}

function submitReset(mixed $test, string $code, string $password = 'my-new-password', ?string $confirmation = null): TestResponse
{
    return $test->from(route('password.reset'))->post(route('password.update'), [
        'code' => $code,
        'password' => $password,
        'password_confirmation' => $confirmation ?? $password,
    ]);
}

// --- Requesting a passcode ---------------------------------------------------

test('the forgot-password page is shown to guests', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/forgot-password', false)->where('status', null));
});

test('a registered number gets a passcode and is taken to the reset page', function () {
    $user = resetUser();

    $this->post(route('password.email'), ['mobile' => '01712345678'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(RESET_SESSION_KEY, RESET_KNOWN)
        ->assertRedirect(route('password.reset'));

    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['mobile'])->toBe(RESET_KNOWN);

    $challenge = OtpChallenge::sole();

    expect($challenge->user_id)->toBe($user->id)
        ->and($challenge->purpose)->toBe(OtpPurpose::ResetPassword);
});

test('an unknown number gets the same response and no message', function () {
    resetUser();

    $known = $this->post(route('password.email'), ['mobile' => '01712345678']);
    $knownPage = $this->get(route('password.reset'))->assertOk();

    $this->flushSession();
    $this->sms->sent = [];

    $unknown = $this->post(route('password.email'), ['mobile' => '01812345678']);
    $unknownPage = $this->get(route('password.reset'))->assertOk();

    $unknown->assertSessionHasNoErrors()->assertSessionHas(RESET_SESSION_KEY, RESET_UNKNOWN);

    expect($unknown->status())->toBe($known->status())
        ->and($unknown->headers->get('Location'))->toBe($known->headers->get('Location'))
        ->and($this->sms->sent)->toBe([]);

    $propsOf = fn (TestResponse $response) => collect($response->viewData('page')['props'])
        ->only(['mobile', 'codeLength', 'resendAvailableIn', 'passwordRules'])
        ->all();

    expect($propsOf($unknownPage))->toBe([...$propsOf($knownPage), 'mobile' => '+8801•••••5678'])
        ->and($propsOf($unknownPage)['resendAvailableIn'])->toBe(60);
});

test('only a malformed mobile number gives a field error', function (mixed $mobile) {
    $this->from(route('password.request'))
        ->post(route('password.email'), ['mobile' => $mobile])
        ->assertSessionHasErrors('mobile')
        ->assertSessionMissing(RESET_SESSION_KEY)
        ->assertRedirect(route('password.request'));

    expect(OtpChallenge::count())->toBe(0);
})->with([
    'missing' => [null],
    'not a number' => ['someone@example.com'],
    'too short' => ['0171234'],
    'landline' => ['0255012345'],
]);

test('asking again too soon or too often answers the same and sends nothing more', function () {
    config(['otp.limits.per_mobile.max_requests' => 2]);
    resetUser();

    $this->post(route('password.email'), ['mobile' => RESET_KNOWN])->assertRedirect(route('password.reset'));

    // Too soon.
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('password.reset'));
    expect($this->sms->sent)->toHaveCount(1);

    $this->travel(61)->seconds();
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN])->assertRedirect(route('password.reset'));
    expect($this->sms->sent)->toHaveCount(2);

    // Over the per-number limit.
    $this->travel(61)->seconds();
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN])
        ->assertSessionHasNoErrors()
        ->assertSessionHas(RESET_SESSION_KEY, RESET_KNOWN)
        ->assertRedirect(route('password.reset'));
    expect($this->sms->sent)->toHaveCount(2);
});

test('passcode requests are throttled', function () {
    foreach (range(1, 6) as $ignored) {
        $this->post(route('password.email'), ['mobile' => 'nope'])->assertStatus(302);
    }

    $this->post(route('password.email'), ['mobile' => 'nope'])->assertTooManyRequests();
});

// --- The reset page ----------------------------------------------------------

test('the reset page shows the masked number, code length, resend wait and password rules', function () {
    resetUser();
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN]);

    $this->travel(20)->seconds();

    $this->get(route('password.reset'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/reset-password', false)
            ->where('mobile', '+8801•••••5678')
            ->where('codeLength', 6)
            ->where('resendAvailableIn', 40)
            ->has('passwordRules'));

    $this->travel(60)->seconds();

    $this->get(route('password.reset'))
        ->assertInertia(fn (Assert $page) => $page->where('resendAvailableIn', 0));
});

test('without a pending number every reset step leads back to the request page', function () {
    $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    $this->post(route('password.resend'))->assertRedirect(route('password.request'));
    submitReset($this, '123456')->assertRedirect(route('password.request'));
});

// --- Resending ---------------------------------------------------------------

test('a resend respects the waiting time silently, for known and unknown numbers alike', function (string $mobile, int $expectedMessages) {
    resetUser();
    $this->post(route('password.email'), ['mobile' => $mobile]);

    $toast = [
        'type' => 'info',
        'message' => 'If this mobile number has an account and the waiting time has passed, a new code has been sent.',
    ];

    $this->post(route('password.resend'))
        ->assertRedirect(route('password.reset'))
        ->assertInertiaFlash('toast', $toast);

    expect(OtpChallenge::count())->toBe(1);

    $this->travel(61)->seconds();

    $this->post(route('password.resend'))
        ->assertRedirect(route('password.reset'))
        ->assertInertiaFlash('toast', $toast);

    expect(OtpChallenge::count())->toBe(2)
        ->and($this->sms->sent)->toHaveCount($expectedMessages);

    $this->get(route('password.reset'))
        ->assertInertia(fn (Assert $page) => $page->where('resendAvailableIn', 60));
})->with([
    'registered number' => [RESET_KNOWN, 2],
    'unknown number' => [RESET_UNKNOWN, 0],
]);

// --- Setting the new password ------------------------------------------------

test('the correct passcode and a valid password reset the password', function () {
    Event::fake([PasswordResetByOtp::class]);

    $user = resetUser([
        'must_change_password' => true,
        'mobile_verified_at' => null,
        'remember_token' => 'old-remember-token',
    ]);
    $other = User::factory()->inOrganization()->create();

    foreach ([$user, $user, $other] as $index => $owner) {
        DB::table('sessions')->insert([
            'id' => "session-{$index}",
            'user_id' => $owner->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    $this->post(route('password.email'), ['mobile' => '01712345678']);

    submitReset($this, $this->sms->lastCodeFor(RESET_KNOWN))
        ->assertSessionHasNoErrors()
        ->assertSessionMissing(RESET_SESSION_KEY)
        ->assertSessionHas('status', 'Your password has been reset. Sign in with your new password.')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    $user->refresh();

    expect(Hash::check('my-new-password', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->mobile_verified_at)->not->toBeNull()
        ->and($user->remember_token)->not->toBe('old-remember-token')
        ->and(OtpChallenge::sole()->consumed_at)->not->toBeNull()
        // The user is signed out everywhere; nobody else is.
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1);

    Event::assertDispatchedTimes(PasswordResetByOtp::class, 1);
    Event::assertDispatched(fn (PasswordResetByOtp $event) => $event->userId === $user->id);

    // AUD-01, AUD-02: recorded in the platform history, without the password.
    $entry = platformAuditEntries(AuditAction::PasswordResetByPasscode)->sole();
    expect($entry->actor_public_id)->toBe($user->public_id)
        ->and($entry->subject_public_id)->toBe($user->public_id)
        ->and($entry->changes)->toBe(['password' => ['from' => 'changed', 'to' => 'changed']])
        ->and(json_encode($entry->getAttributes()))->not->toContain('my-new-password');
    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'old-password']);
    $this->assertGuest();

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'my-new-password']);
    $this->assertAuthenticatedAs($user);
});

test('a wrong passcode is refused and changes nothing', function () {
    $user = resetUser();
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN]);

    submitReset($this, notTheResetCode($this->sms->lastCodeFor(RESET_KNOWN)))
        ->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.'])
        ->assertSessionHas(RESET_SESSION_KEY, RESET_KNOWN)
        ->assertRedirect(route('password.reset'));

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue()
        ->and(OtpChallenge::sole()->attempts)->toBe(1);

    expect(platformAuditEntries(AuditAction::PasswordResetByPasscode))->toBeEmpty();
});

test('the password is validated before the passcode is checked', function (string $password, string $confirmation) {
    $user = resetUser();
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN]);

    // Even with a wrong code, only the password is reported and no attempt is used.
    submitReset($this, notTheResetCode($this->sms->lastCodeFor(RESET_KNOWN)), $password, $confirmation)
        ->assertSessionHasErrors('password')
        ->assertSessionDoesntHaveErrors('code')
        ->assertRedirect(route('password.reset'));

    $challenge = OtpChallenge::sole();

    expect($challenge->attempts)->toBe(0)
        ->and($challenge->consumed_at)->toBeNull()
        ->and(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
})->with([
    'mismatch' => ['my-new-password', 'something-else'],
    'too short' => ['short', 'short'],
]);

test('an expired passcode is refused', function () {
    $user = resetUser();
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN]);
    $code = $this->sms->lastCodeFor(RESET_KNOWN);

    $this->travel(300)->seconds();

    submitReset($this, $code)->assertSessionHasErrors(['code' => 'The code has expired. Request a new code.']);

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

test('a passcode cannot be used twice', function () {
    $user = resetUser();
    $this->post(route('password.email'), ['mobile' => RESET_KNOWN]);
    $code = $this->sms->lastCodeFor(RESET_KNOWN);

    submitReset($this, $code)->assertRedirect(route('login'));

    $this->withSession([RESET_SESSION_KEY => RESET_KNOWN]);

    submitReset($this, $code, 'another-password')
        ->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);

    expect(Hash::check('my-new-password', $user->refresh()->password))->toBeTrue();
});

test('too many wrong passcodes invalidate it, for known and unknown numbers alike', function (string $mobile) {
    $user = resetUser();
    $this->post(route('password.email'), ['mobile' => $mobile]);

    // Any code is wrong for a number that was never sent one.
    $code = $mobile === RESET_KNOWN ? $this->sms->lastCodeFor(RESET_KNOWN) : '123456';
    $wrong = $mobile === RESET_KNOWN ? notTheResetCode($code) : $code;

    foreach (range(1, 4) as $ignored) {
        submitReset($this, $wrong)->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);
    }

    submitReset($this, $wrong)->assertSessionHasErrors(['code' => 'Too many incorrect codes. Request a new code.']);

    // The right code no longer works either.
    submitReset($this, $code)->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue()
        ->and(OtpChallenge::sole()->invalidated_at)->not->toBeNull();
})->with([
    'registered number' => [RESET_KNOWN],
    'unknown number' => [RESET_UNKNOWN],
]);

test('a passcode issued for a mobile number change does not reset a password', function () {
    $user = resetUser();

    app(IssueOtp::class)->handle(MobileNumber::parse(RESET_KNOWN, 'BD'), OtpPurpose::ChangeMobile, $user);

    $this->withSession([RESET_SESSION_KEY => RESET_KNOWN]);

    submitReset($this, $this->sms->lastCodeFor(RESET_KNOWN))
        ->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

test('signed-in users are turned away from the reset flow', function () {
    $user = resetUser();

    $this->actingAs($user)->get(route('password.request'))->assertRedirect();
    $this->actingAs($user)->post(route('password.email'), ['mobile' => RESET_KNOWN])->assertRedirect();
    $this->actingAs($user)->withSession([RESET_SESSION_KEY => RESET_KNOWN])->get(route('password.reset'))->assertRedirect();
    $this->actingAs($user)->post(route('password.resend'))->assertRedirect();
    submitReset($this->actingAs($user)->withSession([RESET_SESSION_KEY => RESET_KNOWN]), '123456')->assertRedirect();

    expect(OtpChallenge::count())->toBe(0)
        ->and($this->sms->sent)->toBe([])
        ->and(Hash::check('old-password', $user->refresh()->password))->toBeTrue();
});

// --- The action --------------------------------------------------------------

test('a correct passcode that was not issued to the account resets nothing', function () {
    $user = resetUser();
    $mobile = MobileNumber::parse(RESET_KNOWN, 'BD');

    // Issued for the number, but not for this account.
    $challenge = app(IssueOtp::class)->handle($mobile, OtpPurpose::ResetPassword);

    expect(fn () => app(ResetPasswordWithOtp::class)->handle($mobile, $this->sms->lastCodeFor(RESET_KNOWN), 'my-new-password'))
        ->toThrow(InvalidOtp::class, 'The code is incorrect or no longer valid.');

    expect(Hash::check('old-password', $user->refresh()->password))->toBeTrue()
        ->and($challenge->refresh()->consumed_at)->not->toBeNull();
});

test('the action keeps an existing verification time and dispatches the event after commit', function () {
    $received = [];
    Event::listen(function (PasswordResetByOtp $event) use (&$received) {
        $received[] = $event;
    });

    $verifiedAt = now()->subYear()->startOfSecond();
    $user = resetUser(['mobile_verified_at' => $verifiedAt]);
    $mobile = MobileNumber::parse(RESET_KNOWN, 'BD');

    app(IssueOtp::class)->handle($mobile, OtpPurpose::ResetPassword, $user);
    $code = $this->sms->lastCodeFor(RESET_KNOWN);

    DB::transaction(function () use ($mobile, $code, &$received) {
        app(ResetPasswordWithOtp::class)->handle($mobile, $code, 'my-new-password');

        expect($received)->toBeEmpty();
    });

    expect($received)->toHaveCount(1)
        ->and($received[0]->userId)->toBe($user->id)
        ->and($user->refresh()->mobile_verified_at->equalTo($verifiedAt))->toBeTrue();
});

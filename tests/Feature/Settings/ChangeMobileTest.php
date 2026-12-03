<?php

/*
| Change of mobile number
| (openspec mobile-login-demo-users, specs/mobile-auth: "Changing the mobile
| number").
*/

use App\Actions\Account\ConfirmMobileChange;
use App\Actions\Account\RequestMobileChange;
use App\Actions\Otp\IssueOtp;
use App\Domain\Account\MobileChangeRejected;
use App\Domain\Identity\MobileNumber;
use App\Domain\Otp\InvalidOtp;
use App\Domain\Otp\OtpPurpose;
use App\Domain\Users\MobileNumberTaken;
use App\Enums\AuditAction;
use App\Events\Account\MobileNumberChanged;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Support\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\RecordingSmsSender;

const MOBILE_OLD = '+8801712345678';
const MOBILE_NEW = '+8801812345678';
const MOBILE_SESSION_KEY = 'mobile_change.mobile';

// The settings/verify-mobile page component is built by the frontend step.
beforeEach(function () {
    $this->withoutVite();
    $this->sms = new RecordingSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
    $this->user = User::factory()->create(['mobile' => MOBILE_OLD, 'mobile_verified_at' => null]);
});

function notTheMobileCode(string $code): string
{
    return str_pad((string) (((int) $code + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);
}

function startMobileChange(mixed $test, string $mobile = '01812345678', string $password = 'password'): TestResponse
{
    return $test->actingAs($test->user)
        ->from(route('profile.edit'))
        ->post(route('mobile.change.store'), ['mobile' => $mobile, 'current_password' => $password]);
}

function submitMobileCode(mixed $test, string $code): TestResponse
{
    return $test->actingAs($test->user)
        ->from(route('mobile.change.verify'))
        ->post(route('mobile.change.update'), ['code' => $code]);
}

// --- Starting a change -------------------------------------------------------

test('a passcode is sent to the new number and the account keeps the old one', function () {
    startMobileChange($this)
        ->assertSessionHasNoErrors()
        ->assertSessionHas(MOBILE_SESSION_KEY, MOBILE_NEW)
        ->assertRedirect(route('mobile.change.verify'));

    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['mobile'])->toBe(MOBILE_NEW);

    $challenge = OtpChallenge::sole();

    expect($challenge->user_id)->toBe($this->user->id)
        ->and($challenge->mobile)->toBe(MOBILE_NEW)
        ->and($challenge->purpose)->toBe(OtpPurpose::ChangeMobile)
        ->and($this->user->refresh()->mobile)->toBe(MOBILE_OLD)
        ->and($this->user->mobile_verified_at)->toBeNull();
});

test('the wrong current password is refused', function () {
    startMobileChange($this, password: 'wrong-password')
        ->assertSessionHasErrors('current_password')
        ->assertSessionMissing(MOBILE_SESSION_KEY)
        ->assertRedirect(route('profile.edit'));

    expect(OtpChallenge::count())->toBe(0)
        ->and($this->sms->sent)->toBe([]);
});

test('an invalid, unchanged or taken number is refused with a field error', function (string $mobile, string $message) {
    User::factory()->create(['mobile' => '+8801912345678']);

    startMobileChange($this, $mobile)
        ->assertSessionHasErrors(['mobile' => $message])
        ->assertSessionMissing(MOBILE_SESSION_KEY)
        ->assertRedirect(route('profile.edit'));

    expect(OtpChallenge::count())->toBe(0)
        ->and($this->sms->sent)->toBe([])
        ->and($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
})->with([
    'invalid' => ['12345', 'Enter a valid mobile number.'],
    'current number in local form' => ['01712345678', 'Enter a mobile number that is different from your current one.'],
    'another account, local form' => ['01912345678', 'This mobile number already belongs to an account.'],
    'another account, international form' => ['+880 1912-345678', 'This mobile number already belongs to an account.'],
]);

test('starting again before the waiting time has passed is refused on the mobile field', function () {
    startMobileChange($this)->assertRedirect(route('mobile.change.verify'));

    startMobileChange($this)
        ->assertSessionHasErrors(['mobile' => 'Please wait 60 seconds before requesting another code.'])
        ->assertRedirect(route('profile.edit'));

    expect($this->sms->sent)->toHaveCount(1);
});

// --- The verification page ---------------------------------------------------

test('the verification page shows the new number, code length and resend wait', function () {
    startMobileChange($this);

    $this->travel(15)->seconds();

    $this->actingAs($this->user)
        ->get(route('mobile.change.verify'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/verify-mobile', false)
            ->where('mobile', MOBILE_NEW)
            ->where('codeLength', 6)
            ->where('resendAvailableIn', 45));
});

test('without a pending change every verification step leads back to the profile', function () {
    $this->actingAs($this->user)->get(route('mobile.change.verify'))->assertRedirect(route('profile.edit'));
    $this->actingAs($this->user)->post(route('mobile.change.resend'))->assertRedirect(route('profile.edit'));
    submitMobileCode($this, '123456')->assertRedirect(route('profile.edit'));

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
});

// --- Verifying ---------------------------------------------------------------

test('the correct passcode replaces the number and the old number can no longer sign in', function () {
    Event::fake([MobileNumberChanged::class]);

    startMobileChange($this);

    submitMobileCode($this, $this->sms->lastCodeFor(MOBILE_NEW))
        ->assertSessionHasNoErrors()
        ->assertSessionMissing(MOBILE_SESSION_KEY)
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Mobile number updated.']);

    $this->user->refresh();

    expect($this->user->mobile)->toBe(MOBILE_NEW)
        ->and($this->user->mobile_verified_at)->not->toBeNull();

    Event::assertDispatchedTimes(MobileNumberChanged::class, 1);
    Event::assertDispatched(fn (MobileNumberChanged $event) => $event->userId === $this->user->id
        && $event->previousMobile === MOBILE_OLD
        && $event->mobile === MOBILE_NEW);

    $entry = platformAuditEntries(AuditAction::MobileChanged)->sole();
    expect($entry->actor_public_id)->toBe($this->user->public_id)
        ->and($entry->changes)->toBe(['mobile' => ['from' => MOBILE_OLD, 'to' => MOBILE_NEW]]);
    $this->post(route('logout'));

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);
    $this->assertGuest();

    $this->post(route('login.store'), ['mobile' => '01812345678', 'password' => 'password']);
    $this->assertAuthenticatedAs($this->user);
});

test('a wrong passcode leaves the number unchanged', function () {
    startMobileChange($this);

    submitMobileCode($this, notTheMobileCode($this->sms->lastCodeFor(MOBILE_NEW)))
        ->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.'])
        ->assertSessionHas(MOBILE_SESSION_KEY, MOBILE_NEW)
        ->assertRedirect(route('mobile.change.verify'));

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD)
        ->and(OtpChallenge::sole()->attempts)->toBe(1);

    expect(platformAuditEntries(AuditAction::MobileChanged))->toBeEmpty();
});

test('a missing passcode is a field error', function () {
    startMobileChange($this);

    $this->actingAs($this->user)
        ->post(route('mobile.change.update'), [])
        ->assertSessionHasErrors('code');

    expect(OtpChallenge::sole()->attempts)->toBe(0);
});

test('an expired passcode leaves the number unchanged', function () {
    startMobileChange($this);
    $code = $this->sms->lastCodeFor(MOBILE_NEW);

    $this->travel(300)->seconds();

    submitMobileCode($this, $code)->assertSessionHasErrors(['code' => 'The code has expired. Request a new code.']);

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
});

test('a used passcode cannot be used again', function () {
    startMobileChange($this);
    $code = $this->sms->lastCodeFor(MOBILE_NEW);

    submitMobileCode($this, $code)->assertRedirect(route('profile.edit'));

    // Back on the old number (say an administrator corrected it), the spent code is worthless.
    $this->user->refresh()->forceFill(['mobile' => MOBILE_OLD])->save();

    $this->withSession([MOBILE_SESSION_KEY => MOBILE_NEW]);

    submitMobileCode($this, $code)->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
});

test('too many wrong passcodes invalidate it', function () {
    startMobileChange($this);
    $code = $this->sms->lastCodeFor(MOBILE_NEW);

    foreach (range(1, 4) as $ignored) {
        submitMobileCode($this, notTheMobileCode($code))
            ->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);
    }

    submitMobileCode($this, notTheMobileCode($code))
        ->assertSessionHasErrors(['code' => 'Too many incorrect codes. Request a new code.']);

    submitMobileCode($this, $code)->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
});

test('a password-reset passcode does not change the number', function () {
    app(IssueOtp::class)->handle(MobileNumber::parse(MOBILE_NEW, 'BD'), OtpPurpose::ResetPassword, $this->user);

    $this->withSession([MOBILE_SESSION_KEY => MOBILE_NEW]);

    submitMobileCode($this, $this->sms->lastCodeFor(MOBILE_NEW))
        ->assertSessionHasErrors(['code' => 'The code is incorrect or no longer valid.']);

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
});

test('the number is refused at verification when another account took it meanwhile', function () {
    startMobileChange($this);
    $code = $this->sms->lastCodeFor(MOBILE_NEW);

    User::factory()->create(['mobile' => MOBILE_NEW]);

    submitMobileCode($this, $code)
        ->assertSessionHasErrors(['code' => 'This mobile number already belongs to an account.']);

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
});

// --- Resending and cancelling ------------------------------------------------

test('a resend waits for the waiting time and then sends a new code', function () {
    startMobileChange($this);

    $this->actingAs($this->user)
        ->from(route('mobile.change.verify'))
        ->post(route('mobile.change.resend'))
        ->assertRedirect(route('mobile.change.verify'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Please wait 60 seconds before requesting another code.']);

    expect($this->sms->sent)->toHaveCount(1);

    $this->travel(61)->seconds();

    $this->actingAs($this->user)
        ->post(route('mobile.change.resend'))
        ->assertRedirect(route('mobile.change.verify'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'A new code has been sent.']);

    expect($this->sms->sent)->toHaveCount(2);

    submitMobileCode($this, $this->sms->lastCodeFor(MOBILE_NEW))->assertRedirect(route('profile.edit'));

    expect($this->user->refresh()->mobile)->toBe(MOBILE_NEW);
});

test('cancelling forgets the pending number and keeps the old one', function () {
    startMobileChange($this);
    $code = $this->sms->lastCodeFor(MOBILE_NEW);

    $this->actingAs($this->user)
        ->delete(route('mobile.change.destroy'))
        ->assertSessionMissing(MOBILE_SESSION_KEY)
        ->assertRedirect(route('profile.edit'));

    submitMobileCode($this, $code)->assertRedirect(route('profile.edit'));

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD);
});

// --- Who may use it ----------------------------------------------------------

test('guests are sent to sign in', function () {
    $this->post(route('mobile.change.store'), ['mobile' => '01812345678', 'current_password' => 'password'])->assertRedirect(route('login'));
    $this->get(route('mobile.change.verify'))->assertRedirect(route('login'));
    $this->post(route('mobile.change.update'), ['code' => '123456'])->assertRedirect(route('login'));
    $this->post(route('mobile.change.resend'))->assertRedirect(route('login'));
    $this->delete(route('mobile.change.destroy'))->assertRedirect(route('login'));

    expect(OtpChallenge::count())->toBe(0);
});

test('a user who still has a temporary password cannot change the number', function () {
    $this->user->forceFill(['must_change_password' => true])->save();

    startMobileChange($this)->assertRedirect(route('password.set.edit'));

    expect(OtpChallenge::count())->toBe(0);
});

test('the profile update endpoint cannot change the mobile number', function () {
    $this->actingAs($this->user)
        ->patch(route('profile.update'), ['name' => 'Renamed', 'mobile' => '01812345678'])
        ->assertSessionHasNoErrors();

    expect($this->user->refresh()->name)->toBe('Renamed')
        ->and($this->user->mobile)->toBe(MOBILE_OLD);
});

// --- The actions -------------------------------------------------------------

test('a passcode another user requested for the same number does not move this account', function () {
    $other = User::factory()->create();
    $mobile = MobileNumber::parse(MOBILE_NEW, 'BD');

    app(RequestMobileChange::class)->handle($other, $mobile);

    expect(fn () => app(ConfirmMobileChange::class)->handle($this->user, $mobile, $this->sms->lastCodeFor(MOBILE_NEW)))
        ->toThrow(InvalidOtp::class);

    expect($this->user->refresh()->mobile)->toBe(MOBILE_OLD)
        ->and($other->refresh()->mobile)->not->toBe(MOBILE_NEW);
});

test('the request action enforces the rules without the form request', function () {
    User::factory()->create(['mobile' => '+8801912345678']);

    expect(fn () => app(RequestMobileChange::class)->handle($this->user, MobileNumber::parse(MOBILE_OLD, 'BD')))
        ->toThrow(MobileChangeRejected::class)
        ->and(fn () => app(RequestMobileChange::class)->handle($this->user, MobileNumber::parse('01912345678', 'BD')))
        ->toThrow(MobileNumberTaken::class);

    expect(OtpChallenge::count())->toBe(0);
});

test('the confirm action dispatches the event only after the surrounding transaction commits', function () {
    $received = [];
    Event::listen(function (MobileNumberChanged $event) use (&$received) {
        $received[] = $event;
    });

    $mobile = MobileNumber::parse(MOBILE_NEW, 'BD');
    app(RequestMobileChange::class)->handle($this->user, $mobile);
    $code = $this->sms->lastCodeFor(MOBILE_NEW);

    DB::transaction(function () use ($mobile, $code, &$received) {
        app(ConfirmMobileChange::class)->handle($this->user, $mobile, $code);

        expect($received)->toBeEmpty();
    });

    expect($received)->toHaveCount(1)
        ->and($received[0]->mobile)->toBe(MOBILE_NEW);
});

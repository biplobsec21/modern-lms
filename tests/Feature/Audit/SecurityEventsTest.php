<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Passkey;

/**
 * Account and security events in the platform history and the security log
 * (AUD-01, AUD-06, SEC-12).
 */
beforeEach(function () {
    $this->securityLog = fakeSecurityLog();
    $this->user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);
});

test('a password sign-in is recorded with the address it came from', function () {
    $this->withHeader('User-Agent', 'AuditTest/1.0')
        ->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);

    $entry = platformAuditEntries(AuditAction::SignedIn)->sole();

    expect($entry->actor_public_id)->toBe($this->user->public_id)
        ->and($entry->ip_address)->toBe('127.0.0.1')
        ->and($entry->user_agent)->toBe('AuditTest/1.0')
        ->and($entry->request_id)->not->toBeNull()
        ->and($entry->metadata)->toBe(['remember' => false, 'via' => 'login.store']);
});

test('a failed sign-in keeps the number as entered, never the password', function () {
    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'wrong-secret-password'])
        ->assertSessionHasErrors('mobile');

    $entry = platformAuditEntries(AuditAction::SignInFailed)->sole();

    expect($entry->actor_type)->toBe('guest')
        ->and($entry->identifier)->toBe('01712345678')
        ->and($entry->ip_address)->toBe('127.0.0.1')
        ->and(json_encode($entry->getAttributes()))->not->toContain('wrong-secret-password');
});

test('a failed sign-in writes one structured security log line without the password', function () {
    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'wrong-secret-password']);

    $records = collect($this->securityLog->getRecords())->filter(fn ($record) => $record->message === 'auth.sign_in_failed');

    expect($records)->toHaveCount(1);

    $context = $records->first()->context;

    expect($context['event'])->toBe('auth.sign_in_failed')
        ->and($context['identifier'])->toBe('01712345678')
        ->and($context['ip_address'])->toBe('127.0.0.1')
        ->and($context)->toHaveKeys(['occurred_at', 'request_id'])
        ->and(json_encode($context))->not->toContain('wrong-secret-password');
});

test('a sign-in blocked after too many attempts is recorded', function () {
    foreach (range(1, 5) as $ignored) {
        $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'wrong-password']);
    }

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password'])->assertTooManyRequests();

    expect(platformAuditEntries(AuditAction::SignInFailed))->toHaveCount(5)
        ->and(platformAuditEntries(AuditAction::SignInLockedOut)->sole()->identifier)->toBe('01712345678')
        ->and(platformAuditEntries(AuditAction::SignedIn))->toBeEmpty();
});

test('signing out is recorded', function () {
    $this->actingAs($this->user)->post(route('logout'));

    expect(platformAuditEntries(AuditAction::SignedOut)->sole()->actor_public_id)->toBe($this->user->public_id);
});

test('a passkey or two-factor sign-in is recorded through the login event', function () {
    event(new Login('web', $this->user, true));

    expect(platformAuditEntries(AuditAction::SignedIn)->sole()->metadata)->toBe(['remember' => true]);
});

test('the sign-in of a member of two organizations appears in neither organization history', function () {
    $first = Organization::factory()->create();
    $second = Organization::factory()->create();
    $first->addMember($this->user, OrganizationRole::Member);
    $second->addMember($this->user, OrganizationRole::Member);

    $this->post(route('login.store'), ['mobile' => '01712345678', 'password' => 'password']);

    expect(platformAuditEntries(AuditAction::SignedIn))->toHaveCount(1)
        ->and(auditEntries($first))->toBeEmpty()
        ->and(auditEntries($second))->toBeEmpty();
});

test('two-factor and recovery code changes are recorded with the person as actor', function (string $event, AuditAction $action) {
    event(new $event($this->user));

    $entry = platformAuditEntries($action)->sole();

    expect($entry->actor_public_id)->toBe($this->user->public_id)
        ->and(collect($this->securityLog->getRecords())->pluck('message'))->toContain($action->value);
})->with([
    'enabled' => [TwoFactorAuthenticationEnabled::class, AuditAction::TwoFactorEnabled],
    'confirmed' => [TwoFactorAuthenticationConfirmed::class, AuditAction::TwoFactorConfirmed],
    'disabled' => [TwoFactorAuthenticationDisabled::class, AuditAction::TwoFactorDisabled],
    'recovery codes' => [RecoveryCodesGenerated::class, AuditAction::RecoveryCodesRegenerated],
]);

test('adding and removing a passkey are recorded with its name', function () {
    $passkey = new Passkey(['name' => 'Work laptop']);

    event(new PasskeyRegistered($this->user, $passkey));
    event(new PasskeyDeleted($this->user, $passkey));

    expect(platformAuditEntries(AuditAction::PasskeyAdded)->sole()->metadata)->toBe(['passkey' => 'Work laptop'])
        ->and(platformAuditEntries(AuditAction::PasskeyRemoved)->sole()->metadata)->toBe(['passkey' => 'Work laptop']);
});

test('changing the password is recorded without the password', function () {
    $this->actingAs($this->user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'brand-new-password',
        'password_confirmation' => 'brand-new-password',
    ])->assertSessionHasNoErrors();

    $entry = platformAuditEntries(AuditAction::PasswordChanged)->sole();

    expect($entry->changes)->toBe(['password' => ['from' => 'changed', 'to' => 'changed']])
        ->and(json_encode($entry->getAttributes()))->not->toContain('brand-new-password');
});

test('a refused password change is not recorded', function () {
    $this->actingAs($this->user)->put(route('user-password.update'), [
        'current_password' => 'not-my-password',
        'password' => 'brand-new-password',
        'password_confirmation' => 'brand-new-password',
    ])->assertSessionHasErrors('current_password');

    expect(platformAuditEntries(AuditAction::PasswordChanged))->toBeEmpty();
});

test('deleting an account leaves an entry naming the deleted person', function () {
    $publicId = $this->user->public_id;
    $name = $this->user->name;

    $this->actingAs($this->user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    $entry = platformAuditEntries(AuditAction::AccountDeleted)->sole();

    expect($this->user->fresh())->toBeNull()
        ->and($entry->actor_public_id)->toBe($publicId)
        ->and($entry->subject_public_id)->toBe($publicId)
        ->and($entry->subject_label)->toBe($name);
});

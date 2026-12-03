<?php

use App\Actions\Auth\SetInitialPassword;
use App\Domain\Auth\InitialPasswordRejected;
use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('it sets the password, clears the flag and rotates the remember token', function () {
    $user = User::factory()->mustChangePassword()->create([
        'password' => 'temporary-password',
        'remember_token' => 'old-remember-token',
    ]);

    $result = app(SetInitialPassword::class)->handle($user, 'my-own-password');

    $user->refresh();

    expect($result->is($user))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and(Hash::check('my-own-password', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('old-remember-token')
        ->and($user->remember_token)->toHaveLength(60);

    $entry = platformAuditEntries(AuditAction::InitialPasswordSet)->sole();
    expect($entry->actor_public_id)->toBe($user->public_id)
        ->and($entry->changes)->toBe(['password' => ['from' => 'changed', 'to' => 'changed']])
        ->and(json_encode($entry->getAttributes()))->not->toContain('my-own-password')->not->toContain('temporary-password');
});

test('it refuses to keep the temporary password', function () {
    $user = User::factory()->mustChangePassword()->create(['password' => 'temporary-password']);

    expect(fn () => app(SetInitialPassword::class)->handle($user, 'temporary-password'))
        ->toThrow(InitialPasswordRejected::class, 'Choose a password that is different from your temporary password.');

    expect($user->refresh()->must_change_password)->toBeTrue();

    expect(platformAuditEntries())->toBeEmpty();
});

test('it refuses an account that does not have to change its password', function () {
    $user = User::factory()->create();

    expect(fn () => app(SetInitialPassword::class)->handle($user, 'my-own-password'))
        ->toThrow(InitialPasswordRejected::class, 'Your password has already been set. Change it from your security settings.');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('it decides on the stored flag, not on a stale model', function () {
    $user = User::factory()->mustChangePassword()->create(['password' => 'temporary-password']);
    $stale = User::findOrFail($user->id);

    app(SetInitialPassword::class)->handle($user, 'my-own-password');

    expect(fn () => app(SetInitialPassword::class)->handle($stale, 'another-password'))
        ->toThrow(InitialPasswordRejected::class);

    expect(Hash::check('my-own-password', $user->refresh()->password))->toBeTrue();
});

<?php

use App\Domain\Identity\InvalidMobileNumber;
use App\Models\User;
use App\Rules\Mobile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;

it('stores the mobile number in E.164 when given the local form', function () {
    $user = User::factory()->create(['mobile' => '017 1234-5678']);

    expect($user->mobile)->toBe('+8801712345678');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'mobile' => '+8801712345678']);
});

it('refuses to store a value that is not a mobile number', function () {
    expect(fn () => User::factory()->create(['mobile' => '12345']))
        ->toThrow(InvalidMobileNumber::class);
});

it('finds a user by local and international forms', function (string $input) {
    $user = User::factory()->create(['mobile' => '+8801712345678']);
    User::factory()->create();

    expect(User::findByMobile($input)?->is($user))->toBeTrue();
})->with(['01712345678', '+8801712345678', '8801712345678', '008801712345678', '+880 1712-345678']);

it('finds nobody for unknown or invalid numbers', function (string $input) {
    User::factory()->create(['mobile' => '+8801712345678']);

    expect(User::findByMobile($input))->toBeNull();
})->with(['01812345678', 'garbage', '']);

it('rejects the same number written in a different format', function () {
    User::factory()->create(['mobile' => '+8801712345678']);

    expect(fn () => User::factory()->create(['mobile' => '01712345678']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('creates a user without an email address', function () {
    $first = User::factory()->withoutEmail()->create();
    $second = User::factory()->withoutEmail()->create();

    expect($first->fresh()->email)->toBeNull()
        ->and($second->fresh()->email)->toBeNull()
        ->and($first->mobile)->not->toBe($second->mobile);
});

it('generates verified E.164 mobile numbers and keeps protected flags off mass assignment', function () {
    $user = User::factory()->create()->fresh();

    expect($user->mobile)->toMatch('/^\+8801[3-9]\d{8}$/')
        ->and($user->mobile_verified_at)->not->toBeNull()
        ->and($user->email)->not->toBeNull()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->first_signed_in_at)->toBeNull()
        ->and(User::factory()->mobileUnverified()->create()->fresh()->mobile_verified_at)->toBeNull()
        ->and(User::factory()->mustChangePassword()->create()->fresh()->must_change_password)->toBeTrue();

    $filled = (new User)->fill([
        'must_change_password' => true,
        'mobile_verified_at' => now(),
        'first_signed_in_at' => now(),
    ]);

    expect($filled->getAttributes())->toBe([]);
});

it('validates mobile numbers for the configured region', function () {
    $passes = fn (mixed $value) => Validator::make(['mobile' => $value], ['mobile' => [new Mobile]])->passes();

    expect($passes('01712345678'))->toBeTrue()
        ->and($passes('+880 1712-345678'))->toBeTrue()
        ->and($passes('12345'))->toBeFalse()
        ->and($passes('0255012345'))->toBeFalse()
        ->and($passes('+14155552671'))->toBeFalse()
        ->and($passes(['01712345678']))->toBeFalse();

    $errors = Validator::make(['mobile' => 'nope'], ['mobile' => [new Mobile]])->errors();

    expect($errors->first('mobile'))->toBe('Enter a valid mobile number.')
        ->and(Mobile::normalize('01712345678'))->toBe('+8801712345678')
        ->and(Mobile::normalize('nope'))->toBeNull();
});

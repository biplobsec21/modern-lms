<?php

declare(strict_types=1);

use App\Domain\DomainException;
use App\Domain\Identity\InvalidMobileNumber;
use App\Domain\Identity\MobileNumber;

// Runs on the plain PHPUnit test case: the value object needs no application boot.

it('parses local and international forms to E.164', function (string $input) {
    $mobile = MobileNumber::parse($input, 'BD');

    expect($mobile->e164())->toBe('+8801712345678')
        ->and((string) $mobile)->toBe('+8801712345678');
})->with([
    'local' => ['01712345678'],
    'international' => ['+8801712345678'],
    'country code without plus' => ['8801712345678'],
    'international dialling prefix' => ['008801712345678'],
    'spaces' => ['017 1234 5678'],
    'dashes' => ['01712-345678'],
    'parentheses' => ['+880 (17) 1234-5678'],
    'surrounding whitespace' => ['  01712345678  '],
]);

it('treats different spellings of one number as equal', function () {
    $local = MobileNumber::parse('01712345678', 'BD');
    $international = MobileNumber::parse('+880 1712-345678', 'bd');
    $other = MobileNumber::parse('01812345678', 'BD');

    expect($local->equals($international))->toBeTrue()
        ->and($local->equals($other))->toBeFalse();
});

it('rejects input that is not a valid mobile number for the region', function (string $input) {
    expect(MobileNumber::tryParse($input, 'BD'))->toBeNull()
        ->and(fn () => MobileNumber::parse($input, 'BD'))->toThrow(InvalidMobileNumber::class);
})->with([
    'empty' => [''],
    'blank' => ['   '],
    'letters' => ['not a number'],
    'vanity letters' => ['0171234CALL'],
    'email' => ['user@example.com'],
    'too short' => ['0171234567'],
    'too long' => ['017123456789'],
    'unassigned prefix' => ['01212345678'],
    'landline' => ['0255012345'],
    'landline international' => ['+880255012345'],
    'mobile of another region' => ['+14155552671'],
    'plus only' => ['+'],
]);

it('returns null from tryParse for missing input', function () {
    expect(MobileNumber::tryParse(null, 'BD'))->toBeNull()
        ->and(MobileNumber::tryParse('01712345678', 'BD')?->e164())->toBe('+8801712345678');
});

it('fails with a domain exception carrying a user-facing message', function () {
    $exception = InvalidMobileNumber::notAMobileNumber();

    expect($exception)->toBeInstanceOf(DomainException::class)
        ->and($exception->getMessage())->toBe('The mobile number is not a valid mobile number.');
});

it('hides the middle digits when masked', function () {
    expect(MobileNumber::parse('01712345678', 'BD')->masked())->toBe('+8801•••••5678')
        ->and(MobileNumber::parse('+12025550123', 'US')->masked())->toBe('+120••••0123');
});

<?php

declare(strict_types=1);

use App\Enums\OrganizationRole;
use App\Support\Audit\AuditChanges;
use Carbon\CarbonImmutable;

/**
 * Changes and redaction of audit entries (AUD-02).
 */
test('between lists only the fields whose value changed', function () {
    expect(AuditChanges::between(
        ['name' => 'Old', 'role' => OrganizationRole::Member, 'status' => 'active'],
        ['name' => 'New', 'role' => OrganizationRole::Admin, 'status' => 'active'],
    ))->toBe([
        'name' => ['from' => 'Old', 'to' => 'New'],
        'role' => ['from' => 'member', 'to' => 'admin'],
    ]);
});

test('a field present on one side only counts as a change', function () {
    expect(AuditChanges::between([], ['email' => 'a@example.com']))
        ->toBe(['email' => ['from' => null, 'to' => 'a@example.com']]);
});

test('sensitive fields appear only as "changed"', function (string $key) {
    expect(AuditChanges::between([$key => 'old-secret'], [$key => 'new-secret']))
        ->toBe([$key => ['from' => 'changed', 'to' => 'changed']])
        ->and(AuditChanges::clean([$key => 'value']))->toBe([$key => 'changed']);
})->with([
    'password', 'password_hash', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    'code', 'otp', 'token', 'secret', 'recovery', 'invitation_code', 'Passcode',
]);

test('secrets are redacted at any depth', function () {
    expect(AuditChanges::clean(['filters' => ['actor' => 'x', 'token' => 'abc', 'nested' => ['password' => 'p']]]))
        ->toBe(['filters' => ['actor' => 'x', 'token' => 'changed', 'nested' => ['password' => 'changed']]]);
});

test('ordinary keys that merely contain a fragment are kept when listed as safe', function () {
    expect(AuditChanges::clean(['country_code' => 'BD', 'branch_code' => 'DHK']))
        ->toBe(['country_code' => 'BD', 'branch_code' => 'DHK']);
});

test('values are normalized so they read back exactly as hashed', function () {
    expect(AuditChanges::clean([
        'when' => CarbonImmutable::parse('2026-12-03 10:00:00', 'Asia/Dhaka'),
        'ratio' => 1.5,
        'role' => OrganizationRole::Owner,
        'count' => 3,
        'flag' => true,
    ]))->toBe([
        'when' => '2026-12-03T04:00:00Z',
        'ratio' => '1.5',
        'role' => 'owner',
        'count' => 3,
        'flag' => true,
    ]);
});

test('values longer than 1,000 characters are refused', function () {
    AuditChanges::clean(['note' => str_repeat('x', 1001)]);
})->throws(InvalidArgumentException::class, 'longer than 1000');

test('objects are refused', function () {
    AuditChanges::clean(['model' => new stdClass]);
})->throws(InvalidArgumentException::class);

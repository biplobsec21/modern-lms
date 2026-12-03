<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\AuditActionGroup;

/**
 * The audit catalogue (AUD-01, AUD-06).
 */
function auditTranslations(string $locale): array
{
    return json_decode((string) file_get_contents(__DIR__."/../../../lang/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);
}

test('values are unique, dotted and fit the column', function () {
    $values = array_map(fn (AuditAction $action) => $action->value, AuditAction::cases());

    expect($values)->toBe(array_unique($values));

    foreach ($values as $value) {
        expect($value)->toMatch('/\A[a-z_]+\.[a-z_]+\z/')
            ->and(strlen($value))->toBeLessThanOrEqual(64);
    }
});

test('every action has a group and a label translated into English and Bangla', function (string $locale) {
    $translations = auditTranslations($locale);

    foreach (AuditAction::cases() as $action) {
        expect($action->group())->toBeInstanceOf(AuditActionGroup::class)
            ->and($translations)->toHaveKey($action->label());
    }

    foreach (AuditActionGroup::cases() as $group) {
        expect($translations)->toHaveKey($group->label())
            ->and($group->actions())->not->toBeEmpty();
    }
})->with(['en', 'bn']);

test('account and sign-in events go to the platform history, the rest to the organization', function () {
    expect(AuditAction::SignedIn->isPlatform())->toBeTrue()
        ->and(AuditAction::TwoFactorDisabled->isPlatform())->toBeTrue()
        ->and(AuditAction::AccountDeleted->isPlatform())->toBeTrue()
        ->and(AuditAction::AuditRetentionRun->isPlatform())->toBeTrue()
        ->and(AuditAction::MemberRoleChanged->isPlatform())->toBeFalse()
        ->and(AuditAction::AuditExported->isPlatform())->toBeFalse();

    expect(AuditAction::forOrganizations())->not->toContain(AuditAction::SignedIn)
        ->and(AuditActionGroup::forOrganizations())->toContain(AuditActionGroup::UserAdministration, AuditActionGroup::Audit)
        ->and(AuditActionGroup::forOrganizations())->not->toContain(AuditActionGroup::Authentication);
});

test('security events include sign-in, two-factor, passkeys, passwords and exports (SEC-12)', function () {
    foreach ([
        AuditAction::SignInFailed, AuditAction::SignedIn, AuditAction::TwoFactorEnabled, AuditAction::PasskeyAdded,
        AuditAction::PasswordChanged, AuditAction::UserPasswordReset, AuditAction::AuditExported,
    ] as $action) {
        expect($action->isSecurityEvent())->toBeTrue();
    }

    expect(AuditAction::OrganizationRenamed->isSecurityEvent())->toBeFalse()
        ->and(AuditAction::InvitationCreated->isSecurityEvent())->toBeFalse();
});

<?php

declare(strict_types=1);

use App\Actions\Access\GrantRole;
use App\Actions\Access\RevokeRole;
use App\Actions\Organizations\CreateOrganization;
use App\Actions\Organizations\RemoveMember;
use App\Actions\Organizations\RenameOrganization;
use App\Actions\Users\CorrectUserMobile;
use App\Actions\Users\CreateOrganizationOwner;
use App\Actions\Users\CreateUser;
use App\Actions\Users\CreateUserData;
use App\Actions\Users\ResetUserPassword;
use App\Domain\Access\AccessDenied;
use App\Domain\Identity\MobileNumber;
use App\Enums\AuditAction;
use App\Enums\SystemRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChain;
use App\Support\Audit\AuditVerifier;

require_once __DIR__.'/../Users/Support.php';

/**
 * Every writing Action of organizations and user administration records one
 * entry, with before/after values and no secrets; refused ones record none
 * (AUD-01, AUD-02).
 */
beforeEach(function () {
    ['organization' => $this->organization, 'owner' => $this->owner, 'admin' => $this->admin, 'member' => $this->member] = organizationWithStaff();
});

test('renaming the organization records the old and new name', function () {
    app(RenameOrganization::class)->handle($this->admin, $this->organization, 'Bright Future Academy');

    $entry = auditEntries($this->organization, AuditAction::OrganizationRenamed)->sole();

    expect($entry->actor_public_id)->toBe($this->admin->public_id)
        ->and($entry->subject_type)->toBe('organization')
        ->and($entry->subject_public_id)->toBe($this->organization->public_id)
        ->and($entry->changes)->toBe(['name' => ['from' => 'Acme Training', 'to' => 'Bright Future Academy']]);
});

test('an unchanged name records nothing', function () {
    app(RenameOrganization::class)->handle($this->admin, $this->organization, 'Acme Training');

    expect(auditEntries($this->organization))->toBeEmpty();
});

test('creating an organization records its creation and its owner joining', function () {
    $owner = User::factory()->create();

    $organization = app(CreateOrganization::class)->handle($owner, 'Riverside College');

    $entries = auditEntries($organization);

    expect($entries->pluck('action')->all())->toBe(['organization.created', 'member.joined'])
        ->and($entries[0]->actor_type)->toBe('system')
        ->and($entries[0]->metadata)->toBe(['owner' => $owner->public_id])
        ->and($entries[1]->subject_public_id)->toBe($owner->public_id)
        ->and($entries[1]->changes)->toBe(['role' => ['from' => null, 'to' => 'owner']]);
});

test('creating an organization owner records the user without the temporary password', function () {
    $owner = app(CreateOrganizationOwner::class)->handle('Rahim Uddin', MobileNumber::parse('01911111111', 'BD'), 'Lakeside School', 'temporary-secret-1');

    $organization = Organization::query()->where('name', 'Lakeside School')->sole();
    $entry = auditEntries($organization, AuditAction::UserCreated)->sole();

    expect($entry->subject_public_id)->toBe($owner->public_id)
        ->and($entry->changes)->toBe([
            'name' => ['from' => null, 'to' => 'Rahim Uddin'],
            'mobile' => ['from' => null, 'to' => '+8801911111111'],
            'role' => ['from' => null, 'to' => 'owner'],
        ])
        ->and(json_encode($entry->getAttributes()))->not->toContain('temporary-secret-1');
});

test('creating a user records name, mobile, email and role, never the password', function () {
    $user = withinOrganization($this->organization, fn () => app(CreateUser::class)->handle($this->admin, $this->organization, new CreateUserData(
        name: 'Karim Ahmed',
        mobile: MobileNumber::parse('01922222222', 'BD'),
        role: roleTemplate(SystemRole::Learner),
        temporaryPassword: 'temporary-secret-2',
        email: 'karim@example.com',
    )));

    $entry = auditEntries($this->organization, AuditAction::UserCreated)->sole();

    expect($entry->actor_public_id)->toBe($this->admin->public_id)
        ->and($entry->subject_public_id)->toBe($user->public_id)
        ->and($entry->changes['email'])->toBe(['from' => null, 'to' => 'karim@example.com'])
        ->and($entry->changes['role'])->toBe(['from' => null, 'to' => 'learner'])
        ->and(json_encode($entry->getAttributes()))->not->toContain('temporary-secret-2');
});

test('granting and revoking a role record the role and the member', function () {
    $teacher = roleTemplate(SystemRole::Teacher);

    app(GrantRole::class)->handle($this->admin, $this->organization, $this->member, $teacher);
    app(RevokeRole::class)->handle($this->admin, $this->organization, $this->member, $teacher);

    $granted = auditEntries($this->organization, AuditAction::MemberRoleGranted)->sole();
    $revoked = auditEntries($this->organization, AuditAction::MemberRoleRevoked)->sole();

    expect($granted->actor_public_id)->toBe($this->admin->public_id)
        ->and($granted->subject_public_id)->toBe($this->member->public_id)
        ->and($granted->changes)->toBe(['role' => ['from' => null, 'to' => 'teacher']])
        ->and($granted->metadata)->toBe(['role' => $teacher->public_id])
        ->and($revoked->changes)->toBe(['role' => ['from' => 'teacher', 'to' => null]])
        // Role changes are security events, never the retired single-role entry.
        ->and(auditEntries($this->organization, AuditAction::MemberRoleChanged))->toBeEmpty();
});

test('a refused role grant records nothing', function () {
    expect(fn () => app(GrantRole::class)->handle($this->admin, $this->organization, $this->owner, roleTemplate(SystemRole::Learner)))
        ->toThrow(AccessDenied::class);

    expect(auditEntries($this->organization))->toBeEmpty();
});

test('resetting a password records that it changed, not the password', function () {
    withinOrganization($this->organization, fn () => app(ResetUserPassword::class)->handle($this->admin, $this->organization, $this->member, 'temporary-secret-3'));

    $entry = auditEntries($this->organization, AuditAction::UserPasswordReset)->sole();

    expect($entry->subject_public_id)->toBe($this->member->public_id)
        ->and($entry->changes)->toBe(['password' => ['from' => 'changed', 'to' => 'changed']])
        ->and(json_encode($entry->getAttributes()))->not->toContain('temporary-secret-3');
});

test('a refused password reset records nothing', function () {
    expect(fn () => withinOrganization($this->organization, fn () => app(ResetUserPassword::class)->handle($this->admin, $this->organization, $this->owner, 'temporary-secret-4')))
        ->toThrow(AccessDenied::class);

    expect(auditEntries($this->organization))->toBeEmpty();
});

test('correcting a mobile number records the old and new number', function () {
    $previous = $this->member->mobile;

    withinOrganization($this->organization, fn () => app(CorrectUserMobile::class)->handle($this->admin, $this->organization, $this->member, MobileNumber::parse('01933333333', 'BD')));

    expect(auditEntries($this->organization, AuditAction::UserMobileCorrected)->sole()->changes)
        ->toBe(['mobile' => ['from' => $previous, 'to' => '+8801933333333']]);
});

test('removing a member records the roles they had', function () {
    withinOrganization($this->organization, fn () => app(RemoveMember::class)->handle($this->admin, $this->organization, $this->member));

    $entry = auditEntries($this->organization, AuditAction::MemberRemoved)->sole();

    expect($entry->actor_public_id)->toBe($this->admin->public_id)
        ->and($entry->subject_public_id)->toBe($this->member->public_id)
        ->and($entry->subject_label)->toBe($this->member->name)
        ->and($entry->changes)->toBe(['roles' => ['from' => ['learner'], 'to' => []]]);
});

test('removing the last owner or someone holding more is refused and recorded nowhere', function () {
    expect(fn () => withinOrganization($this->organization, fn () => app(RemoveMember::class)->handle($this->owner, $this->organization, $this->owner)))
        ->toThrow(AccessDenied::class, 'The organization needs an owner.');

    expect(fn () => withinOrganization($this->organization, fn () => app(RemoveMember::class)->handle($this->admin, $this->organization, $this->owner)))
        ->toThrow(AccessDenied::class, 'You cannot manage someone who holds permissions you do not have.');

    $otherAdmin = organizationUser($this->organization, SystemRole::Administrator);

    expect(fn () => withinOrganization($this->organization, fn () => app(RemoveMember::class)->handle($this->member, $this->organization, $otherAdmin)))
        ->toThrow(AccessDenied::class, 'You cannot manage someone who holds permissions you do not have.');

    expect(auditEntries($this->organization))->toBeEmpty();
});

test('the history of several actions verifies as intact', function () {
    app(RenameOrganization::class)->handle($this->admin, $this->organization, 'Renamed Academy');
    app(GrantRole::class)->handle($this->admin, $this->organization, $this->member, roleTemplate(SystemRole::Teacher));
    withinOrganization($this->organization, fn () => app(RemoveMember::class)->handle($this->owner, $this->organization, $this->member));

    expect(app(AuditVerifier::class)->verify(AuditChain::forOrganization($this->organization->id))->intact)->toBeTrue();
});

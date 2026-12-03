<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChain;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditKeyMissing;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use App\Support\Audit\AuditVerifier;
use App\Support\RequestId;
use App\Support\Tenancy\OrganizationMismatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\ExpectationFailedException;

/**
 * Recording audit entries (AUD-01, AUD-02, AUD-07).
 */
beforeEach(function () {
    $this->organization = Organization::factory()->create();
    $this->admin = User::factory()->create();
    $this->subject = User::factory()->create();
});

test('an entry records actor, action, subject, changes, reason and time', function () {
    $this->actingAs($this->admin);

    app(AuditLog::class)->record(
        $this->organization,
        AuditAction::MemberRoleChanged,
        AuditSubject::for($this->subject),
        AuditChanges::between(['role' => OrganizationRole::Member], ['role' => OrganizationRole::Admin]),
        reason: 'Runs the evening batch',
    );

    $entry = auditEntries($this->organization)->sole();

    expect($entry->action)->toBe('member.role_changed')
        ->and($entry->actor_type)->toBe('user')
        ->and($entry->actor_public_id)->toBe($this->admin->public_id)
        ->and($entry->actor_name)->toBe($this->admin->name)
        ->and($entry->subject_type)->toBe('user')
        ->and($entry->subject_public_id)->toBe($this->subject->public_id)
        ->and($entry->subject_label)->toBe($this->subject->name)
        ->and($entry->changes)->toBe(['role' => ['from' => 'member', 'to' => 'admin']])
        ->and($entry->reason)->toBe('Runs the evening batch')
        ->and($entry->organization_id)->toBe($this->organization->id)
        ->and($entry->occurred_at->timezoneName)->toBe('UTC')
        ->and($entry->sequence)->toBe(1)
        ->and($entry->previous_hash)->toBe(AuditChain::GENESIS)
        ->and(AuditChain::matches($entry))->toBeTrue();
});

test('without a signed-in person outside a request the actor is the system', function () {
    $entry = app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed);

    expect($entry->actor_type)->toBe('system')
        ->and($entry->actor_id)->toBeNull()
        ->and($entry->ip_address)->toBeNull();
});

test('an entry inside a committed transaction remains', function () {
    DB::transaction(function () {
        $this->organization->update(['name' => 'Renamed']);
        app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed, AuditSubject::for($this->organization));
    });

    expect(auditEntries($this->organization))->toHaveCount(1);
});

test('a rolled-back action leaves no entry and does not advance the chain', function () {
    try {
        DB::transaction(function () {
            $this->organization->update(['name' => 'Renamed']);
            app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed, AuditSubject::for($this->organization));

            throw new RuntimeException('Failed after writing.');
        });
    } catch (RuntimeException) {
    }

    expect(auditEntries($this->organization))->toBeEmpty()
        ->and($this->organization->fresh()->name)->not->toBe('Renamed');

    app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed);

    expect(auditEntries($this->organization)->sole()->sequence)->toBe(1);
});

test('two entries of one request share its request identifier', function () {
    RequestId::start('request-0000-shared');

    app(AuditLog::class)->record($this->organization, AuditAction::UserCreated, AuditSubject::for($this->subject));
    app(AuditLog::class)->record($this->organization, AuditAction::UserMobileCorrected, AuditSubject::for($this->subject));

    expect(auditEntries($this->organization)->pluck('request_id')->unique()->all())->toBe(['request-0000-shared']);
});

test('entries of one history are numbered and linked in order', function () {
    $log = app(AuditLog::class);

    foreach (range(1, 3) as $ignored) {
        $log->record($this->organization, AuditAction::OrganizationRenamed);
    }

    $entries = auditEntries($this->organization);

    expect($entries->pluck('sequence')->all())->toBe([1, 2, 3])
        ->and($entries[1]->previous_hash)->toBe($entries[0]->hash)
        ->and($entries[2]->previous_hash)->toBe($entries[1]->hash)
        ->and(app(AuditVerifier::class)->verify(AuditChain::forOrganization($this->organization->id))->intact)->toBeTrue();
});

test('each organization and the platform have their own chain', function () {
    $other = Organization::factory()->create();
    $log = app(AuditLog::class);

    $log->record($this->organization, AuditAction::OrganizationRenamed);
    $log->record($other, AuditAction::OrganizationRenamed);
    $log->recordPlatform(AuditAction::SignedOut, actor: $this->admin);

    expect(auditEntries($this->organization)->sole()->sequence)->toBe(1)
        ->and(auditEntries($other)->sole()->sequence)->toBe(1)
        ->and(platformAuditEntries()->sole()->sequence)->toBe(1);
});

test('recording refuses to run without a chain key', function () {
    config(['audit.keys' => []]);

    expect(fn () => app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed))
        ->toThrow(AuditKeyMissing::class, 'AUDIT_CHAIN_KEY');

    expect(auditEntries($this->organization))->toBeEmpty();
});

test('an organization entry cannot be written while another organization is selected', function () {
    $other = Organization::factory()->create();

    withinOrganization($other, fn () => app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed));
})->throws(OrganizationMismatch::class);

test('actions are written to the history they belong to', function () {
    expect(fn () => app(AuditLog::class)->record($this->organization, AuditAction::SignedIn))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(AuditLog::class)->recordPlatform(AuditAction::MemberRemoved))->toThrow(InvalidArgumentException::class);
});

test('no secret reaches an entry', function () {
    app(AuditLog::class)->record(
        $this->organization,
        AuditAction::UserPasswordReset,
        AuditSubject::for($this->subject),
        ['password' => ['from' => 'old-password', 'to' => 'new-password']],
        metadata: ['code' => '123456'],
    );

    $row = (array) DB::table('audit_logs')->sole();

    expect(json_encode($row))->not->toContain('old-password')->not->toContain('new-password')->not->toContain('123456');
});

test('security events are mirrored to the security log after commit', function () {
    $log = fakeSecurityLog();

    DB::transaction(function () use ($log) {
        app(AuditLog::class)->recordPlatform(AuditAction::TwoFactorDisabled, actor: $this->admin);

        expect($log->getRecords())->toBeEmpty();
    });

    expect($log->getRecords())->toHaveCount(1)
        ->and($log->getRecords()[0]->message)->toBe('security.two_factor_disabled')
        ->and($log->getRecords()[0]->context['actor'])->toBe($this->admin->public_id);
});

test('a rolled-back security event is not logged', function () {
    $log = fakeSecurityLog();

    try {
        DB::transaction(function () {
            app(AuditLog::class)->recordPlatform(AuditAction::PasswordChanged, actor: $this->admin);

            throw new RuntimeException('rolled back');
        });
    } catch (RuntimeException) {
    }

    expect($log->getRecords())->toBeEmpty();
});

test('ordinary organization actions are not written to the security log', function () {
    $log = fakeSecurityLog();

    app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed);

    expect($log->getRecords())->toBeEmpty();
});

test('the secret scan run after each audit test finds a stored secret', function () {
    $row = [
        'public_id' => (string) Str::ulid(), 'sequence' => 999, 'action' => 'auth.signed_out', 'actor_type' => 'system',
        'metadata' => json_encode(['token' => 'leaked-value']), 'occurred_at' => now(), 'key_version' => 1,
        'previous_hash' => AuditChain::GENESIS, 'hash' => AuditChain::GENESIS,
    ];
    DB::table('platform_audit_logs')->insert($row);

    expect(fn () => assertNoSecretsInAuditEntries())->toThrow(ExpectationFailedException::class, 'metadata.token');

    // Remove the probe so the scan after this test passes.
    DB::statement('SET @lms_audit_retention = 1');
    DB::table('platform_audit_logs')->where('public_id', $row['public_id'])->delete();
    DB::statement('SET @lms_audit_retention = NULL');
});

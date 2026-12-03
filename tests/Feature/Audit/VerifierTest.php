<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Models\Organization;
use App\Support\Audit\AuditChain;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditVerifier;
use App\Support\Audit\ChainReport;
use Illuminate\Support\Facades\DB;

/**
 * Tamper evidence (AUD-07).
 */
beforeEach(function () {
    $this->organization = Organization::factory()->create();
    $this->chain = AuditChain::forOrganization($this->organization->id);

    foreach (range(1, 4) as $ignored) {
        app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed, metadata: ['note' => 'original']);
    }

    $this->entries = auditEntries($this->organization)->all();
    $this->head = DB::table('audit_chain_heads')->where('chain', $this->chain)->first();
});

function checkChain(object $test, array $entries): ChainReport
{
    return AuditVerifier::check($test->chain, $entries, (int) $test->head->sequence, $test->head->hash);
}

test('an untouched history is intact', function () {
    $report = checkChain($this, $this->entries);

    expect($report->intact)->toBeTrue()
        ->and($report->entries)->toBe(4)
        ->and($report->headSequence)->toBe(4);
});

test('an altered entry is the first broken link', function () {
    $this->entries[1]->setRawAttributes([...$this->entries[1]->getAttributes(), 'metadata' => '{"note":"altered"}']);

    $report = checkChain($this, $this->entries);

    expect($report->intact)->toBeFalse()
        ->and($report->brokenAt)->toBe(2)
        ->and($report->problem)->toContain('does not match its hash');
});

test('a removed entry in the middle is reported as a gap', function () {
    unset($this->entries[2]);

    $report = checkChain($this, array_values($this->entries));

    expect($report->intact)->toBeFalse()
        ->and($report->brokenAt)->toBe(3)
        ->and($report->problem)->toContain('jumps from 2 to 4');
});

test('removed entries at the end are reported against the chain head', function () {
    array_pop($this->entries);

    $report = checkChain($this, $this->entries);

    expect($report->intact)->toBeFalse()
        ->and($report->brokenAt)->toBe(4)
        ->and($report->problem)->toContain('last recorded link is entry 4');
});

test('a history whose oldest entries were removed by retention still verifies', function () {
    $report = checkChain($this, array_slice($this->entries, 2));

    expect($report->intact)->toBeTrue()
        ->and($report->entries)->toBe(2);
});

test('an entry altered in the database is found by the verifier', function () {
    $row = (array) DB::table('audit_logs')->where('organization_id', $this->organization->id)->where('sequence', 3)->sole();

    // A database administrator removes the row and puts back an altered copy.
    DB::statement('SET @lms_audit_retention = 1');

    try {
        DB::table('audit_logs')->where('id', $row['id'])->delete();
    } finally {
        DB::statement('SET @lms_audit_retention = NULL');
    }

    DB::table('audit_logs')->insert([...$row, 'metadata' => '{"note":"altered"}']);

    $report = app(AuditVerifier::class)->verify($this->chain);

    expect($report->intact)->toBeFalse()
        ->and($report->brokenAt)->toBe(3);
});

test('verifyAll checks the platform and every organization', function () {
    app(AuditLog::class)->recordPlatform(AuditAction::SignedOut);

    $chains = collect(app(AuditVerifier::class)->verifyAll())->keyBy('chain');

    expect($chains->keys()->all())->toContain('platform', $this->chain)
        ->and($chains->every(fn ($report) => $report->intact))->toBeTrue();
});

test('a rotated key still verifies entries written with the old one', function () {
    config([
        'audit.keys' => [1 => config('audit.keys')[1], 2 => 'second-key-not-secret'],
        'audit.key_version' => 2,
    ]);

    app(AuditLog::class)->record($this->organization, AuditAction::OrganizationRenamed);

    $entries = auditEntries($this->organization);

    expect($entries->last()->key_version)->toBe(2)
        ->and($entries->first()->key_version)->toBe(1)
        ->and(app(AuditVerifier::class)->verify($this->chain)->intact)->toBeTrue();
});

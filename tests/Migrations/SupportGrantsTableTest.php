<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

/*
 * Support grants belong to their organization (PRV-16, TEN-01).
 */

const SUPPORT_GRANTS_MIGRATION = 'database/migrations/2026_12_06_000300_create_support_grants_table.php';

beforeEach(fn () => $this->artisan('migrate:fresh'));

it('creates an organization-owned table with a public identifier', function () {
    expect(Schema::hasColumns('support_grants', [
        'public_id', 'organization_id', 'requested_by', 'reason', 'duration_hours', 'requested_at', 'status',
        'decided_by', 'decided_at', 'decision_note', 'starts_at', 'ends_at', 'ended_at', 'ended_by', 'end_reason',
    ]))->toBeTrue();

    $indexes = collect(Schema::getIndexes('support_grants'));

    expect($indexes->first(fn (array $index) => $index['unique'] && $index['columns'] === ['public_id']))->not->toBeNull()
        ->and($indexes->first(fn (array $index) => $index['unique'] && $index['columns'] === ['organization_id', 'id']))->not->toBeNull();
});

it('rolls back cleanly', function () {
    $this->artisan('migrate:rollback', ['--path' => SUPPORT_GRANTS_MIGRATION])->assertSuccessful();

    expect(Schema::hasTable('support_grants'))->toBeFalse();

    $this->artisan('migrate', ['--path' => SUPPORT_GRANTS_MIGRATION])->assertSuccessful();

    expect(Schema::hasTable('support_grants'))->toBeTrue();
});

<?php

declare(strict_types=1);

use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Stored file records (RES-08): kept apart from the bytes, organization-owned,
 * with the composite key consumers reference (TEN-06).
 */

const MEDIA_FILES_MIGRATION = 'database/migrations/2026_12_05_000100_create_media_files_table.php';
const ORGANIZATION_LOGO_MIGRATION = 'database/migrations/2026_12_05_000200_add_logo_to_organizations.php';

beforeEach(fn () => $this->artisan('migrate:fresh'));

function insertMediaFile(int $organizationId, string $path): int
{
    return DB::table('media_files')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'organization_id' => $organizationId,
        'purpose' => 'organization_logo',
        'disk' => 'files',
        'path' => $path,
        'original_name' => 'logo.png',
        'extension' => 'png',
        'mime_type' => 'image/png',
        'size' => 10,
        'checksum' => str_repeat('a', 64),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('creates the record table with its keys and a pending default', function () {
    $organization = Organization::factory()->create();
    $id = insertMediaFile($organization->id, 'organizations/x/logos/a.png');

    expect(DB::table('media_files')->where('id', $id)->value('scan_state'))->toBe('pending')
        ->and(collect(Schema::getIndexes('media_files'))->pluck('columns')->all())
        ->toContain(['organization_id', 'id'], ['scan_state', 'created_at'], ['path']);
});

it('refuses two records for the same stored path', function () {
    $organization = Organization::factory()->create();
    insertMediaFile($organization->id, 'organizations/x/logos/a.png');

    expect(fn () => insertMediaFile($organization->id, 'organizations/x/logos/a.png'))->toThrow(QueryException::class);
});

it('rolls back and migrates again', function () {
    $this->artisan('migrate:rollback', ['--path' => ORGANIZATION_LOGO_MIGRATION])->assertSuccessful();
    $this->artisan('migrate:rollback', ['--path' => MEDIA_FILES_MIGRATION])->assertSuccessful();

    expect(Schema::hasTable('media_files'))->toBeFalse()
        ->and(Schema::hasColumn('organizations', 'logo_media_file_id'))->toBeFalse();

    $this->artisan('migrate')->assertSuccessful();

    expect(Schema::hasTable('media_files'))->toBeTrue()
        ->and(Schema::hasColumn('organizations', 'logo_media_file_id'))->toBeTrue();
});

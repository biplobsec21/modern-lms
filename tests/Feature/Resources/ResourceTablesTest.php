<?php

declare(strict_types=1);

/*
 * The library's tables (openspec: resource-library, "Resources stay within
 * their organization") and what taking them away leaves behind.
 */

use App\Domain\Files\FilePurpose;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\ResourceVersion;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('hands the library\'s files to the cleanup when the tables are rolled back', function () {
    $organization = Organization::factory()->create();
    $resourceFile = MediaFile::factory()->attached()->create(['organization_id' => $organization->id, 'purpose' => FilePurpose::Resource]);
    $logo = MediaFile::factory()->attached()->create(['organization_id' => $organization->id, 'purpose' => FilePurpose::OrganizationLogo]);
    LibraryResource::factory()->withFile($resourceFile)->create(['organization_id' => $organization->id]);

    $migration = require database_path('migrations/2026_12_24_000100_create_resource_tables.php');
    $migration->releaseFiles();

    expect(DB::table('media_files')->where('id', $resourceFile->id)->value('attached_at'))->toBeNull()
        ->and(DB::table('media_files')->where('id', $logo->id)->value('attached_at'))->not->toBeNull();
});

it('refuses, in the database, a version or a file of another organization', function () {
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();
    $resource = LibraryResource::factory()->create(['organization_id' => $a->id]);
    $theirFile = MediaFile::factory()->attached()->create(['organization_id' => $b->id, 'purpose' => FilePurpose::Resource]);

    $version = fn (array $values) => fn () => DB::table('resource_versions')->insert([
        'organization_id' => $a->id, 'resource_id' => $resource->id, 'number' => 2, 'created_at' => now(), 'updated_at' => now(), ...$values,
    ]);

    // A version of B's organization under A's resource, and A's version pointing at B's file.
    expect($version(['organization_id' => $b->id]))->toThrow(QueryException::class)
        ->and($version(['media_file_id' => $theirFile->id]))->toThrow(QueryException::class);

    // A resource pointing at a version of another organization's resource.
    $theirs = LibraryResource::factory()->create(['organization_id' => $b->id]);

    expect(fn () => DB::table('resources')->where('id', $resource->id)->update(['current_version_id' => $theirs->current_version_id]))
        ->toThrow(QueryException::class);
});

it('numbers the versions of a resource once each', function () {
    $resource = LibraryResource::factory()->create();

    expect(fn () => ResourceVersion::factory()->create(['organization_id' => $resource->organization_id, 'resource_id' => $resource->id, 'number' => 1]))
        ->toThrow(QueryException::class);
});

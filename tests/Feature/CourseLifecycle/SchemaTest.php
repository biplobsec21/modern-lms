<?php

declare(strict_types=1);

/*
 * The version tables keep a version inside its course and organization,
 * and a version lesson inside its version (TEN-06, CRS-09; openspec:
 * course-versions, "A version is made at each publication", "Versions stay
 * within their organization").
 */

use App\Models\Course;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->organization = Organization::factory()->create();
    $this->course = Course::factory()->create(['organization_id' => $this->organization->id]);
    $this->publisher = User::factory()->create();
});

/**
 * @param  array<string, mixed>  $values
 */
function insertVersion(Course $course, User $publisher, array $values = []): int
{
    return (int) DB::table('course_versions')->insertGetId([
        'public_id' => (string) Str::ulid(), 'organization_id' => $course->organization_id, 'course_id' => $course->id,
        'number' => 1, 'published_by' => $publisher->id, 'published_at' => now(), 'title' => 'Probe', 'code' => 'P-1',
        'language' => 'en', 'outcomes' => '[]', 'content_hash' => str_repeat('a', 64), 'created_at' => now(), 'updated_at' => now(),
        ...$values,
    ]);
}

function insertVersionModule(int $organizationId, int $versionId, string $key = '01JABCDEFGHJKMNPQRSTVWXYZ0'): int
{
    return (int) DB::table('course_version_modules')->insertGetId([
        'organization_id' => $organizationId, 'course_version_id' => $versionId, 'module_key' => $key,
        'position' => 1, 'title' => 'Probe', 'created_at' => now(), 'updated_at' => now(),
    ]);
}

/**
 * @param  array<string, mixed>  $values
 */
function insertVersionLesson(array $values): bool
{
    return DB::table('course_version_lessons')->insert([
        'public_id' => (string) Str::ulid(), 'lesson_key' => (string) Str::ulid(), 'position' => 1, 'title' => 'Probe',
        'type' => 'text', 'created_at' => now(), 'updated_at' => now(), ...$values,
    ]);
}

it('refuses a second version of a course with the same number', function () {
    insertVersion($this->course, $this->publisher);

    expect(fn () => insertVersion($this->course, $this->publisher))->toThrow(QueryException::class);

    // Another course may have its own version 1.
    $other = Course::factory()->create(['organization_id' => $this->organization->id]);
    expect(insertVersion($other, $this->publisher))->toBeGreaterThan(0);
});

it('refuses a version that points at a course of another organization', function () {
    $foreign = Course::factory()->create(['organization_id' => Organization::factory()->create()->id]);

    expect(fn () => insertVersion($this->course, $this->publisher, ['course_id' => $foreign->id]))->toThrow(QueryException::class);
});

it('refuses a version lesson whose module is in another version', function () {
    $first = insertVersion($this->course, $this->publisher);
    $second = insertVersion($this->course, $this->publisher, ['number' => 2]);
    $moduleOfFirst = insertVersionModule($this->organization->id, $first);
    $scope = ['organization_id' => $this->organization->id];

    expect(insertVersionLesson([...$scope, 'course_version_id' => $first, 'course_version_module_id' => $moduleOfFirst]))->toBeTrue()
        ->and(fn () => insertVersionLesson([...$scope, 'course_version_id' => $second, 'course_version_module_id' => $moduleOfFirst]))
        ->toThrow(QueryException::class);
});

it('refuses a version lesson or image of another organization', function () {
    $version = insertVersion($this->course, $this->publisher);
    $module = insertVersionModule($this->organization->id, $version);
    $other = Organization::factory()->create();
    $file = MediaFile::factory()->clean()->create(['organization_id' => $other->id]);

    expect(fn () => insertVersionLesson(['organization_id' => $other->id, 'course_version_id' => $version, 'course_version_module_id' => $module]))
        ->toThrow(QueryException::class)
        ->and(fn () => DB::table('course_version_images')->insert([
            'organization_id' => $this->organization->id, 'course_version_id' => $version, 'media_file_id' => $file->id,
            'created_at' => now(), 'updated_at' => now(),
        ]))->toThrow(QueryException::class);
});

it('refuses the same lesson key twice in one version', function () {
    $version = insertVersion($this->course, $this->publisher);
    $module = insertVersionModule($this->organization->id, $version);
    $row = ['organization_id' => $this->organization->id, 'course_version_id' => $version, 'course_version_module_id' => $module, 'lesson_key' => '01JABCDEFGHJKMNPQRSTVWXYZ9'];

    insertVersionLesson($row);

    expect(fn () => insertVersionLesson($row))->toThrow(QueryException::class);
});

it('refuses to delete a course that has a version, in the database itself', function () {
    insertVersion($this->course, $this->publisher);

    expect(fn () => DB::table('courses')->where('id', $this->course->id)->delete())->toThrow(QueryException::class);
});

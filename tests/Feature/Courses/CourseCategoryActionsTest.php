<?php

declare(strict_types=1);

/*
 * Course categories (CRS-02; openspec: courses, "Categories"; audit-log,
 * "Curriculum changes are audited").
 */

use App\Actions\Courses\CreateCourseCategory;
use App\Actions\Courses\DeleteCourseCategory;
use App\Actions\Courses\RenameCourseCategory;
use App\Domain\Courses\CategoryNameTaken;
use App\Enums\AuditAction;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Organization;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    ['organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher] = curriculumOrganization();
});

function createCategory(string $name, ?Organization $organization = null): CourseCategory
{
    $organization ??= test()->organization;

    return withinOrganization($organization, fn () => app(CreateCourseCategory::class)->handle(test()->manager, $organization, $name));
}

it('creates a category and records it', function () {
    $category = createCategory('  Construction ');

    expect($category->name)->toBe('Construction')
        ->and(auditEntries($this->organization, AuditAction::CourseCategoryCreated)->sole()->subject_label)->toBe('Construction');
});

it('refuses a name the organization already uses, ignoring case', function () {
    createCategory('Construction');

    expect(fn () => createCategory('construction'))->toThrow(CategoryNameTaken::class);
});

it('accepts the same name in another organization', function () {
    createCategory('Construction');

    expect(createCategory('Construction', Organization::factory()->create())->name)->toBe('Construction');
});

it('renames a category, and records nothing for the same name again', function () {
    $category = createCategory('Construction');
    createCategory('Hospitality');

    $rename = fn (string $name) => withinOrganization($this->organization, fn () => app(RenameCourseCategory::class)->handle($this->manager, $this->organization, $category, $name));

    expect($rename('Building trades')->name)->toBe('Building trades');
    $rename('Building trades');

    expect(auditEntries($this->organization, AuditAction::CourseCategoryRenamed)->sole()->changes)
        ->toBe(['name' => ['from' => 'Construction', 'to' => 'Building trades']]);

    expect(fn () => $rename('hospitality'))->toThrow(CategoryNameTaken::class);
});

it('deletes a category and leaves its courses without one', function () {
    $category = createCategory('Construction');
    $one = createCourse($this->teacher, $this->organization, ['category' => $category->public_id]);
    $two = createCourse($this->teacher, $this->organization, ['code' => 'WLD-102', 'category' => $category->public_id]);

    withinOrganization($this->organization, fn () => app(DeleteCourseCategory::class)->handle($this->manager, $this->organization, $category));

    expect(withinOrganization($this->organization, fn () => [
        CourseCategory::query()->count(),
        Course::query()->whereKey([$one->id, $two->id])->pluck('course_category_id')->all(),
    ]))->toBe([0, [null, null]]);

    $entry = auditEntries($this->organization, AuditAction::CourseCategoryDeleted)->sole();

    expect($entry->actor_id)->toBe($this->manager->id)
        ->and($entry->subject_label)->toBe('Construction')
        ->and($entry->metadata)->toBe(['courses' => 2]);
});

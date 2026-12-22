<?php

declare(strict_types=1);

/*
 * The categories page (CRS-02; openspec: courses, "Categories").
 */

use App\Models\CourseCategory;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();

    ['organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher] = curriculumOrganization();
    $this->index = route('organization.course-categories.index', ['organization' => $this->organization]);
});

function categoryNames(): array
{
    return withinOrganization(test()->organization, fn () => CourseCategory::query()->orderBy('name')->pluck('name')->all());
}

it('lists the categories with their number of courses', function () {
    $category = CourseCategory::factory()->create(['organization_id' => $this->organization->id, 'name' => 'Construction']);
    CourseCategory::factory()->create(['organization_id' => $this->organization->id, 'name' => 'Hospitality']);
    createCourse($this->teacher, $this->organization, ['category' => $category->public_id]);

    $this->actingAs($this->manager)->get($this->index)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/categories')
            ->where('categories.0', ['id' => $category->public_id, 'name' => 'Construction', 'courses' => 1])
            ->where('categories.1.courses', 0)
            ->has('categories', 2));
});

it('creates, renames and deletes a category', function () {
    $this->actingAs($this->manager)->post($this->index, ['name' => ' Construction '])
        ->assertRedirect($this->index)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Category created.']);

    $category = withinOrganization($this->organization, fn () => CourseCategory::query()->sole());
    $url = route('organization.course-categories.update', ['organization' => $this->organization, 'category' => $category]);

    $this->actingAs($this->manager)->put($url, ['name' => 'Building trades'])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Category renamed.']);

    expect(categoryNames())->toBe(['Building trades']);

    $this->actingAs($this->manager)->delete($url)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Category deleted.']);

    expect(categoryNames())->toBe([]);
});

it('puts a duplicate or missing name on the field', function (string $name) {
    CourseCategory::factory()->create(['organization_id' => $this->organization->id, 'name' => 'Construction']);

    $this->actingAs($this->manager)->from($this->index)->post($this->index, ['name' => $name])->assertSessionHasErrors('name');

    expect(categoryNames())->toBe(['Construction']);
})->with(['construction', '']);

it('refuses a teacher on the page and on every change', function () {
    $category = CourseCategory::factory()->create(['organization_id' => $this->organization->id, 'name' => 'Construction']);
    $url = route('organization.course-categories.update', ['organization' => $this->organization, 'category' => $category]);

    $this->actingAs($this->teacher)->get($this->index)->assertForbidden();
    $this->actingAs($this->teacher)->post($this->index, ['name' => 'Mine'])->assertForbidden();
    $this->actingAs($this->teacher)->put($url, ['name' => 'Mine'])->assertForbidden();
    $this->actingAs($this->teacher)->delete($url)->assertForbidden();

    expect(categoryNames())->toBe(['Construction']);
});

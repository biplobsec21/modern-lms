<?php

declare(strict_types=1);

/*
 * The builder page, modules and reordering over HTTP (CRS-04; openspec:
 * course-outline).
 */

use App\Enums\LessonType;
use App\Enums\SystemRole;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Organization;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();

    [
        'organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    // The teacher owns it; the colleague instructs it.
    $this->course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
    $this->basics = addModule($this->teacher, $this->organization, $this->course, 'Basics', 'Where everyone starts.');
    $this->practice = addModule($this->teacher, $this->organization, $this->course, 'Practice');
    $this->rules = addLesson($this->teacher, $this->organization, $this->course, $this->basics, ['title' => 'Workshop rules', 'estimatedMinutes' => 20]);
    $this->quiz = addLesson($this->teacher, $this->organization, $this->course, $this->basics, ['title' => 'Safety quiz', 'type' => LessonType::Quiz, 'estimatedMinutes' => 30]);
});

function outlineUrl(Organization $organization, Course $course, string $name = 'outline.edit', array $extra = []): string
{
    return route("organization.courses.{$name}", ['organization' => $organization, 'course' => $course, ...$extra]);
}

/**
 * @param  list<array{0: CourseModule, 1: list<object>}>  $order
 * @return array{order: list<array{module: string, lessons: list<string>}>}
 */
function orderPayload(array $order): array
{
    return ['order' => array_map(fn (array $entry): array => [
        'module' => $entry[0]->public_id,
        'lessons' => array_map(fn (object $lesson): string => $lesson->public_id, $entry[1]),
    ], $order)];
}

describe('viewing', function () {
    it('shows the outline with its totals on the course page', function () {
        addLesson($this->teacher, $this->organization, $this->course, $this->practice, ['title' => 'Bench work', 'estimatedMinutes' => 40]);
        addLesson($this->teacher, $this->organization, $this->course, $this->practice, ['title' => 'Free practice']);

        $this->actingAs($this->assessor)
            ->get(route('organization.courses.show', ['organization' => $this->organization, 'course' => $this->course]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('outline.lessonCount', 4)
                ->where('outline.totalMinutes', 90)
                ->has('outline.modules', 2)
                ->where('outline.modules.0', fn ($module) => collect($module)->except('changedAt')->all() == [
                    'id' => $this->basics->public_id, 'title' => 'Basics', 'summary' => 'Where everyone starts.', 'lockVersion' => 1,
                    'lessons' => [
                        ['id' => $this->rules->public_id, 'title' => 'Workshop rules', 'type' => ['value' => 'text', 'label' => 'Text'], 'estimatedMinutes' => 20],
                        ['id' => $this->quiz->public_id, 'title' => 'Safety quiz', 'type' => ['value' => 'quiz', 'label' => 'Quiz'], 'estimatedMinutes' => 30],
                    ],
                ])
                ->where('outline.modules.1.lessons.1.estimatedMinutes', null)
                ->where('can.update', false));
    });

    it('opens the builder for whoever may edit the course', function (string $who) {
        $this->actingAs($this->{$who})
            ->get(outlineUrl($this->organization, $this->course))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('courses/outline')
                ->where('course', ['id' => $this->course->public_id, 'code' => 'WLD-101', 'title' => 'Welding Basics'])
                ->has('outline.modules', 2)
                ->where('limits', ['modules' => 50, 'lessonsPerModule' => 100, 'objectives' => 5, 'objectiveLength' => 300])
                ->has('outline', 3));
    })->with(['teacher', 'colleague', 'manager']);

    it('refuses the builder to an assessor and a learner', function (string $who) {
        $this->actingAs($this->{$who})->get(outlineUrl($this->organization, $this->course))->assertForbidden();
    })->with(['assessor', 'learner']);
});

describe('modules', function () {
    it('adds, renames and deletes a module', function () {
        $this->actingAs($this->colleague)
            ->post(outlineUrl($this->organization, $this->course, 'modules.store'), ['title' => 'Getting started', 'summary' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(outlineUrl($this->organization, $this->course))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Module created.']);

        expect(array_keys(outlineOf($this->organization, $this->course)))->toBe(['Basics', 'Practice', 'Getting started']);

        $this->actingAs($this->teacher)
            ->put(outlineUrl($this->organization, $this->course, 'modules.update', ['module' => $this->practice]), ['title' => 'Hands on', 'lock_version' => 1])
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Module updated.']);

        $this->actingAs($this->teacher)
            ->delete(outlineUrl($this->organization, $this->course, 'modules.destroy', ['module' => $this->basics]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Module deleted.']);

        expect(outlineOf($this->organization, $this->course))->toBe(['Hands on' => [], 'Getting started' => []]);
    });

    it('needs a title', function () {
        $this->actingAs($this->teacher)
            ->from(outlineUrl($this->organization, $this->course))
            ->post(outlineUrl($this->organization, $this->course, 'modules.store'), ['title' => ''])
            ->assertSessionHasErrors('title');

        expect(outlineOf($this->organization, $this->course))->toHaveCount(2);
    });

    it('sends a fifty-first module back with the message', function () {
        CourseModule::factory()->count(48)->create(['course_id' => $this->course->id]);

        $this->actingAs($this->teacher)
            ->from(outlineUrl($this->organization, $this->course))
            ->post(outlineUrl($this->organization, $this->course, 'modules.store'), ['title' => 'One too many'])
            ->assertRedirect(outlineUrl($this->organization, $this->course))
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'A course can have at most 50 modules.']);
    });
});

describe('reordering', function () {
    it('saves a lesson moved to another module and a new module order', function () {
        $this->actingAs($this->colleague)
            ->put(outlineUrl($this->organization, $this->course, 'outline.update'), orderPayload([[$this->practice, [$this->quiz]], [$this->basics, [$this->rules]]]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(outlineUrl($this->organization, $this->course))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Order saved.']);

        expect(outlineOf($this->organization, $this->course))->toBe(['Practice' => ['Safety quiz'], 'Basics' => ['Workshop rules']]);
    });

    it('sends a stale order back with the reload message and changes nothing', function () {
        $payload = orderPayload([[$this->basics, [$this->quiz, $this->rules]], [$this->practice, []]]);

        // Someone else deletes a lesson first.
        $this->actingAs($this->teacher)->delete(outlineUrl($this->organization, $this->course, 'lessons.destroy', ['lesson' => $this->quiz]));

        $this->actingAs($this->colleague)
            ->from(outlineUrl($this->organization, $this->course))
            ->put(outlineUrl($this->organization, $this->course, 'outline.update'), $payload)
            ->assertRedirect(outlineUrl($this->organization, $this->course))
            ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'The outline has changed since you opened it. Reload the page and try again.']);

        expect(outlineOf($this->organization, $this->course))->toBe(['Basics' => ['Workshop rules'], 'Practice' => []]);
    });

    it('refuses a badly shaped order', function () {
        $this->actingAs($this->teacher)
            ->from(outlineUrl($this->organization, $this->course))
            ->put(outlineUrl($this->organization, $this->course, 'outline.update'), ['order' => [['lessons' => 'x']]])
            ->assertSessionHasErrors(['order.0.module', 'order.0.lessons']);
    });
});

describe('refusals', function () {
    it('refuses a teacher who neither owns nor instructs the course, on every write', function () {
        $stranger = organizationUser($this->organization, SystemRole::Teacher);
        $before = outlineOf($this->organization, $this->course);

        $this->actingAs($stranger)->post(outlineUrl($this->organization, $this->course, 'modules.store'), ['title' => 'Mine'])->assertForbidden();
        $this->actingAs($stranger)->put(outlineUrl($this->organization, $this->course, 'modules.update', ['module' => $this->basics]), ['title' => 'Mine', 'lock_version' => 1])->assertForbidden();
        $this->actingAs($stranger)->delete(outlineUrl($this->organization, $this->course, 'modules.destroy', ['module' => $this->basics]))->assertForbidden();
        $this->actingAs($stranger)->put(outlineUrl($this->organization, $this->course, 'outline.update'), orderPayload([[$this->practice, []], [$this->basics, [$this->rules, $this->quiz]]]))->assertForbidden();
        $this->actingAs($stranger)->put(outlineUrl($this->organization, $this->course, 'lessons.update', ['lesson' => $this->rules]), ['title' => 'Mine', 'type' => 'text', 'lock_version' => 1])->assertForbidden();
        $this->actingAs($stranger)->delete(outlineUrl($this->organization, $this->course, 'lessons.destroy', ['lesson' => $this->rules]))->assertForbidden();
        $this->actingAs($stranger)->get(outlineUrl($this->organization, $this->course))->assertForbidden();

        expect(outlineOf($this->organization, $this->course))->toBe($before);
    });

    it('answers not found for a module or lesson of another course under this course\'s address', function () {
        $other = createCourse($this->teacher, $this->organization, ['code' => 'WLD-102']);
        $theirModule = addModule($this->teacher, $this->organization, $other, 'Theirs');
        $theirLesson = addLesson($this->teacher, $this->organization, $other, $theirModule, ['title' => 'Their lesson']);

        $this->actingAs($this->teacher)->get(outlineUrl($this->organization, $this->course, 'lessons.show', ['lesson' => $theirLesson]))->assertNotFound();
        $this->actingAs($this->teacher)->get(outlineUrl($this->organization, $this->course, 'lessons.edit', ['lesson' => $theirLesson]))->assertNotFound();
        $this->actingAs($this->teacher)->put(outlineUrl($this->organization, $this->course, 'lessons.update', ['lesson' => $theirLesson]), ['lock_version' => 1, 'title' => 'Taken over', 'type' => 'text'])->assertNotFound();
        $this->actingAs($this->teacher)->delete(outlineUrl($this->organization, $this->course, 'lessons.destroy', ['lesson' => $theirLesson]))->assertNotFound();
        $this->actingAs($this->teacher)->put(outlineUrl($this->organization, $this->course, 'modules.update', ['module' => $theirModule]), ['title' => 'Taken over', 'lock_version' => 1])->assertNotFound();
        $this->actingAs($this->teacher)->delete(outlineUrl($this->organization, $this->course, 'modules.destroy', ['module' => $theirModule]))->assertNotFound();
        $this->actingAs($this->teacher)->post(outlineUrl($this->organization, $this->course, 'lessons.store', ['module' => $theirModule]), ['title' => 'Planted', 'type' => 'text'])->assertNotFound();

        expect(outlineOf($this->organization, $other))->toBe(['Theirs' => ['Their lesson']]);
    });
});

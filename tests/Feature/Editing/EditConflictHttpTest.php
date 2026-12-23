<?php

declare(strict_types=1);

/*
 * Edit conflicts over HTTP (openspec: edit-conflicts, "A save based on an
 * out-of-date copy is refused", "What the person is told", "The person
 * chooses what happens next", "Conflicts never weaken other checks").
 */

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../CourseLifecycle/Support.php';

const CONFLICT = 'Someone else changed this while you were editing. Nothing was saved.';
const OUT_OF_DATE = 'This form is out of date. Reload the page and try again.';

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 09:00:00');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher, 'colleague' => $this->colleague,
        'manager' => $this->manager, 'assessor' => $this->assessor,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
    $this->module = withinOrganization($this->organization, fn () => $this->course->modules()->firstOrFail());
    $this->lesson = lessonOf($this->course, 'Workshop rules');
});

afterEach(fn () => Carbon::setTestNow());

function editUrl(string $name, array $extra = []): string
{
    return route("organization.courses.{$name}", ['organization' => test()->organization, 'course' => test()->course, ...$extra]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function lessonEdit(array $overrides = []): array
{
    return ['title' => 'Workshop rules', 'type' => 'text', 'objectives' => [], 'body' => json_encode(richText('Mine.')), 'lock_version' => 1, ...$overrides];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function courseEdit(array $overrides = []): array
{
    return [
        'title' => 'Welding Basics', 'code' => 'WLD-101', 'description' => 'Safe arc welding for beginners.', 'language' => 'en',
        'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']], 'tags' => [], 'prerequisites' => [], 'owner' => '',
        'instructors' => [test()->colleague->public_id], 'lock_version' => 1, ...$overrides,
    ];
}

it('refuses an edit that leaves the counter out', function (Closure $request) {
    $request()->assertSessionHasErrors(['lock_version' => OUT_OF_DATE]);

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('Wear goggles.'))
        ->and(freshCourse($this->course)->title)->toBe('Welding Basics')
        ->and(DB::table('course_modules')->where('id', $this->module->id)->value('title'))->toBe('Basics');
})->with([
    'lesson' => [fn () => test()->actingAs(test()->teacher)->put(editUrl('lessons.update', ['lesson' => test()->lesson]), lessonEdit(['lock_version' => null]))],
    'module' => [fn () => test()->actingAs(test()->teacher)->put(editUrl('modules.update', ['module' => test()->module]), ['title' => 'Renamed'])],
    'course' => [fn () => test()->actingAs(test()->manager)->put(editUrl('update'), courseEdit(['title' => 'Renamed', 'lock_version' => '']))],
    'not a number' => [fn () => test()->actingAs(test()->teacher)->put(editUrl('lessons.update', ['lesson' => test()->lesson]), lessonEdit(['lock_version' => 'abc']))],
]);

it('does not ask for a counter when a record is created', function () {
    $this->actingAs($this->teacher)
        ->post(editUrl('lessons.store', ['module' => $this->module]), ['title' => 'New lesson', 'type' => 'text', 'objectives' => []])
        ->assertSessionHasNoErrors();
    $this->post(editUrl('modules.store'), ['title' => 'New module'])->assertSessionHasNoErrors();
});

it('sends a stale lesson save back with the conflict, and tells the page who changed it and when', function () {
    $this->actingAs($this->colleague)
        ->put(editUrl('lessons.update', ['lesson' => $this->lesson]), lessonEdit(['body' => json_encode(richText('The colleague was first.'))]))
        ->assertSessionHasNoErrors();

    Carbon::setTestNow('2027-03-01 09:02:00');

    $this->actingAs($this->teacher)
        ->from(editUrl('lessons.edit', ['lesson' => $this->lesson]))
        ->put(editUrl('lessons.update', ['lesson' => $this->lesson]), lessonEdit())
        ->assertRedirect(editUrl('lessons.edit', ['lesson' => $this->lesson]))
        ->assertSessionHasErrors(['lock_version' => CONFLICT]);

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('The colleague was first.'));

    // The page the teacher is sent back to holds the latest facts.
    $this->get(editUrl('lessons.edit', ['lesson' => $this->lesson]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('lesson.lockVersion', 2)
            ->where('lesson.lastChange', ['by' => 'Colin Colleague', 'at' => '2027-03-01T09:00:00+00:00'])
            ->where('lesson.body', richText('The colleague was first.')));
});

it('saves over with the counter the person was told about, and refuses again when the record changed once more', function () {
    $save = fn ($as, string $text, int $counter) => $this->actingAs($as)
        ->put(editUrl('lessons.update', ['lesson' => $this->lesson]), lessonEdit(['body' => json_encode(richText($text)), 'lock_version' => $counter]));

    $save($this->colleague, 'Colleague.', 1)->assertSessionHasNoErrors();
    $save($this->teacher, 'Teacher.', 1)->assertSessionHasErrors('lock_version');

    // A third person saves before the teacher decides.
    $save($this->manager, 'Manager.', 2)->assertSessionHasNoErrors();
    $save($this->teacher, 'Teacher.', 2)->assertSessionHasErrors(['lock_version' => CONFLICT]);

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('Manager.'));

    // Told about change 3, the teacher saves over it.
    $save($this->teacher, 'Teacher.', 3)->assertSessionHasNoErrors();

    expect(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('Teacher.'))
        ->and(lessonOf($this->course, 'Workshop rules')->lock_version)->toBe(4);
});

it('sends a stale module rename back with the conflict and the module\'s new counter', function () {
    $rename = fn ($as, string $title) => $this->actingAs($as)
        ->from(editUrl('outline.edit'))
        ->put(editUrl('modules.update', ['module' => $this->module]), ['title' => $title, 'lock_version' => 1]);

    $rename($this->colleague, 'Basics first')->assertSessionHasNoErrors();
    $rename($this->teacher, 'Introduction')->assertSessionHasErrors(['lock_version' => CONFLICT]);

    $this->get(editUrl('outline.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('outline.modules.0.title', 'Basics first')
        ->where('outline.modules.0.lockVersion', 2)
        ->where('outline.modules.0.changedAt', '2027-03-01T09:00:00+00:00'));
});

it('sends a stale save of the course details back with the conflict, and names who changed them', function () {
    $this->actingAs($this->manager)->put(editUrl('update'), courseEdit(['title' => 'First manager']))->assertSessionHasNoErrors();

    $this->actingAs($this->teacher)
        ->from(editUrl('edit'))
        ->put(editUrl('update'), courseEdit(['title' => 'Second person']))
        ->assertSessionHasErrors(['lock_version' => CONFLICT]);

    $this->get(editUrl('edit'))->assertInertia(fn (Assert $page) => $page
        ->where('course.title', 'First manager')
        ->where('course.lockVersion', 2)
        ->where('course.lastChange', ['by' => 'Mina Manager', 'at' => '2027-03-01T09:00:00+00:00']));
});

it('tells an instructor their form is out of date when a manager changed the owner and instructors meanwhile', function () {
    // The colleague instructs the course and may not change its owner or instructors.
    $this->actingAs($this->manager)
        ->put(editUrl('update'), courseEdit(['owner' => $this->colleague->public_id, 'instructors' => [$this->teacher->public_id]]))
        ->assertSessionHasNoErrors();

    // Their open form still carries the owner and instructors as they were:
    // a conflict to resolve, not an attempt to change them.
    $this->actingAs($this->teacher)
        ->from(editUrl('edit'))
        ->put(editUrl('update'), courseEdit(['description' => 'My new description.', 'owner' => $this->teacher->public_id]))
        ->assertRedirect(editUrl('edit'))
        ->assertSessionHasErrors(['lock_version' => CONFLICT]);

    expect(freshCourse($this->course)->description)->toBe('Safe arc welding for beginners.');
});

it('refuses someone who may not edit before it looks at the counter', function () {
    $this->actingAs($this->assessor);

    $this->put(editUrl('lessons.update', ['lesson' => $this->lesson]), lessonEdit())->assertForbidden();
    $this->put(editUrl('lessons.update', ['lesson' => $this->lesson]), lessonEdit(['lock_version' => 9]))->assertForbidden();
    $this->put(editUrl('modules.update', ['module' => $this->module]), ['title' => 'x', 'lock_version' => 9])->assertForbidden();
    $this->put(editUrl('update'), courseEdit(['lock_version' => 9]))->assertForbidden();
});

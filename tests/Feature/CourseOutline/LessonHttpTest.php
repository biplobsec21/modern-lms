<?php

declare(strict_types=1);

/*
 * The lesson pages and requests (CRS-05, CRS-06; openspec: course-outline,
 * "Lessons", "Lesson types", "External link lessons", "Viewing the
 * outline", "Editing the outline").
 */

use App\Enums\LessonType;
use App\Models\Lesson;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();

    [
        'organization' => $this->organization, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
    $this->module = addModule($this->teacher, $this->organization, $this->course, 'Basics');
    $this->lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, [
        'title' => 'Workshop rules', 'estimatedMinutes' => 20, 'objectives' => ['Name the rules'],
        'body' => 'Read these before entering.', 'instructorGuidance' => 'Walk the floor first.',
    ]);
});

function lessonUrl(string $name, array $extra = []): string
{
    return route("organization.courses.lessons.{$name}", ['organization' => test()->organization, 'course' => test()->course, ...$extra]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function lessonForm(array $overrides = []): array
{
    // The editor sends the body as the text of a JSON document.
    if (is_string($overrides['body'] ?? null)) {
        $overrides['body'] = json_encode(richText($overrides['body']));
    }

    return [
        'title' => 'Reading the drawing', 'type' => 'reading', 'estimated_minutes' => 15, 'objectives' => [],
        'body' => null, 'instructor_guidance' => null, 'url' => null,
        // The change counter of a lesson that was saved once.
        'lock_version' => 1,
        ...$overrides,
    ];
}

function storedLesson(string $title): ?Lesson
{
    return withinOrganization(test()->organization, fn () => Lesson::query()->where('title', $title)->first());
}

it('shows a lesson, guidance included, to anyone who may view courses', function () {
    $this->actingAs($this->assessor)
        ->get(lessonUrl('show', ['lesson' => $this->lesson]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/lessons/show')
            ->where('course', ['id' => $this->course->public_id, 'code' => 'WLD-101', 'title' => 'Welding Basics'])
            ->where('lesson', fn ($lesson) => collect($lesson)->except('lastChange')->all() == [
                'id' => $this->lesson->public_id, 'title' => 'Workshop rules', 'type' => ['value' => 'text', 'label' => 'Text'],
                'activity' => false, 'notice' => null, 'estimatedMinutes' => 20, 'objectives' => ['Name the rules'],
                'body' => richText('Read these before entering.'), 'images' => [], 'issues' => null,
                'instructorGuidance' => 'Walk the floor first.', 'url' => null,
                'module' => ['id' => $this->module->public_id, 'title' => 'Basics'],
                // The counter the edit form sends back; no revisions for someone who only views.
                'lockVersion' => 1, 'revisions' => null,
            ])
            ->where('lesson.lastChange.by', 'Tara Teacher')
            ->where('can', ['update' => false]));
});

it('says an activity lesson is not set up yet', function () {
    $quiz = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['title' => 'Safety quiz', 'type' => LessonType::Quiz]);

    $this->actingAs($this->teacher)
        ->get(lessonUrl('show', ['lesson' => $quiz]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('lesson.type', ['value' => 'quiz', 'label' => 'Quiz'])
            ->where('lesson.activity', true)
            ->where('lesson.notice', 'The quiz is not set up yet.')
            ->where('can.update', true));
});

it('refuses a learner on every lesson page', function () {
    $this->actingAs($this->learner)->get(lessonUrl('show', ['lesson' => $this->lesson]))->assertForbidden();
    $this->actingAs($this->learner)->get(lessonUrl('edit', ['lesson' => $this->lesson]))->assertForbidden();
    $this->actingAs($this->learner)->get(lessonUrl('create', ['module' => $this->module]))->assertForbidden();
});

it('opens the create and edit forms with the types and limits', function () {
    $this->actingAs($this->teacher)
        ->get(lessonUrl('create', ['module' => $this->module]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/lessons/create')
            ->where('module', ['id' => $this->module->public_id, 'title' => 'Basics'])
            ->has('types', 8)
            ->where('types.3', ['value' => 'external_link', 'label' => 'External link', 'activity' => false, 'hasLink' => true])
            ->where('types.5', ['value' => 'quiz', 'label' => 'Quiz', 'activity' => true, 'hasLink' => false])
            ->where('limits.objectives', 5)
            ->has('course', 3));

    $this->actingAs($this->colleague)
        ->get(lessonUrl('edit', ['lesson' => $this->lesson]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/lessons/edit')
            ->where('lesson.id', $this->lesson->public_id)
            ->has('types', 8)
            ->has('limits', 4));
});

it('creates a lesson at the end of its module and opens it', function () {
    $response = $this->actingAs($this->teacher)
        ->post(lessonUrl('store', ['module' => $this->module]), lessonForm(['objectives' => ['Find the scale', 'Read a dimension']]))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Lesson created.']);

    $lesson = storedLesson('Reading the drawing');

    $response->assertRedirect(lessonUrl('show', ['lesson' => $lesson]));

    expect($lesson?->position)->toBe(2)
        ->and($lesson?->type)->toBe(LessonType::Reading)
        ->and($lesson?->objectives)->toBe(['Find the scale', 'Read a dimension']);
});

it('puts each refusal on its field', function (array $overrides, string $field) {
    $this->actingAs($this->teacher)
        ->from(lessonUrl('create', ['module' => $this->module]))
        ->post(lessonUrl('store', ['module' => $this->module]), lessonForm($overrides))
        ->assertSessionHasErrors($field);

    expect(storedLesson('Reading the drawing'))->toBeNull();
})->with([
    'no title' => [['title' => ''], 'title'],
    'an unknown type' => [['type' => 'hologram'], 'type'],
    'six objectives' => [['objectives' => ['1', '2', '3', '4', '5', '6']], 'objectives'],
    'an external link without an address' => [['type' => 'external_link'], 'url'],
    'an unsafe address' => [['type' => 'external_link', 'url' => 'javascript:alert(1)'], 'url'],
    'an address without a scheme' => [['type' => 'external_link', 'url' => 'example.com/guide'], 'url'],
]);

it('keeps the address of an external link lesson and drops it when the type changes', function () {
    $this->actingAs($this->teacher)
        ->post(lessonUrl('store', ['module' => $this->module]), lessonForm(['type' => 'external_link', 'url' => 'https://example.com/guide']))
        ->assertSessionHasNoErrors();

    $lesson = storedLesson('Reading the drawing');

    expect($lesson?->url)->toBe('https://example.com/guide');

    $this->actingAs($this->teacher)
        ->put(lessonUrl('update', ['lesson' => $lesson]), lessonForm(['type' => 'text', 'url' => 'https://example.com/guide', 'body' => 'Now a text lesson.']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(lessonUrl('show', ['lesson' => $lesson]))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Lesson updated.']);

    expect(storedLesson('Reading the drawing')?->only(['url', 'body']))->toBe(['url' => null, 'body' => richText('Now a text lesson.')]);
});

it('lets an instructor change a lesson\'s body', function () {
    $this->actingAs($this->colleague)
        ->put(lessonUrl('update', ['lesson' => $this->lesson]), lessonForm(['title' => 'Workshop rules', 'type' => 'text', 'body' => 'Rewritten by the instructor.']))
        ->assertSessionHasNoErrors();

    expect(storedLesson('Workshop rules')?->body)->toBe(richText('Rewritten by the instructor.'));
});

it('refuses an assessor every change', function () {
    $this->actingAs($this->assessor)->get(lessonUrl('edit', ['lesson' => $this->lesson]))->assertForbidden();
    $this->actingAs($this->assessor)->post(lessonUrl('store', ['module' => $this->module]), lessonForm())->assertForbidden();
    $this->actingAs($this->assessor)->put(lessonUrl('update', ['lesson' => $this->lesson]), lessonForm())->assertForbidden();
    $this->actingAs($this->assessor)->delete(lessonUrl('destroy', ['lesson' => $this->lesson]))->assertForbidden();

    expect(storedLesson('Workshop rules')?->body)->toBe(richText('Read these before entering.'));
});

it('deletes a lesson and returns to the builder', function () {
    $this->actingAs($this->teacher)
        ->delete(lessonUrl('destroy', ['lesson' => $this->lesson]))
        ->assertRedirect(route('organization.courses.outline.edit', ['organization' => $this->organization, 'course' => $this->course]))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Lesson deleted.']);

    expect(storedLesson('Workshop rules'))->toBeNull();
});

it('sends a lesson for a full module back with the message', function () {
    Lesson::factory()->count(99)->create(['course_module_id' => $this->module->id]);

    $this->actingAs($this->teacher)
        ->from(lessonUrl('create', ['module' => $this->module]))
        ->post(lessonUrl('store', ['module' => $this->module]), lessonForm())
        ->assertRedirect(lessonUrl('create', ['module' => $this->module]))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'A module can have at most 100 lessons.']);

    expect(storedLesson('Reading the drawing'))->toBeNull();
});

<?php

declare(strict_types=1);

/*
 * The life of a course over HTTP (CRS-01, CRS-08, CRS-15; openspec:
 * course-lifecycle, "Publish courses permission", "Publication history",
 * "Open for editing"; courses, "Viewing courses", "Editing courses").
 */

use App\Enums\CourseStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FileSamples;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 09:00:00');

    [
        'organization' => $this->organization, 'owner' => $this->owner, 'manager' => $this->manager,
        'teacher' => $this->teacher, 'colleague' => $this->colleague, 'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization);
});

afterEach(fn () => Carbon::setTestNow());

function lifecycleUrl(string $name, array $extra = []): string
{
    return route("organization.courses.{$name}", ['organization' => test()->organization, 'course' => test()->course, ...$extra]);
}

function coursePage(): string
{
    return lifecycleUrl('show');
}

/** Every lifecycle route as [method, route name]. */
const LIFECYCLE_ROUTES = [
    'submit' => ['post', 'review.store'],
    'withdraw' => ['delete', 'review.destroy'],
    'send back' => ['post', 'review.return'],
    'publish' => ['post', 'versions.store'],
    'suspend' => ['post', 'suspend'],
    'resume' => ['post', 'resume'],
    'archive' => ['post', 'archive'],
    'restore' => ['post', 'restore'],
    'retire' => ['post', 'retire'],
];

it('lets a training manager publish a draft that passes the checks', function () {
    $this->actingAs($this->manager)
        ->post(lifecycleUrl('versions.store'), ['note' => 'First release'])
        ->assertRedirect(coursePage())
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Version 1 published.']);

    $course = freshCourse($this->course);

    expect($course->status)->toBe(CourseStatus::Published)
        ->and(courseVersions($course)->sole()->note)->toBe('First release');
});

it('refuses a teacher who owns the course every move that needs "publish courses"', function (string $move) {
    [$method, $name] = LIFECYCLE_ROUTES[$move];
    $before = DB::table('courses')->where('id', $this->course->id)->first();

    $this->actingAs($this->teacher)->{$method}(lifecycleUrl($name), ['note' => 'Trying'])->assertForbidden();

    expect(DB::table('courses')->where('id', $this->course->id)->first())->toEqual($before)
        ->and(courseHistory($this->course))->toBe([]);
})->with(['send back', 'publish', 'suspend', 'resume', 'archive', 'restore', 'retire']);

it('refuses an assessor and a learner on every lifecycle route', function (string $person) {
    foreach (LIFECYCLE_ROUTES as [$method, $name]) {
        $this->actingAs($this->{$person})->{$method}(lifecycleUrl($name), ['note' => 'Trying'])->assertForbidden();
    }

    expect(freshCourse($this->course)->status)->toBe(CourseStatus::Draft)
        ->and(courseHistory($this->course))->toBe([]);
})->with(['assessor', 'learner']);

it('lets the teacher submit and withdraw, and another instructor withdraw too', function () {
    updateCourse($this->teacher, $this->organization, $this->course, [
        'description' => 'Safe arc welding for beginners.', 'outcomes' => [['id' => null, 'statement' => 'Strike and hold an arc']],
        'instructors' => [$this->colleague->public_id],
    ]);

    $this->actingAs($this->teacher)
        ->post(lifecycleUrl('review.store'), ['note' => 'Please check module 2'])
        ->assertRedirect(coursePage())
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Course submitted for review.']);

    expect(freshCourse($this->course)->status)->toBe(CourseStatus::Review);

    $this->actingAs($this->colleague)->delete(lifecycleUrl('review.destroy'))->assertRedirect(coursePage());

    expect(freshCourse($this->course)->status)->toBe(CourseStatus::Draft);
});

it('sends a refused publication back with what the course lacks', function () {
    $this->course = createCourse($this->teacher, $this->organization, ['code' => 'EMPTY-1']);
    addModule($this->teacher, $this->organization, $this->course, 'Practice');

    $this->actingAs($this->manager)
        ->from(coursePage())
        ->post(lifecycleUrl('versions.store'))
        ->assertRedirect(coursePage())
        ->assertSessionHasErrors(['course']);

    $messages = session('errors')->get('course');

    expect($messages)->toBe([
        'The course is not ready to be published.', 'The course has no description.', 'The course has no outcome.', 'The module "Practice" has no lesson.',
    ])
        ->and(courseVersions($this->course))->toHaveCount(0);
});

it('asks for a note when sending back, suspending and retiring', function (string $move, Closure $prepare) {
    [$method, $name] = LIFECYCLE_ROUTES[$move];
    $prepare();
    $status = freshCourse($this->course)->status;

    $this->actingAs($this->manager)
        ->from(coursePage())
        ->{$method}(lifecycleUrl($name), ['note' => '  '])
        ->assertSessionHasErrors(['note' => 'Give a reason, so the history of the course says why.']);

    $this->{$method}(lifecycleUrl($name), ['note' => str_repeat('a', 501)])->assertSessionHasErrors('note');

    expect(freshCourse($this->course)->status)->toBe($status);
})->with([
    'send back' => ['send back', fn () => submitCourse(test()->teacher, test()->course)],
    'suspend' => ['suspend', fn () => publishCourse(test()->manager, test()->course)],
    'retire' => ['retire', fn () => publishCourse(test()->manager, test()->course)],
]);

it('answers a move that the course does not allow with a message, not an error page', function () {
    $this->actingAs($this->manager)
        ->from(coursePage())
        ->post(lifecycleUrl('resume'))
        ->assertRedirect(coursePage())
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'That step is not available for this course now. Reload the page and try again.']);
});

it('offers each person the moves they may make', function (string $person, array $moves, bool $update) {
    $this->actingAs($this->{$person})
        ->get(coursePage())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('lifecycle.status', ['value' => 'draft', 'label' => 'Draft'])
            ->where('lifecycle.changes', 'never_published')
            ->where('lifecycle.openForEditing', true)
            ->where('lifecycle.review', null)
            ->where('lifecycle.versions', [])
            ->where('lifecycle.moves', $moves)
            ->where('can.update', $update)
            ->missing('publication'));
})->with([
    'the teacher who owns it' => ['teacher', ['Submit'], true],
    'a training manager' => ['manager', ['Submit', 'Publish', 'Archive'], true],
    'an assessor' => ['assessor', [], false],
]);

it('loads the publication report only when it is asked for', function () {
    addModule($this->teacher, $this->organization, $this->course, 'Practice');

    $this->actingAs($this->teacher)
        ->get(coursePage())
        ->assertInertia(fn (Assert $page) => $page
            ->missing('publication')
            ->reloadOnly('publication', fn (Assert $reload) => $reload->where('publication', [
                'ready' => false,
                'blockers' => [['code' => 'module_empty', 'message' => 'The module "Practice" has no lesson.']],
                'warnings' => [],
            ])));

    // Someone who can neither write nor publish the course gets no report.
    $this->actingAs($this->assessor)
        ->get(coursePage())
        ->assertInertia(fn (Assert $page) => $page->reloadOnly('publication', fn (Assert $reload) => $reload->where('publication', null)));
});

it('shows the course as locked while it is in review, and what changed since the latest version', function () {
    submitCourse($this->teacher, $this->course, 'Ready');

    $this->actingAs($this->teacher)
        ->get(coursePage())
        ->assertInertia(fn (Assert $page) => $page
            ->where('lifecycle.status.value', 'review')
            ->where('lifecycle.openForEditing', false)
            ->where('lifecycle.review', ['by' => 'Tara Teacher', 'at' => '2027-03-01T09:00:00+00:00', 'note' => 'Ready'])
            ->where('lifecycle.moves', ['Withdraw'])
            ->where('can.update', false)
            ->where('can.delete', false));

    $course = publishCourse($this->manager, $this->course, 'Approved');

    $this->actingAs($this->manager)
        ->get(coursePage())
        ->assertInertia(fn (Assert $page) => $page
            ->where('lifecycle.status.value', 'published')
            ->where('lifecycle.changes', 'up_to_date')
            // Nothing to submit or publish while nothing changed.
            ->where('lifecycle.moves', ['Suspend', 'Archive', 'Retire'])
            ->where('lifecycle.versions.0.number', 1)
            ->where('lifecycle.versions.0.latest', true)
            ->where('lifecycle.versions.0.publishedBy', 'Mina Manager')
            ->where('lifecycle.versions.0.note', 'Approved')
            ->where('can.delete', false));

    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Changed.']);

    $this->get(coursePage())->assertInertia(fn (Assert $page) => $page
        ->where('lifecycle.changes', 'unpublished_changes')
        ->where('lifecycle.moves', ['Submit', 'Publish', 'Suspend', 'Archive', 'Retire']));
});

it('shows the history, newest first, to the people who write or publish the course', function () {
    submitCourse($this->teacher, $this->course, 'First try');
    Carbon::setTestNow('2027-03-02 10:00:00');
    sendCourseBack($this->manager, $this->course, 'Add an assessment to module 3');
    Carbon::setTestNow('2027-03-03 11:00:00');
    submitCourse($this->teacher, $this->course, 'Added');
    Carbon::setTestNow('2027-03-04 12:00:00');
    publishCourse($this->manager, $this->course);

    $expected = [
        ['type' => 'published', 'label' => 'Published', 'by' => 'Mina Manager', 'at' => '2027-03-04T12:00:00+00:00', 'note' => null, 'version' => 1, 'changed' => []],
        ['type' => 'submitted', 'label' => 'Submitted for review', 'by' => 'Tara Teacher', 'at' => '2027-03-03T11:00:00+00:00', 'note' => 'Added', 'version' => null, 'changed' => []],
        ['type' => 'sent_back', 'label' => 'Sent back with changes requested', 'by' => 'Mina Manager', 'at' => '2027-03-02T10:00:00+00:00', 'note' => 'Add an assessment to module 3', 'version' => null, 'changed' => []],
        ['type' => 'submitted', 'label' => 'Submitted for review', 'by' => 'Tara Teacher', 'at' => '2027-03-01T09:00:00+00:00', 'note' => 'First try', 'version' => null, 'changed' => []],
    ];

    foreach (['teacher', 'manager'] as $person) {
        $this->actingAs($this->{$person})->get(coursePage())->assertInertia(fn (Assert $page) => $page->where('lifecycle.history', $expected));
    }

    // A viewer without edit rights sees the status and no history.
    $this->actingAs($this->assessor)
        ->get(coursePage())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('lifecycle.status.value', 'published')
            ->where('lifecycle.history', null)
            ->where('lifecycle.moves', []));
});

it('leaves archived and retired courses out of the list unless the filter asks for them', function () {
    $archived = archiveCourse($this->manager, readyCourse($this->teacher, $this->organization, ['code' => 'ARC-1', 'title' => 'Archived course']));
    $retired = retireCourse($this->manager, publishCourse($this->manager, readyCourse($this->teacher, $this->organization, ['code' => 'RET-1', 'title' => 'Retired course'])));

    $titles = fn (string $status = '') => $this->actingAs($this->teacher)
        ->get(route('organization.courses.index', ['organization' => $this->organization, 'status' => $status]))
        ->assertOk()
        ->inertiaProps('courses.data');

    expect(array_column($titles(), 'title'))->toBe(['Welding Basics'])
        ->and(array_column($titles('archived'), 'title'))->toBe(['Archived course'])
        ->and(array_column($titles('retired'), 'title'))->toBe(['Retired course'])
        ->and($titles('retired')[0]['statusValue'])->toBe('retired')
        // A status that does not exist is the same as no filter.
        ->and(array_column($titles('nonsense'), 'title'))->toBe(['Welding Basics']);
});

it('finds every course with an open review under "in review", published ones included', function () {
    $published = publishCourse($this->manager, readyCourse($this->teacher, $this->organization, ['code' => 'PUB-1', 'title' => 'Published with changes']));
    editLesson($this->teacher, $published, 'Workshop rules', ['body' => 'Changed.']);
    submitCourse($this->teacher, $published);
    submitCourse($this->teacher, $this->course);
    readyCourse($this->teacher, $this->organization, ['code' => 'DRF-1', 'title' => 'Plain draft']);

    $this->actingAs($this->manager)
        ->get(route('organization.courses.index', ['organization' => $this->organization, 'status' => 'review']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', 'review')
            ->where('statuses.1', ['value' => 'review', 'label' => 'In review'])
            ->has('courses.data', 2)
            ->where('courses.data.0.title', 'Published with changes')
            ->where('courses.data.0.statusValue', 'published')
            ->where('courses.data.0.inReview', true)
            ->where('courses.data.1.title', 'Welding Basics')
            ->where('courses.data.1.statusValue', 'review'));
});

it('refuses every edit of a course in review, whoever asks', function () {
    $lesson = lessonOf($this->course, 'Workshop rules');
    $module = withinOrganization($this->organization, fn () => $this->course->modules()->firstOrFail());
    submitCourse($this->teacher, $this->course);

    $this->actingAs($this->manager);

    $this->get(lifecycleUrl('edit'))->assertForbidden();
    $this->put(lifecycleUrl('update'), ['title' => 'Changed', 'code' => 'WLD-101', 'language' => 'en', 'lock_version' => 1])->assertForbidden();
    $this->get(lifecycleUrl('outline.edit'))->assertForbidden();
    $this->post(lifecycleUrl('modules.store'), ['title' => 'New'])->assertForbidden();
    $this->put(lifecycleUrl('lessons.update', ['lesson' => $lesson]), ['title' => 'Changed', 'type' => 'text', 'lock_version' => 1])->assertForbidden();
    $this->delete(lifecycleUrl('lessons.destroy', ['lesson' => $lesson]))->assertForbidden();
    $this->delete(lifecycleUrl('modules.destroy', ['module' => $module]))->assertForbidden();
    $this->delete(lifecycleUrl('destroy'))->assertForbidden();
    $this->postJson(lifecycleUrl('lesson-images.store'), ['image' => FileSamples::upload(FileSamples::png(), 'photo.png')])->assertForbidden();
    $this->postJson(lifecycleUrl('lessons.check'), ['document' => body(paragraph('x'))])->assertForbidden();

    expect(freshCourse($this->course)->title)->toBe('Welding Basics')
        ->and(lessonOf($this->course, 'Workshop rules')->body)->toBe(richText('Wear goggles.'))
        ->and(DB::table('media_files')->count())->toBe(0);
});

it('refuses to delete a published course over HTTP and says what to do instead', function () {
    publishCourse($this->manager, $this->course);

    $this->actingAs($this->manager)->delete(lifecycleUrl('destroy'))->assertForbidden();

    expect(DB::table('courses')->where('id', $this->course->id)->exists())->toBeTrue();
});

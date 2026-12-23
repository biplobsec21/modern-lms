<?php

declare(strict_types=1);

/*
 * Publishing a course (CRS-01, CRS-08, CRS-09; openspec: course-lifecycle,
 * "Publishing"; course-versions, "A version is made at each publication",
 * "What a version holds", "A version never changes", "Lessons keep their
 * identity across versions", "Images of a version are kept"; audit-log,
 * "Course lifecycle steps are audited").
 */

use App\Actions\CourseOutline\DeleteLesson;
use App\Data\LessonImageStatus;
use App\Domain\Courses\CourseMoveNotAllowed;
use App\Domain\Courses\CourseNotReady;
use App\Domain\Courses\NothingToPublish;
use App\Enums\AuditAction;
use App\Enums\CourseStatus;
use App\Enums\LessonType;
use App\Enums\SystemRole;
use App\Models\CourseVersionImage;
use App\Models\CourseVersionLesson;
use App\Support\Audit\AuditKeyMissing;
use App\Support\Courses\CourseSnapshot;
use App\Support\Tenancy\FileRetention;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 09:00:00');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher,
        'manager' => $this->manager, 'assessor' => $this->assessor,
    ] = curriculumOrganization();

    $this->course = readyCourse($this->teacher, $this->organization, ['level' => 'Level 1', 'durationMinutes' => 2400]);
});

afterEach(fn () => Carbon::setTestNow());

it('publishes a draft as version 1', function () {
    $course = publishCourse($this->manager, $this->course, 'First release');
    $version = courseVersions($course)->sole();

    expect($course->status)->toBe(CourseStatus::Published)
        ->and($course->latest_version_id)->toBe($version->id)
        ->and($version->number)->toBe(1)
        ->and($version->published_by)->toBe($this->manager->id)
        ->and($version->published_at->toDateTimeString())->toBe('2027-03-01 09:00:00')
        ->and($version->note)->toBe('First release')
        ->and(courseHistory($course))->toBe([['published', 'draft', 'published', 'First release']]);
});

it('copies the details and the outline as they are', function () {
    $second = addModule($this->teacher, $this->organization, $this->course, 'Practice', 'Hands on.');
    addLesson($this->teacher, $this->organization, $this->course, $second, [
        'title' => 'Safety guide', 'type' => LessonType::ExternalLink, 'url' => 'https://example.com/guide',
        'estimatedMinutes' => 15, 'objectives' => ['Find the guide'], 'instructorGuidance' => 'Show page 3.',
    ]);
    addLesson($this->teacher, $this->organization, $this->course, $second, ['title' => 'Bench practice', 'type' => LessonType::Practical]);

    $version = courseVersions(publishCourse($this->manager, $this->course))->sole();

    expect($version->only(['title', 'code', 'description', 'level', 'language', 'duration_minutes', 'category_name', 'outcomes']))->toBe([
        'title' => 'Welding Basics', 'code' => 'WLD-101', 'description' => 'Safe arc welding for beginners.', 'level' => 'Level 1',
        'language' => 'en', 'duration_minutes' => 2400, 'category_name' => null, 'outcomes' => ['Strike and hold an arc'],
    ])
        ->and($version->modules->map(fn ($module) => [$module->position, $module->title, $module->summary, $module->lessons->pluck('title')->all()])->all())->toBe([
            [1, 'Basics', null, ['Workshop rules']],
            [2, 'Practice', 'Hands on.', ['Safety guide', 'Bench practice']],
        ]);

    $link = $version->modules[1]->lessons[0];

    expect($link->only(['position', 'title', 'estimated_minutes', 'objectives', 'body', 'instructor_guidance', 'url']))->toBe([
        'position' => 1, 'title' => 'Safety guide', 'estimated_minutes' => 15, 'objectives' => ['Find the guide'],
        'body' => null, 'instructor_guidance' => 'Show page 3.', 'url' => 'https://example.com/guide',
    ])
        ->and($link->type)->toBe(LessonType::ExternalLink)
        ->and($version->modules[0]->lessons[0]->body)->toBe(richText('Wear goggles.'))
        ->and($version->content_hash)->toBe(CourseSnapshot::hash(withinOrganization($this->organization, fn () => CourseSnapshot::of(freshCourse($this->course)))));
});

it('approves an open review when a course in review is published', function () {
    $course = publishCourse($this->manager, submitCourse($this->teacher, $this->course, 'Ready'), 'Approved');

    expect($course->status)->toBe(CourseStatus::Published)
        ->and($course->review_requested_at)->toBeNull()
        ->and($course->review_note)->toBeNull()
        ->and(courseHistory($course))->toBe([['submitted', 'draft', 'review', 'Ready'], ['published', 'review', 'published', 'Approved']]);
});

it('records the publisher, the status before and after, the version and the note', function () {
    $course = publishCourse($this->manager, $this->course);
    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Changed.']);
    publishCourse($this->manager, submitCourse($this->teacher, $course), 'Updated safety module');

    $entries = auditEntries($this->organization, AuditAction::CoursePublished);

    expect($entries)->toHaveCount(2)
        ->and($entries[1]->actor_id)->toBe($this->manager->id)
        ->and($entries[1]->subject_public_id)->toBe($course->public_id)
        ->and($entries[1]->changes)->toBe(['status' => ['from' => 'published', 'to' => 'published']])
        ->and($entries[1]->metadata)->toBe(['version' => 2])
        ->and($entries[1]->reason)->toBe('Updated safety module')
        ->and($entries[0]->changes)->toBe(['status' => ['from' => 'draft', 'to' => 'published']])
        ->and($entries[0]->metadata)->toBe(['version' => 1]);
});

it('numbers the second publication 2 and makes it the latest', function () {
    $course = publishCourse($this->manager, $this->course);
    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Wear goggles and gloves.']);

    $course = publishCourse($this->manager, $course);
    $versions = courseVersions($course);

    expect($versions->pluck('number')->all())->toBe([1, 2])
        ->and($course->latest_version_id)->toBe($versions[1]->id);
});

it('publishes a correction to a suspended course and leaves it suspended', function () {
    $course = suspendCourse($this->manager, publishCourse($this->manager, $this->course));
    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Corrected.']);

    $course = publishCourse($this->manager, $course);

    expect($course->status)->toBe(CourseStatus::Suspended)
        ->and(courseVersions($course))->toHaveCount(2)
        ->and(courseHistory($course)[2])->toBe(['published', 'suspended', 'suspended', null]);
});

it('creates no version when nothing changed', function () {
    $course = publishCourse($this->manager, $this->course);

    expect(fn () => publishCourse($this->manager, $course))->toThrow(NothingToPublish::class);

    expect(courseVersions($course))->toHaveCount(1)
        ->and(courseHistory($course))->toHaveCount(1)
        ->and(auditEntries($this->organization, AuditAction::CoursePublished))->toHaveCount(1);
});

it('creates no version, event or entry when the checks refuse the publication', function () {
    $course = createCourse($this->teacher, $this->organization, ['code' => 'EMPTY-1']);

    expect(fn () => publishCourse($this->manager, $course))->toThrow(CourseNotReady::class);

    expect(courseVersions($course))->toHaveCount(0)
        ->and(freshCourse($course)->status)->toBe(CourseStatus::Draft)
        ->and(courseHistory($course))->toBe([])
        ->and(auditEntries($this->organization, AuditAction::CoursePublished))->toHaveCount(0);
});

it('refuses to publish an archived or retired course', function () {
    $archived = archiveCourse($this->manager, $this->course);

    expect(fn () => publishCourse($this->manager, $archived))->toThrow(CourseMoveNotAllowed::class);
});

it('leaves no version, no event and the status unchanged when the entry cannot be written', function () {
    config(['audit.keys' => []]);

    expect(fn () => publishCourse($this->manager, $this->course))->toThrow(AuditKeyMissing::class);

    expect(DB::table('course_versions')->count())->toBe(0)
        ->and(DB::table('course_version_lessons')->count())->toBe(0)
        ->and(DB::table('course_events')->count())->toBe(0)
        ->and(freshCourse($this->course)->status)->toBe(CourseStatus::Draft)
        ->and(freshCourse($this->course)->latest_version_id)->toBeNull();
});

it('keeps version 1 as it was after the lesson is rewritten and after it is deleted', function () {
    $course = publishCourse($this->manager, $this->course);

    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Rewritten.']);

    expect(courseVersions($course)[0]->modules[0]->lessons[0]->body)->toBe(richText('Wear goggles.'));

    $lesson = lessonOf($course, 'Workshop rules');
    withinOrganization($this->organization, fn () => app(DeleteLesson::class)->handle($this->teacher, $this->organization, $course, $lesson));

    $kept = courseVersions($course)[0]->modules[0]->lessons;

    expect($kept->pluck('title')->all())->toBe(['Workshop rules'])
        ->and($kept[0]->body)->toBe(richText('Wear goggles.'))
        ->and($kept[0]->lesson_key)->toBe($lesson->public_id);
});

it('gives a lesson the same key in every version and a new lesson a key of its own', function () {
    $course = publishCourse($this->manager, $this->course);
    $original = lessonOf($course, 'Workshop rules');

    editLesson($this->teacher, $course, 'Workshop rules', ['body' => 'Edited.']);
    $module = withinOrganization($this->organization, fn () => $course->modules()->firstOrFail());
    $added = addLesson($this->teacher, $this->organization, $course, $module, ['title' => 'Fire exits', 'body' => 'Know them.']);

    [$first, $second] = courseVersions(publishCourse($this->manager, $course))->all();

    expect($first->modules[0]->lessons->pluck('lesson_key')->all())->toBe([$original->public_id])
        ->and($second->modules[0]->lessons->pluck('lesson_key')->all())->toBe([$original->public_id, $added->public_id])
        ->and($first->modules[0]->module_key)->toBe($module->public_id)
        ->and($second->modules[0]->module_key)->toBe($module->public_id);
});

it('says the working copy is unchanged for the same content, whatever the key order, and after a change is undone', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => body(paragraph('Same.'), imagePart($file, ['width' => 640, 'height' => 480]))]);

    $course = publishCourse($this->manager, $this->course);
    $published = courseVersions($course)[0]->content_hash;
    $hash = fn (): string => CourseSnapshot::hash(withinOrganization($this->organization, fn () => CourseSnapshot::of(freshCourse($course))));

    expect($hash())->toBe($published);

    // The same document with its keys in another order.
    DB::table('lessons')->where('course_id', $course->id)->update(['body' => json_encode(['content' => [
        ['content' => [['text' => 'Same.', 'type' => 'text']], 'type' => 'paragraph'],
        ['attrs' => ['height' => 480, 'width' => 640, 'decorative' => false, 'alt' => 'A drill press', 'file' => $file->public_id], 'type' => 'image'],
    ], 'type' => 'doc'])]);

    expect($hash())->toBe($published);

    editLesson($this->teacher, $course, 'Workshop rules', ['title' => 'Workshop rules', 'estimatedMinutes' => 45]);
    expect($hash())->not->toBe($published);

    editLesson($this->teacher, $course, 'Workshop rules', ['estimatedMinutes' => null]);
    expect($hash())->toBe($published);
});

it('keeps an image that a version uses after it is taken out of the working copy', function () {
    $file = lessonImageFile($this->organization, $this->teacher, 'clean', ['created_at' => now()->subDays(3)]);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => body(paragraph('Look:'), imagePart($file))]);

    $course = publishCourse($this->manager, $this->course);

    expect(DB::table('course_version_images')->where('media_file_id', $file->id)->count())->toBe(1);

    editLesson($this->teacher, $course, 'Workshop rules', ['body' => body(paragraph('No picture now.'))]);
    app(FileRetention::class)->run();

    expect(linkedImages(lessonOf($course, 'Workshop rules')))->toBe([])
        ->and(freshFile($file)?->attached_at)->not->toBeNull()
        ->and(Storage::disk('files')->exists($file->path))->toBeTrue();

    // Shown with the version to whoever may view the course, and to nobody else.
    $status = fn ($viewer) => withinOrganization($this->organization, fn () => LessonImageStatus::map($viewer, $this->organization, [$file->public_id]));

    expect($status($this->assessor)[$file->public_id]['state'])->toBe('ready')
        ->and($status(organizationUser($this->organization, SystemRole::Learner))[$file->public_id]['state'])->toBe('unavailable');
});

it('refuses to change or delete a version, its modules, lessons and images', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    editLesson($this->teacher, $this->course, 'Workshop rules', ['body' => body(imagePart($file))]);
    $version = courseVersions(publishCourse($this->manager, $this->course))[0];

    $records = withinOrganization($this->organization, fn () => [
        $version,
        $version->modules[0],
        CourseVersionLesson::query()->where('course_version_id', $version->id)->firstOrFail(),
        CourseVersionImage::query()->where('course_version_id', $version->id)->firstOrFail(),
    ]);

    foreach ($records as $record) {
        expect(fn () => withinOrganization($this->organization, fn () => $record->forceFill(['updated_at' => now()->addDay()])->save()))
            ->toThrow(LogicException::class, 'written once and cannot be changed')
            ->and(fn () => withinOrganization($this->organization, fn () => $record->delete()))
            ->toThrow(LogicException::class, 'written once and cannot be deleted');
    }
});

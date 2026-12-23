<?php

declare(strict_types=1);

/*
 * Lessons of a module (CRS-04 to CRS-06; openspec: course-outline,
 * "Lessons", "Lesson types", "External link lessons"; audit-log, "Course
 * outline changes are audited").
 */

use App\Actions\CourseOutline\DeleteLesson;
use App\Actions\CourseOutline\UpdateLesson;
use App\Domain\Courses\InvalidLessonLink;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Enums\AuditAction;
use App\Enums\LessonType;
use App\Models\Lesson;
use App\Support\Audit\AuditKeyMissing;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    ['organization' => $this->organization, 'teacher' => $this->teacher] = curriculumOrganization();

    $this->course = createCourse($this->teacher, $this->organization);
    $this->module = addModule($this->teacher, $this->organization, $this->course, 'Basics');
});

function updateLesson(Lesson $lesson, array $overrides = []): Lesson
{
    return withinOrganization(test()->organization, fn () => app(UpdateLesson::class)->handle(test()->teacher, test()->organization, test()->course, $lesson, lessonData($overrides)));
}

it('adds a lesson at the end of its module with its fields', function () {
    addLesson($this->teacher, $this->organization, $this->course, $this->module, ['title' => 'First']);
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, [
        'title' => '  Workshop   rules ', 'estimatedMinutes' => 20, 'objectives' => [' Name the rules ', '', 'Explain why they exist'],
        'body' => "Read these before entering.\n", 'instructorGuidance' => 'Walk the floor first.',
    ]);

    expect($lesson->position)->toBe(2)
        ->and($lesson->only(['title', 'estimated_minutes', 'objectives', 'body', 'instructor_guidance', 'url']))->toBe([
            'title' => 'Workshop rules', 'estimated_minutes' => 20, 'objectives' => ['Name the rules', 'Explain why they exist'],
            'body' => richText('Read these before entering.'), 'instructor_guidance' => 'Walk the floor first.', 'url' => null,
        ])
        ->and($lesson->type)->toBe(LessonType::Text)
        ->and($lesson->course_id)->toBe($this->course->id);

    $entry = auditEntries($this->organization, AuditAction::LessonCreated)->last();

    expect($entry->subject_label)->toBe('Workshop rules')
        ->and($entry->changes['type'])->toBe(['from' => null, 'to' => 'text'])
        ->and($entry->changes['body'])->toBe('changed')
        ->and($entry->metadata)->toBe(['course_code' => 'WLD-101', 'module' => 'Basics'])
        ->and(json_encode($entry->changes))->not->toContain('Walk the floor');
});

it('accepts every lesson type', function (LessonType $type) {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['type' => $type, 'url' => 'https://example.com/guide']);

    expect($lesson->type)->toBe($type)
        ->and($lesson->url)->toBe($type === LessonType::ExternalLink ? 'https://example.com/guide' : null);
})->with(LessonType::cases());

it('refuses a sixth objective and a hundred-and-first lesson', function () {
    expect(fn () => addLesson($this->teacher, $this->organization, $this->course, $this->module, ['objectives' => ['1', '2', '3', '4', '5', '6']]))
        ->toThrow(OutlineLimitExceeded::class, 'A lesson can have at most :max objectives.');

    Lesson::factory()->count(100)->create(['course_module_id' => $this->module->id]);

    expect(fn () => addLesson($this->teacher, $this->organization, $this->course, $this->module))
        ->toThrow(OutlineLimitExceeded::class, 'A module can have at most :max lessons.');

    expect(DB::table('lessons')->count())->toBe(100);
});

it('needs a plain web address for an external link lesson', function (?string $url) {
    expect(fn () => addLesson($this->teacher, $this->organization, $this->course, $this->module, ['type' => LessonType::ExternalLink, 'url' => $url]))
        ->toThrow(InvalidLessonLink::class);

    expect(DB::table('lessons')->count())->toBe(0);
})->with(['missing' => [null], 'unsafe' => ['javascript:alert(1)']]);

it('drops the address when the type changes away from external link', function () {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, [
        'title' => 'Safety guide', 'type' => LessonType::ExternalLink, 'url' => 'https://example.com/guide', 'body' => 'Read chapter 2.',
    ]);

    $updated = updateLesson($lesson, ['title' => 'Safety guide', 'type' => LessonType::Text, 'url' => 'https://example.com/guide', 'body' => 'Read chapter 2.']);

    expect($updated->only(['title', 'body', 'url']))->toBe(['title' => 'Safety guide', 'body' => richText('Read chapter 2.'), 'url' => null])
        ->and($updated->type)->toBe(LessonType::Text);
});

it('records the type before and after and that the body changed, without its text', function () {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['body' => 'Old text.']);

    updateLesson($lesson, ['type' => LessonType::Reading, 'body' => 'New secret text.']);

    $entry = auditEntries($this->organization, AuditAction::LessonUpdated)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->subject_public_id)->toBe($lesson->public_id)
        ->and($entry->changes)->toBe(['type' => ['from' => 'text', 'to' => 'reading'], 'body' => 'changed'])
        ->and($entry->metadata)->toBe(['course_code' => 'WLD-101'])
        ->and(json_encode($entry->changes))->not->toContain('secret');
});

it('records nothing for a save that changes nothing', function () {
    $data = ['estimatedMinutes' => 20, 'objectives' => ['One'], 'body' => 'Text.'];
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, $data);

    updateLesson($lesson, $data);

    expect(auditEntries($this->organization, AuditAction::LessonUpdated))->toHaveCount(0);
});

it('leaves no lesson and no entry when the entry cannot be written', function () {
    config(['audit.keys' => []]);

    expect(fn () => addLesson($this->teacher, $this->organization, $this->course, $this->module))->toThrow(AuditKeyMissing::class);

    expect(DB::table('lessons')->count())->toBe(0);
});

it('deletes a lesson and keeps the others in order', function () {
    foreach (['One', 'Two', 'Three'] as $title) {
        $lessons[$title] = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['title' => $title]);
    }

    withinOrganization($this->organization, fn () => app(DeleteLesson::class)->handle($this->teacher, $this->organization, $this->course, $lessons['Two']));

    expect(outlineOf($this->organization, $this->course))->toBe(['Basics' => ['One', 'Three']])
        ->and(outlinePositions($this->organization, $this->course)['lessons'])->toBe(['Basics' => [1, 2]])
        ->and(auditEntries($this->organization, AuditAction::LessonDeleted)->sole()->subject_label)->toBe('Two');
});

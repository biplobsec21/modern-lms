<?php

declare(strict_types=1);

/*
 * A lesson's rich-text body and the images in it (CRS-06, CRS-21, TEN-02;
 * openspec: lesson-content, "Lesson body is rich text", "Images a lesson may
 * use", "Images no longer used"; rich-text, "Documents are cleaned when
 * saved").
 */

use App\Actions\CourseOutline\DeleteLesson;
use App\Actions\CourseOutline\DeleteModule;
use App\Actions\CourseOutline\UpdateLesson;
use App\Actions\Courses\DeleteCourse;
use App\Domain\Courses\LessonImageNotUsable;
use App\Domain\Courses\OutlineLimitExceeded;
use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Enums\AuditAction;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\FileRetention;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    Storage::fake('files');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher,
        'colleague' => $this->colleague, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
    $this->module = addModule($this->teacher, $this->organization, $this->course, 'Basics');
});

/**
 * @param  array<string, mixed>|null  $body
 */
function saveBody(Lesson $lesson, ?array $body, ?User $actor = null): Lesson
{
    return withinOrganization(test()->organization, fn () => app(UpdateLesson::class)->handle(
        $actor ?? test()->teacher, test()->organization, test()->course, $lesson, lessonData(['title' => $lesson->title, 'body' => $body]),
    ));
}

/**
 * @param  array<string, mixed>|null  $body
 */
function lessonWith(?array $body, string $title = 'Workshop rules', ?User $actor = null): Lesson
{
    return addLesson($actor ?? test()->teacher, test()->organization, test()->course, test()->module, ['title' => $title, 'body' => $body]);
}

it('stores a formatted body as it was written', function () {
    $body = body(
        ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Safety']]],
        ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [paragraph('Goggles')]]]],
        ['type' => 'formulaBlock', 'attrs' => ['latex' => '\frac{a}{b}']],
    );

    expect(lessonWith($body)->fresh()->body)->toBe($body);
});

it('saves a crafted body without what is not allowed', function () {
    $lesson = lessonWith(body(
        ['type' => 'paragraph', 'attrs' => ['style' => 'color:red', 'onclick' => 'x()'], 'content' => [
            ['type' => 'text', 'text' => 'Kept', 'marks' => [['type' => 'textStyle', 'attrs' => ['color' => 'red']], ['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]]],
        ]],
        ['type' => 'script', 'content' => [paragraph('alert(1)')]],
        ['type' => 'image', 'attrs' => ['src' => 'https://example.org/track.png', 'alt' => 'Tracker']],
    ));

    expect($lesson->fresh()->body)->toBe(body(paragraph('Kept')));
});

it('stores a body with nothing to read as no body', function () {
    expect(lessonWith(body(['type' => 'paragraph']))->fresh()->body)->toBeNull();
});

it('refuses a body beyond the limits and saves nothing', function () {
    $lesson = lessonWith(body(paragraph('Before')));
    $tooLong = body(paragraph(str_repeat('a', 100_001)));

    expect(fn () => saveBody($lesson, $tooLong))->toThrow(DocumentTooLarge::class)
        ->and(fn () => lessonWith($tooLong, 'Another'))->toThrow(DocumentTooLarge::class)
        ->and(fn () => lessonWith(['type' => 'paragraph'], 'Not a document'))->toThrow(InvalidDocument::class);

    expect($lesson->fresh()->body)->toBe(body(paragraph('Before')))
        ->and(DB::table('lessons')->count())->toBe(1);
});

it('lets a lesson use an image its author uploaded', function () {
    $file = lessonImageFile($this->organization, $this->teacher, 'pending');

    $lesson = lessonWith(body(paragraph('Look:'), imagePart($file)));

    expect(linkedImages($lesson))->toBe([$file->public_id])
        ->and(freshFile($file)->attached_at)->not->toBeNull();
});

it('lets an editor copy an image into another lesson of a course they may view', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    $first = lessonWith(body(imagePart($file)));

    // The colleague did not upload it, and may view the course it is used in.
    $second = lessonWith(body(imagePart($file)), 'Copied', $this->colleague);

    expect(linkedImages($first))->toBe([$file->public_id])
        ->and(linkedImages($second))->toBe([$file->public_id]);
});

it('refuses an image the lesson may not use and saves nothing', function (Closure $image) {
    $lesson = lessonWith(body(paragraph('Before')));
    $body = body(paragraph('After'), imagePart($image()));

    expect(fn () => saveBody($lesson, $body))
        ->toThrow(LessonImageNotUsable::class, 'The lesson holds an image that cannot be used here. Remove it and try again.')
        ->and(fn () => lessonWith($body, 'New lesson'))->toThrow(LessonImageNotUsable::class);

    expect($lesson->fresh()->body)->toBe(body(paragraph('Before')))
        ->and(DB::table('lessons')->count())->toBe(1)
        ->and(DB::table('lesson_images')->count())->toBe(0);
})->with([
    'an image of another organization' => [fn () => lessonImageFile(Organization::factory()->create())],
    'an image that does not exist' => [fn () => '01JABCDEFGHJKMNPQRSTVWXYZ0'],
    'another editor\'s image no lesson uses yet' => [fn () => lessonImageFile(test()->organization, test()->colleague)],
    'an image that was found infected' => [fn () => lessonImageFile(test()->organization, test()->teacher, 'infected')],
    'an image that was rejected' => [fn () => lessonImageFile(test()->organization, test()->teacher, 'rejected')],
    'a file with another purpose' => [fn () => lessonImageFile(test()->organization, test()->teacher, 'clean', ['purpose' => 'organization_logo'])],
]);

it('accepts 30 images and refuses a 31st', function () {
    $images = fn (int $count): array => body(...array_map(
        fn (): array => imagePart(lessonImageFile($this->organization, $this->teacher)),
        range(1, $count),
    ));

    expect(linkedImages(lessonWith($images(30))))->toHaveCount(30)
        ->and(fn () => lessonWith($images(31), 'Too many'))->toThrow(OutlineLimitExceeded::class, 'A lesson can have at most :max images.');
});

it('keeps an image taken out of the body while a kept revision uses it, then hands it to the file cleanup', function () {
    Carbon::setTestNow('2027-03-10 02:15:00');

    $file = lessonImageFile($this->organization, $this->teacher, 'clean', ['created_at' => now()->subHours(25)]);
    $lesson = lessonWith(body(paragraph('With'), imagePart($file)));

    saveBody($lesson, body(paragraph('Without')));
    app(FileRetention::class)->run();

    // Out of the body, and still there for the revision that had it.
    expect(linkedImages($lesson))->toBe([])
        ->and(freshFile($file)?->attached_at)->not->toBeNull();

    // Fifty more saves push that revision out of the ones a lesson keeps.
    foreach (range(1, 50) as $save) {
        saveBody($lesson, body(paragraph("Without {$save}")));
    }

    expect(freshFile($file)->attached_at)->toBeNull();

    app(FileRetention::class)->run();

    expect(freshFile($file))->toBeNull()
        ->and(Storage::disk('files')->exists($file->path))->toBeFalse();

    Carbon::setTestNow();
});

it('keeps an image another lesson still uses', function () {
    Carbon::setTestNow('2027-03-10 02:15:00');

    $file = lessonImageFile($this->organization, $this->teacher, 'clean', ['created_at' => now()->subDays(3)]);
    $first = lessonWith(body(imagePart($file)));
    $second = lessonWith(body(imagePart($file)), 'Second');

    saveBody($first, body(paragraph('Without')));
    app(FileRetention::class)->run();

    expect(freshFile($file)?->attached_at)->not->toBeNull()
        ->and(linkedImages($second))->toBe([$file->public_id]);

    Carbon::setTestNow();
});

it('releases the images of a deleted lesson, module or course', function (Closure $delete) {
    $file = lessonImageFile($this->organization, $this->teacher);
    $lesson = lessonWith(body(imagePart($file)));

    withinOrganization($this->organization, fn () => $delete($lesson));

    expect(DB::table('lesson_images')->count())->toBe(0)
        ->and(DB::table('lessons')->count())->toBe(0)
        ->and(freshFile($file)->attached_at)->toBeNull();
})->with([
    'lesson' => [fn (Lesson $lesson) => app(DeleteLesson::class)->handle(test()->teacher, test()->organization, test()->course, $lesson)],
    'module' => [fn () => app(DeleteModule::class)->handle(test()->teacher, test()->organization, test()->course, test()->module)],
    'course' => [fn () => app(DeleteCourse::class)->handle(test()->teacher, test()->organization, test()->course)],
]);

it('records that the body changed and none of its content', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    $lesson = lessonWith(body(paragraph('Old text.')));

    saveBody($lesson, body(paragraph('New secret text.'), imagePart($file, ['alt' => 'Secret diagram'])));

    $entry = auditEntries($this->organization, AuditAction::LessonUpdated)->sole();

    expect($entry->changes)->toBe(['body' => 'changed'])
        ->and(json_encode($entry))->not->toContain('secret')
        ->and(json_encode($entry))->not->toContain('Secret diagram')
        ->and(json_encode($entry))->not->toContain($file->public_id);
});

it('records nothing when the same body is saved again', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    $body = body(paragraph('Same.'), imagePart($file, ['width' => 640, 'height' => 480]));
    $lesson = lessonWith($body);

    // The same document with its keys in another order.
    $reordered = body(
        ['content' => [['text' => 'Same.', 'type' => 'text']], 'type' => 'paragraph'],
        ['attrs' => ['height' => 480, 'width' => 640, 'decorative' => false, 'alt' => 'A drill press', 'file' => $file->public_id], 'type' => 'image'],
    );

    saveBody($lesson->fresh(), $reordered);

    expect(auditEntries($this->organization, AuditAction::LessonUpdated))->toHaveCount(0)
        ->and(linkedImages($lesson))->toBe([$file->public_id]);
});

it('records a change to an image\'s alternative text as a changed body', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    $lesson = lessonWith(body(imagePart($file)));

    saveBody($lesson->fresh(), body(imagePart($file, ['alt' => 'A pillar drill'])));

    expect(auditEntries($this->organization, AuditAction::LessonUpdated)->sole()->changes)->toBe(['body' => 'changed']);
});

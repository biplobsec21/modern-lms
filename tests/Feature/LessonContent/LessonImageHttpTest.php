<?php

declare(strict_types=1);

/*
 * Images for lesson bodies over HTTP (CRS-06, RES-07, RES-09, SEC-08,
 * TEN-02; openspec: lesson-content, "Uploading lesson images", "Who sees
 * lesson images", "Images that are not clean").
 */

use App\Actions\Files\CheckFile;
use App\Domain\Files\FilePurpose;
use App\Enums\ScanState;
use App\Enums\SystemRole;
use App\Models\Lesson;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Support\Files\FileUrls;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeFileScanner;
use Tests\Support\FileSamples;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    Storage::fake('files');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher, 'colleague' => $this->colleague,
        'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->course = createCourse($this->teacher, $this->organization, ['instructors' => [$this->colleague->public_id]]);
    $this->module = addModule($this->teacher, $this->organization, $this->course, 'Basics');
});

function imagesUrl(string $name, array $query = []): string
{
    return route("organization.courses.lesson-images.{$name}", ['organization' => test()->organization, 'course' => test()->course, ...$query]);
}

function imageLink(MediaFile $file, ?Organization $organization = null): string
{
    return app(FileUrls::class)->download($organization ?? test()->organization, $file);
}

/**
 * A lesson of the test course that uses the file.
 */
function lessonUsing(MediaFile $file): Lesson
{
    return addLesson(test()->teacher, test()->organization, test()->course, test()->module, ['body' => body(imagePart($file))]);
}

it('stores an upload in quarantine and shows it once it is clean', function () {
    Queue::fake();
    FakeFileScanner::install()->reportsClean();

    $response = $this->actingAs($this->teacher)
        ->postJson(imagesUrl('store'), ['image' => FileSamples::upload(FileSamples::jpegWithExif(), 'Bench Photo.jpg')])
        ->assertCreated()
        ->assertJson(['state' => 'pending', 'url' => null]);

    $file = withinOrganization($this->organization, fn () => MediaFile::query()->sole());

    expect($response->json('id'))->toBe($file->public_id)
        ->and($file->purpose)->toBe(FilePurpose::LessonImage)
        ->and($file->uploaded_by)->toBe($this->teacher->id)
        ->and($file->original_name)->toBe('Bench Photo.jpg')
        ->and($file->scan_state)->toBe(ScanState::Pending)
        ->and($file->path)->toContain('/lesson-images/');

    // In quarantine nobody is given the bytes, the uploader included.
    $this->getJson(imagesUrl('index', ['ids' => [$file->public_id]]))
        ->assertOk()
        ->assertExactJson(['images' => [$file->public_id => ['state' => 'pending', 'url' => null]]]);
    $this->get(imageLink($file))->assertForbidden();

    $before = $file->checksum;
    withinOrganization($this->organization, fn () => app(CheckFile::class)->handle($file));

    $status = $this->getJson(imagesUrl('index', ['ids' => [$file->public_id]]))->assertOk()->json("images.{$file->public_id}");

    expect($status['state'])->toBe('ready')
        // Saved again without its metadata.
        ->and($file->fresh()->checksum)->not->toBe($before);

    $this->get($status['url'])
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('refuses a type that is not allowed, with the reason, and stores nothing', function (Closure $upload) {
    $this->actingAs($this->teacher)
        ->postJson(imagesUrl('store'), ['image' => $upload()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    expect(DB::table('media_files')->count())->toBe(0)
        ->and(Storage::disk('files')->allFiles())->toBe([]);
})->with([
    'an SVG image' => [fn () => FileSamples::upload(FileSamples::svg(), 'diagram.svg')],
    'an HTML file named .png' => [fn () => FileSamples::upload(FileSamples::html(), 'diagram.png')],
    'a program' => [fn () => FileSamples::upload(FileSamples::executable(), 'tool.png')],
    'a PNG named .jpg' => [fn () => FileSamples::upload(FileSamples::png(), 'photo.jpg')],
]);

it('refuses an image over 5 MB and states the limit', function () {
    $this->actingAs($this->teacher)
        ->postJson(imagesUrl('store'), ['image' => FileSamples::upload(str_pad(FileSamples::png(), 5 * 1024 * 1024 + 1, "\0"), 'huge.png')])
        ->assertUnprocessable()
        ->assertJsonPath('errors.image.0', fn (string $message): bool => str_contains($message, '5 MB'));

    expect(DB::table('media_files')->count())->toBe(0);
});

it('refuses a request without a file', function () {
    $this->actingAs($this->teacher)->postJson(imagesUrl('store'), [])->assertUnprocessable()->assertJsonValidationErrors('image');
});

it('refuses an upload from anyone who may not edit the course', function (string $person) {
    $this->actingAs($this->{$person})
        ->postJson(imagesUrl('store'), ['image' => FileSamples::upload(FileSamples::png(), 'photo.png')])
        ->assertForbidden();

    expect(DB::table('media_files')->count())->toBe(0);
})->with(['assessor', 'learner']);

it('lets another instructor of the course upload', function () {
    Queue::fake();

    $this->actingAs($this->colleague)
        ->postJson(imagesUrl('store'), ['image' => FileSamples::upload(FileSamples::webp(), 'photo.webp')])
        ->assertCreated();
});

it('shows a clean image used by a lesson to whoever may view the course', function (string $person) {
    $file = lessonImageFile($this->organization, $this->teacher);
    lessonUsing($file);

    $this->actingAs($this->{$person})->get(imageLink($file))->assertOk()->assertHeader('Content-Type', 'image/png');

    $this->getJson(imagesUrl('index', ['ids' => [$file->public_id]]))
        ->assertOk()
        ->assertJsonPath("images.{$file->public_id}.state", 'ready');
})->with(['teacher', 'colleague', 'assessor']);

it('refuses a lesson image to a member who may not view courses', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    lessonUsing($file);

    $this->actingAs($this->learner)->get(imageLink($file))->assertForbidden();
    $this->getJson(imagesUrl('index', ['ids' => [$file->public_id]]))->assertForbidden();
});

it('answers "not found" to a member of another organization', function () {
    $file = lessonImageFile($this->organization, $this->teacher);
    lessonUsing($file);

    $other = Organization::factory()->create();
    $outsider = organizationUser($other, SystemRole::Teacher);

    $this->actingAs($outsider)->get(imageLink($file))->assertNotFound();
    // A link forged inside the outsider's own organization finds no file there.
    $this->get(imageLink($file, $other))->assertNotFound();
});

it('shows an image no lesson uses yet to its uploader only', function () {
    $file = lessonImageFile($this->organization, $this->teacher);

    $this->actingAs($this->teacher)->get(imageLink($file))->assertOk();
    $this->actingAs($this->colleague)->get(imageLink($file))->assertForbidden();
    $this->actingAs($this->assessor)->get(imageLink($file))->assertForbidden();
});

it('answers the same for an image a person may not see and one that does not exist', function () {
    $hidden = lessonImageFile($this->organization, $this->teacher);
    $foreign = lessonImageFile(Organization::factory()->create());
    $missing = '01JABCDEFGHJKMNPQRSTVWXYZ0';
    $unavailable = ['state' => 'unavailable', 'url' => null];

    $this->actingAs($this->colleague)
        ->getJson(imagesUrl('index', ['ids' => [$hidden->public_id, $foreign->public_id, $missing]]))
        ->assertOk()
        ->assertExactJson(['images' => [$hidden->public_id => $unavailable, $foreign->public_id => $unavailable, $missing => $unavailable]]);
});

it('never serves an image that is not clean', function (string $state, string $reported) {
    $file = lessonImageFile($this->organization, $this->teacher, 'pending');
    lessonUsing($file);
    withinOrganization($this->organization, fn () => $file->forceFill(['scan_state' => $state])->save());

    $this->actingAs($this->assessor)->get(imageLink($file))->assertForbidden();
    $this->getJson(imagesUrl('index', ['ids' => [$file->public_id]]))
        ->assertOk()
        ->assertExactJson(['images' => [$file->public_id => ['state' => $reported, 'url' => null]]]);
})->with([
    'still being checked' => ['pending', 'pending'],
    'found infected' => ['infected', 'refused'],
    'rejected' => ['rejected', 'refused'],
]);

it('answers with an empty map when no image is named, and refuses more than 30', function () {
    $this->actingAs($this->teacher)->getJson(imagesUrl('index'))->assertOk()->assertExactJson(['images' => []]);

    $ids = array_map(fn (int $i): string => sprintf('01JABCDEFGHJKMNPQRSTVWXY%02d', $i), range(10, 40));

    $this->getJson(imagesUrl('index', ['ids' => $ids]))->assertUnprocessable();
});

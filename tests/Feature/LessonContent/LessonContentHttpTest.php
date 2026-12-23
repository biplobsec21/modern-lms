<?php

declare(strict_types=1);

/*
 * A lesson's rich-text body over HTTP (CRS-06, CRS-21, A11Y-09; openspec:
 * lesson-content, "Lesson body is rich text", "Existing lesson text is
 * kept", "Images that are not clean", "Accessibility report for a lesson";
 * rich-text, "Documents are cleaned again when shown", "The check runs
 * while authoring").
 */

use App\Models\Lesson;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('files');

    [
        'organization' => $this->organization, 'teacher' => $this->teacher,
        'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->course = createCourse($this->teacher, $this->organization);
    $this->module = addModule($this->teacher, $this->organization, $this->course, 'Basics');
});

function contentUrl(string $name, array $extra = []): string
{
    return route("organization.courses.lessons.{$name}", ['organization' => test()->organization, 'course' => test()->course, ...$extra]);
}

/**
 * The lesson form as the editor sends it: the body as JSON text.
 *
 * @param  array<string, mixed>|string|null  $body
 * @return array<string, mixed>
 */
function contentForm(array|string|null $body, string $title = 'Workshop rules'): array
{
    return [
        'title' => $title, 'type' => 'text', 'estimated_minutes' => null, 'objectives' => [],
        'body' => is_array($body) ? json_encode($body) : $body, 'instructor_guidance' => null, 'url' => null,
    ];
}

function lessonNamed(string $title): ?Lesson
{
    return withinOrganization(test()->organization, fn () => Lesson::query()->where('title', $title)->first());
}

/**
 * @return array<string, mixed>
 */
function tableWithoutHeaders(): array
{
    return ['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [['type' => 'tableCell', 'content' => [paragraph('Drill')]]]]]];
}

it('saves the body the editor sends and shows it to an assessor', function () {
    $document = body(
        ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Safety']]],
        ['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [paragraph('Goggles')]]]],
        paragraph('Area: '),
        ['type' => 'formulaBlock', 'attrs' => ['latex' => '\frac{a}{b}']],
    );

    $this->actingAs($this->teacher)
        ->post(contentUrl('store', ['module' => $this->module]), contentForm($document))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $lesson = lessonNamed('Workshop rules');

    expect($lesson->body)->toBe($document);

    $this->actingAs($this->assessor)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('lesson.body', $document)
            ->where('lesson.images', [])
            ->where('lesson.issues', null));
});

it('saves a crafted body without what is not allowed', function () {
    $crafted = body(
        ['type' => 'paragraph', 'attrs' => ['onclick' => 'x()'], 'content' => [['type' => 'text', 'text' => 'Kept', 'marks' => [['type' => 'colour']]]]],
        ['type' => 'iframe', 'attrs' => ['src' => 'https://example.org']],
    );

    $this->actingAs($this->teacher)
        ->post(contentUrl('store', ['module' => $this->module]), contentForm($crafted))
        ->assertSessionHasNoErrors();

    expect(lessonNamed('Workshop rules')->body)->toBe(body(paragraph('Kept')));
});

it('refuses a body it cannot use, on the body field, and saves nothing', function (Closure $body, string $message) {
    $this->actingAs($this->teacher)
        ->from(contentUrl('create', ['module' => $this->module]))
        ->post(contentUrl('store', ['module' => $this->module]), contentForm($body()))
        ->assertSessionHasErrors(['body' => $message]);

    expect(DB::table('lessons')->count())->toBe(0);
})->with([
    'markup in place of a document' => [fn () => '<p>Hello</p>', 'The content could not be read. Reload the page and try again.'],
    'another kind of JSON' => [fn () => '"Hello"', 'The content could not be read. Reload the page and try again.'],
    'a document with another root' => [fn () => ['type' => 'paragraph'], 'The content could not be read. Reload the page and try again.'],
    'text beyond the limit' => [fn () => body(paragraph(str_repeat('a', 100_001))), 'The text can be at most 100000 characters.'],
    'a table with 21 columns' => [
        fn () => body(['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => array_fill(0, 21, ['type' => 'tableCell', 'content' => [paragraph('x')]])]]]),
        'A table can have at most 20 columns.',
    ],
    'an image that does not exist' => [fn () => body(imagePart('01JABCDEFGHJKMNPQRSTVWXYZ0')), 'The lesson holds an image that cannot be used here. Remove it and try again.'],
    'an image of another organization' => [
        fn () => body(imagePart(lessonImageFile(Organization::factory()->create()))),
        'The lesson holds an image that cannot be used here. Remove it and try again.',
    ],
]);

it('treats an empty editor as no body', function (?string $sent) {
    $this->actingAs($this->teacher)
        ->post(contentUrl('store', ['module' => $this->module]), contentForm($sent))
        ->assertSessionHasNoErrors();

    expect(lessonNamed('Workshop rules')->body)->toBeNull();
})->with(['nothing' => [null], 'an empty field' => [''], 'an empty document' => ['{"type":"doc","content":[{"type":"paragraph"}]}']]);

it('cleans a stored body again on its way to the page', function () {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['body' => body(paragraph('Kept'))]);

    // Written past the Action, as an older version or a mistake might.
    DB::table('lessons')->where('id', $lesson->id)->update(['body' => json_encode(body(
        paragraph('Kept'),
        ['type' => 'script', 'content' => [paragraph('alert(1)')]],
        ['type' => 'paragraph', 'attrs' => ['style' => 'x'], 'content' => [['type' => 'text', 'text' => '<script>alert(1)</script>', 'marks' => [['type' => 'blink']]]]],
    ))]);

    $this->actingAs($this->assessor)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('lesson.body', body(paragraph('Kept'), paragraph('<script>alert(1)</script>'))));
});

it('shows a stored body that cannot be read as no content', function () {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['body' => body(paragraph('Kept'))]);

    DB::table('lessons')->where('id', $lesson->id)->update(['body' => json_encode(['type' => 'something-else'])]);

    $this->actingAs($this->assessor)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('lesson.body', null));
});

it('tells the page where each image of the body stands', function () {
    $ready = lessonImageFile($this->organization, $this->teacher);
    $pending = lessonImageFile($this->organization, $this->teacher, 'pending');
    $failing = lessonImageFile($this->organization, $this->teacher, 'pending');

    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, [
        'body' => body(imagePart($ready), imagePart($pending), paragraph('Between'), imagePart($failing, ['alt' => 'Wiring diagram'])),
    ]);

    // Found infected after the lesson was saved.
    withinOrganization($this->organization, fn () => $failing->forceFill(['scan_state' => 'infected'])->save());

    $this->actingAs($this->assessor)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where("lesson.images.{$ready->public_id}.state", 'ready')
            ->where("lesson.images.{$ready->public_id}.url", fn (string $url): bool => str_contains($url, "/files/{$ready->public_id}") && str_contains($url, 'signature='))
            ->where("lesson.images.{$pending->public_id}", ['state' => 'pending', 'url' => null])
            ->where("lesson.images.{$failing->public_id}", ['state' => 'refused', 'url' => null])
            ->where('lesson.issues', null));

    // The editor is told about the image that failed.
    $this->actingAs($this->teacher)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertInertia(fn (Assert $page) => $page->where('lesson.issues', [[
            'code' => 'image_refused',
            'message' => 'This image failed the safety check and was removed. Take it out or upload another.',
            'path' => [3],
            'excerpt' => 'Wiring diagram',
        ]]));
});

it('shows the accessibility report to an editor and not to a viewer', function () {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, [
        'body' => body(paragraph('Tools'), tableWithoutHeaders()),
    ]);

    $expected = [[
        'code' => 'table_headers_missing',
        'message' => 'This table has no header cells. Add a header row or column.',
        'path' => [1],
        'excerpt' => 'Drill',
    ]];

    foreach (['show', 'edit'] as $page) {
        $this->actingAs($this->teacher)
            ->get(contentUrl($page, ['lesson' => $lesson]))
            ->assertOk()
            ->assertInertia(fn (Assert $inertia) => $inertia->where('lesson.issues', $expected));
    }

    $this->actingAs($this->assessor)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertInertia(fn (Assert $page) => $page->where('lesson.issues', null)->where('can.update', false));
});

it('reports no problems as an empty list for an editor', function () {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['body' => body(paragraph('Fine.'))]);

    $this->actingAs($this->teacher)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertInertia(fn (Assert $page) => $page->where('lesson.issues', []));
});

it('gives the report in the reader\'s language', function () {
    $this->organization->forceFill(['locale' => 'bn'])->save();
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module, ['body' => body(tableWithoutHeaders())]);

    $this->actingAs($this->teacher)
        ->get(contentUrl('show', ['lesson' => $lesson]))
        ->assertInertia(fn (Assert $page) => $page->where('lesson.issues.0.message', 'এই টেবিলে কোনো শিরোনাম ঘর নেই। একটি শিরোনাম সারি বা কলাম যোগ করুন।'));
});

it('checks a draft without storing anything', function () {
    $draft = body(
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'here', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'https://example.org/guide']]]]]],
        ['type' => 'script', 'content' => [paragraph('ignored')]],
        tableWithoutHeaders(),
    );

    $this->actingAs($this->teacher)
        ->postJson(contentUrl('check'), ['document' => $draft])
        ->assertOk()
        ->assertExactJson(['issues' => [
            ['code' => 'link_text_generic', 'message' => 'This link text does not say where the link goes. Describe the destination.', 'path' => [0, 0], 'excerpt' => 'here'],
            // The part that is not allowed is gone, so the table is second.
            ['code' => 'table_headers_missing', 'message' => 'This table has no header cells. Add a header row or column.', 'path' => [1], 'excerpt' => 'Drill'],
        ]]);

    $this->postJson(contentUrl('check'), ['document' => body(paragraph('Fine.'))])->assertOk()->assertExactJson(['issues' => []]);
    $this->postJson(contentUrl('check'), ['document' => null])->assertOk()->assertExactJson(['issues' => []]);

    expect(DB::table('lessons')->count())->toBe(0);
});

it('answers a draft it cannot read with the reason', function () {
    $this->actingAs($this->teacher)
        ->postJson(contentUrl('check'), ['document' => '<p>Hello</p>'])
        ->assertUnprocessable()
        ->assertExactJson(['message' => 'The content could not be read. Reload the page and try again.']);

    $this->postJson(contentUrl('check'), ['document' => body(paragraph(str_repeat('a', 100_001)))])
        ->assertUnprocessable()
        ->assertExactJson(['message' => 'The text can be at most 100000 characters.']);
});

it('refuses the draft check to anyone who may not edit the course', function (string $person) {
    $this->actingAs($this->{$person})->postJson(contentUrl('check'), ['document' => body(paragraph('x'))])->assertForbidden();
})->with(['assessor', 'learner']);

it('tells the lesson form what the editor may offer', function () {
    $lesson = addLesson($this->teacher, $this->organization, $this->course, $this->module);

    foreach ([contentUrl('create', ['module' => $this->module]), contentUrl('edit', ['lesson' => $lesson])] as $url) {
        $this->actingAs($this->teacher)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('editor.image', [
                'maxBytes' => 5 * 1024 * 1024, 'maxDimension' => 4096, 'maxCount' => 30,
                'types' => ['image/png', 'image/jpeg', 'image/webp'], 'typesLabel' => 'PNG, JPEG, WebP',
            ])
            ->where('editor.languages.0', ['code' => 'en', 'label' => 'English'])
            ->where('editor.languages.1', ['code' => 'bn', 'label' => 'বাংলা']));
    }
});

it('keeps the text of a body written before rich text, one paragraph per line', function () {
    $migration = require database_path('migrations/2026_12_23_000400_make_lesson_body_a_document.php');

    $document = $migration->document("Wear goggles.\nTie back long hair.");

    expect($document)->toBe(body(paragraph('Wear goggles.'), paragraph('Tie back long hair.')))
        // A lesson that had no body, or only blank lines, still has none.
        ->and($migration->document(''))->toBeNull()
        ->and($migration->document(" \n\n "))->toBeNull()
        // Rolling back keeps the text.
        ->and($migration->text($document))->toBe("Wear goggles.\nTie back long hair.")
        ->and($migration->text(null))->toBe('');
});

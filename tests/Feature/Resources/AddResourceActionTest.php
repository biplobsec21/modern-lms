<?php

declare(strict_types=1);

/*
 * Adding a resource to the library (openspec: resource-library, "Kinds of
 * resource", "Resource details", "Version details", "Accepted files",
 * "Rights", "Library changes are audited").
 */

use App\Actions\Resources\AddResource;
use App\Actions\Resources\ResourceData;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Domain\Resources\InvalidResource;
use App\Enums\AuditAction;
use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Enums\ScanState;
use App\Enums\SystemRole;
use App\Jobs\Files\CheckStoredFile;
use App\Models\Course;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\ResourceVersion;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FileSamples;

beforeEach(function () {
    Storage::fake('files');
    Queue::fake();
    $this->organization = Organization::factory()->create();
    $this->teacher = User::factory()->create(['name' => 'Tara Teacher']);
    $this->organization->addMember($this->teacher, SystemRole::Teacher);
});

function addResource(User $actor, Organization $organization, ResourceKind $kind, array $data = [], ?UploadedFile $upload = null): LibraryResource
{
    return withinOrganization($organization, fn () => app(AddResource::class)->handle(
        $actor, $organization, $kind, new ResourceData(...['title' => 'Torque table', ...$data]), $upload,
    ));
}

function libraryCounts(Organization $organization): array
{
    return withinOrganization($organization, fn () => [
        LibraryResource::query()->count(), ResourceVersion::query()->count(), MediaFile::query()->count(), Tag::query()->count(),
    ]);
}

it('adds a file with version 1, pending its check', function () {
    $resource = addResource($this->teacher, $this->organization, ResourceKind::File, [
        'title' => '  Torque   table ', 'author' => 'R. Hossain', 'description' => " Values for M6 to M20.\n", 'language' => 'en',
        'audience' => 'Level 2 learners', 'rightsNote' => 'Written by our staff. Internal use only.', 'tags' => ['Welding', 'safety'],
        'label' => '3rd edition', 'publishedOn' => '2026-03-12', 'identifier' => 'TC-114',
    ], FileSamples::upload(FileSamples::pdf(), 'Torque table.pdf'));

    withinOrganization($this->organization, function () use ($resource) {
        $resource = LibraryResource::query()->with(['currentVersion.file', 'tags', 'versions'])->findOrFail($resource->id);
        $version = $resource->currentVersion;
        $file = $version->file;

        expect($resource->only(['title', 'author', 'description', 'language', 'audience', 'rights_note', 'added_by', 'lock_version']))->toBe([
            'title' => 'Torque table', 'author' => 'R. Hossain', 'description' => 'Values for M6 to M20.', 'language' => 'en',
            'audience' => 'Level 2 learners', 'rights_note' => 'Written by our staff. Internal use only.', 'added_by' => $this->teacher->id, 'lock_version' => 1,
        ])
            ->and($resource->kind)->toBe(ResourceKind::File)
            ->and($resource->type)->toBe(ResourceType::Pdf)
            ->and($resource->archived_at)->toBeNull()
            ->and($resource->versions)->toHaveCount(1)
            ->and($resource->tags->pluck('name')->all())->toBe(['safety', 'Welding'])
            ->and($version->only(['number', 'label', 'identifier', 'file_name', 'file_extension', 'file_size', 'url', 'note', 'created_by']))->toBe([
                'number' => 1, 'label' => '3rd edition', 'identifier' => 'TC-114', 'file_name' => 'Torque table.pdf', 'file_extension' => 'pdf',
                'file_size' => strlen(FileSamples::pdf()), 'url' => null, 'note' => null, 'created_by' => $this->teacher->id,
            ])
            ->and($version->published_on->toDateString())->toBe('2026-03-12')
            ->and($file->purpose)->toBe(FilePurpose::Resource)
            ->and($file->scan_state)->toBe(ScanState::Pending)
            ->and($file->attached_at)->not->toBeNull()
            ->and($file->uploaded_by)->toBe($this->teacher->id);

        Storage::disk('files')->assertExists($file->path);
    });

    Queue::assertPushed(CheckStoredFile::class, 1);
});

it('leaves nothing behind when the surrounding work is rolled back', function () {
    try {
        DB::transaction(function () {
            addResource($this->teacher, $this->organization, ResourceKind::File, ['rightsNote' => 'Ours.'], FileSamples::upload(FileSamples::pdf(), 'a.pdf'));

            throw new RuntimeException('rolled back');
        });
    } catch (RuntimeException) {
    }

    expect(libraryCounts($this->organization))->toBe([0, 0, 0, 0])
        ->and(Storage::disk('files')->allFiles())->toBe([]);
});

it('files each kind of file under its type', function (Closure $bytes, string $name, ResourceType $type) {
    $resource = addResource($this->teacher, $this->organization, ResourceKind::File, ['rightsNote' => 'Ours.'], FileSamples::upload($bytes(), $name));

    expect($resource->type)->toBe($type);
})->with([
    'a document' => [fn () => FileSamples::office('docx'), 'handout.docx', ResourceType::Document],
    'a workbook' => [fn () => FileSamples::office('xlsx'), 'marks.xlsx', ResourceType::Spreadsheet],
    'slides' => [fn () => FileSamples::office('pptx'), 'slides.pptx', ResourceType::Presentation],
    'an image' => [fn () => FileSamples::png(), 'diagram.png', ResourceType::Image],
    'text' => [fn () => FileSamples::text(), 'checklist.txt', ResourceType::Document],
]);

it('adds a link with its address and no file', function () {
    $resource = addResource($this->teacher, $this->organization, ResourceKind::Link, ['title' => 'Safety guide', 'url' => ' https://example.org/safety-guide ']);

    withinOrganization($this->organization, function () use ($resource) {
        $version = $resource->currentVersion()->firstOrFail();

        expect($resource->kind)->toBe(ResourceKind::Link)
            ->and($resource->type)->toBe(ResourceType::Link)
            ->and($resource->rights_note)->toBeNull()
            ->and($version->url)->toBe('https://example.org/safety-guide')
            ->and($version->media_file_id)->toBeNull()
            ->and($version->file_name)->toBeNull();
    });

    Queue::assertNothingPushed();
    expect(libraryCounts($this->organization)[2])->toBe(0);
});

it('adds a catalog reference with its ISBN and nothing to open', function () {
    $resource = addResource($this->teacher, $this->organization, ResourceKind::Reference, [
        'title' => 'Welding Principles', 'identifier' => '978-0-13-468599-1', 'url' => 'https://example.org/ignored',
    ], FileSamples::upload(FileSamples::pdf(), 'ignored.pdf'));

    withinOrganization($this->organization, function () use ($resource) {
        $version = $resource->currentVersion()->firstOrFail();

        expect($resource->type)->toBe(ResourceType::Reference)
            ->and($version->identifier)->toBe('978-0-13-468599-1')
            ->and($version->url)->toBeNull()
            ->and($version->media_file_id)->toBeNull();
    });

    expect(libraryCounts($this->organization)[2])->toBe(0);
});

it('stores nothing when the details are refused', function (ResourceKind $kind, array $data, bool $withFile, string $message) {
    $upload = $withFile ? FileSamples::upload(FileSamples::pdf(), 'a.pdf') : null;

    expect(fn () => addResource($this->teacher, $this->organization, $kind, $data, $upload))->toThrow(InvalidResource::class, $message);
    expect(libraryCounts($this->organization))->toBe([0, 0, 0, 0])
        ->and(Storage::disk('files')->allFiles())->toBe([])
        ->and(auditEntries($this->organization))->toHaveCount(0);

    Queue::assertNothingPushed();
})->with([
    'a file without a rights note' => [ResourceKind::File, [], true, InvalidResource::RIGHTS_NOTE],
    'a file resource without a file' => [ResourceKind::File, ['rightsNote' => 'Ours.'], false, InvalidResource::FILE],
    'a reference without a number' => [ResourceKind::Reference, [], false, InvalidResource::IDENTIFIER],
    'a link without an address' => [ResourceKind::Link, [], false, InvalidResource::ADDRESS],
    'a link with a script address' => [ResourceKind::Link, ['url' => 'javascript:alert(1)'], false, InvalidResource::ADDRESS],
    'no title' => [ResourceKind::Link, ['title' => '   ', 'url' => 'https://example.org'], false, InvalidResource::TITLE],
    'an unlisted language' => [ResourceKind::Link, ['language' => 'xx', 'url' => 'https://example.org'], false, InvalidResource::LANGUAGE],
    'a date that does not exist' => [ResourceKind::Link, ['publishedOn' => '2026-02-30', 'url' => 'https://example.org'], false, InvalidResource::DATE],
]);

it('stores nothing when the file is refused', function (Closure $bytes, string $name, string $reason) {
    try {
        addResource($this->teacher, $this->organization, ResourceKind::File, ['rightsNote' => 'Ours.', 'tags' => ['Welding']], FileSamples::upload($bytes(), $name));
        $this->fail('The upload was accepted.');
    } catch (UploadRefused $refused) {
        expect($refused->reason)->toBe($reason);
    }

    expect(libraryCounts($this->organization))->toBe([0, 0, 0, 0])
        ->and(Storage::disk('files')->allFiles())->toBe([]);
})->with([
    'an archive' => [fn () => FileSamples::zip(), 'files.zip', UploadRefused::TYPE_REFUSED],
    'a macro-enabled document' => [fn () => FileSamples::office('docx', ['parts' => ['word/vbaProject.bin' => 'x']]), 'letter.docx', UploadRefused::DOCUMENT_MACROS],
    'a PDF named as a document' => [fn () => FileSamples::pdf(), 'report.docx', UploadRefused::NAME_MISMATCH],
]);

it('uses a tag that already exists, whatever its case, and creates the others once', function () {
    $course = Course::factory()->create(['organization_id' => $this->organization->id]);
    $welding = withinOrganization($this->organization, function () use ($course) {
        $tag = Tag::query()->create(['name' => 'Welding']);
        $course->tags()->attach($tag->id, ['organization_id' => $this->organization->id]);

        return $tag;
    });

    $resource = addResource($this->teacher, $this->organization, ResourceKind::Link, ['url' => 'https://example.org', 'tags' => ['welding', ' Welding ', 'New  tag']]);

    withinOrganization($this->organization, function () use ($resource, $welding) {
        expect(Tag::query()->orderBy('name')->pluck('name')->all())->toBe(['New tag', 'Welding'])
            ->and($resource->tags()->pluck('tags.id')->all())->toContain($welding->id)
            ->and($resource->tags()->count())->toBe(2);
    });
});

it('audits the new resource with its details and without its long text', function () {
    $resource = addResource($this->teacher, $this->organization, ResourceKind::Link, [
        'title' => 'Safety guide', 'url' => 'https://example.org/safety-guide', 'description' => 'A long description.', 'rightsNote' => 'Public page.', 'tags' => ['Welding'],
    ]);

    $entry = auditEntries($this->organization, AuditAction::ResourceCreated)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->subject_type)->toBe('resource')
        ->and($entry->subject_public_id)->toBe($resource->public_id)
        ->and($entry->subject_label)->toBe('Safety guide')
        ->and($entry->changes['title'])->toBe(['from' => null, 'to' => 'Safety guide'])
        ->and($entry->changes['address'])->toBe(['from' => null, 'to' => 'https://example.org/safety-guide'])
        ->and($entry->changes['tags'])->toBe(['added' => ['Welding']])
        ->and($entry->changes['description'])->toBe('changed')
        ->and($entry->changes['rights_note'])->toBe('changed');
});

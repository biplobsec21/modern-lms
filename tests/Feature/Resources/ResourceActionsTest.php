<?php

declare(strict_types=1);

/*
 * Changing, superseding, archiving, restoring and deleting a resource
 * (openspec: resource-library, "Changing details", "Superseding a
 * resource", "Version history", "Archiving and restoring", "Deleting a
 * resource", "Library changes are audited").
 */

use App\Actions\Resources\AddResource;
use App\Actions\Resources\ArchiveResource;
use App\Actions\Resources\DeleteResource;
use App\Actions\Resources\ResourceData;
use App\Actions\Resources\ResourceVersionData;
use App\Actions\Resources\RestoreResource;
use App\Actions\Resources\SupersedeResource;
use App\Actions\Resources\UpdateResource;
use App\Domain\Editing\EditConflict;
use App\Domain\Files\UploadRefused;
use App\Domain\Resources\InvalidResource;
use App\Domain\Resources\ResourceArchived;
use App\Enums\AuditAction;
use App\Enums\ResourceAvailability;
use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Enums\ScanState;
use App\Enums\SystemRole;
use App\Models\Course;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\ResourceTag;
use App\Models\ResourceVersion;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeFileScanner;
use Tests\Support\FileSamples;

beforeEach(function () {
    Storage::fake('files');
    FakeFileScanner::install()->reportsClean();
    $this->organization = Organization::factory()->create();
    $this->teacher = User::factory()->create(['name' => 'Tara Teacher']);
    $this->manager = User::factory()->create(['name' => 'Mona Manager']);
    $this->organization->addMember($this->teacher, SystemRole::Teacher);
    $this->organization->addMember($this->manager, SystemRole::TrainingManager);

    // With the test queue the file check runs as soon as the resource is saved.
    $this->file = withinOrganization($this->organization, fn () => app(AddResource::class)->handle(
        $this->teacher, $this->organization, ResourceKind::File,
        new ResourceData(title: 'Torque table', author: 'R. Hossain', rightsNote: 'Written by our staff.', tags: ['Welding'], label: '1st edition', identifier: 'TC-114'),
        FileSamples::upload(FileSamples::pdf(), 'torque-v1.pdf'),
    ));
    $this->link = withinOrganization($this->organization, fn () => app(AddResource::class)->handle(
        $this->teacher, $this->organization, ResourceKind::Link, new ResourceData(title: 'Safety guide', url: 'https://example.org/v1'),
    ));
    $this->reference = withinOrganization($this->organization, fn () => app(AddResource::class)->handle(
        $this->teacher, $this->organization, ResourceKind::Reference, new ResourceData(title: 'Welding Principles', label: '3rd edition', identifier: '978-0-13-468599-1'),
    ));
});

function freshResource(LibraryResource $resource): LibraryResource
{
    return withinOrganization($resource->organization, fn () => LibraryResource::query()->with(['currentVersion.file', 'versions.file', 'tags'])->findOrFail($resource->id));
}

function updateResource(User $actor, LibraryResource $resource, array $data): LibraryResource
{
    return withinOrganization($resource->organization, fn () => app(UpdateResource::class)->handle(
        $actor, $resource->organization, $resource, new ResourceData(...$data),
    ));
}

function supersede(User $actor, LibraryResource $resource, array $data, ?UploadedFile $upload = null): LibraryResource
{
    return withinOrganization($resource->organization, fn () => app(SupersedeResource::class)->handle(
        $actor, $resource->organization, $resource, new ResourceVersionData(...['note' => 'Fixed the torque table', ...$data]), $upload,
    ));
}

/** The file resource's details as its edit form would send them back unchanged. */
function unchangedFileDetails(array $overrides = []): array
{
    return [
        'title' => 'Torque table', 'author' => 'R. Hossain', 'rightsNote' => 'Written by our staff.', 'tags' => ['Welding'],
        'label' => '1st edition', 'identifier' => 'TC-114', ...$overrides,
    ];
}

// --- Changing details -------------------------------------------------------

it('changes the details and the current version\'s label, date and number', function () {
    updateResource($this->teacher, $this->file, unchangedFileDetails([
        'title' => 'Torque table for M6 to M20', 'tags' => ['Fasteners', 'welding'], 'language' => 'bn',
        'label' => '1st edition, corrected', 'publishedOn' => '2026-03-12', 'identifier' => 'TC-115', 'lockVersion' => 1,
    ]));

    $resource = freshResource($this->file);

    expect($resource->title)->toBe('Torque table for M6 to M20')
        ->and($resource->language)->toBe('bn')
        ->and($resource->lock_version)->toBe(2)
        ->and($resource->tags->pluck('name')->all())->toBe(['Fasteners', 'Welding'])
        ->and($resource->currentVersion->label)->toBe('1st edition, corrected')
        ->and($resource->currentVersion->published_on->toDateString())->toBe('2026-03-12')
        ->and($resource->currentVersion->identifier)->toBe('TC-115')
        ->and($resource->currentVersion->file_name)->toBe('torque-v1.pdf')
        ->and($resource->kind)->toBe(ResourceKind::File);

    $entry = auditEntries($this->organization, AuditAction::ResourceUpdated)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->changes['title'])->toBe(['from' => 'Torque table', 'to' => 'Torque table for M6 to M20'])
        ->and($entry->changes['tags'])->toBe(['added' => ['Fasteners']])
        ->and($entry->changes['catalog_number'])->toBe(['from' => 'TC-114', 'to' => 'TC-115'])
        ->and($entry->changes)->not->toHaveKey('author');
});

it('never changes the address of a link or an earlier version through the details', function () {
    supersede($this->teacher, $this->reference, ['label' => '4th edition', 'identifier' => '978-0-13-999999-9']);

    updateResource($this->teacher, $this->reference, ['title' => 'Welding Principles', 'label' => '4th edition, revised', 'identifier' => '978-0-13-999999-9']);
    updateResource($this->teacher, $this->link, ['title' => 'Safety guide', 'url' => 'https://example.org/changed']);

    $reference = freshResource($this->reference);

    expect($reference->versions->pluck('label', 'number')->all())->toBe([2 => '4th edition, revised', 1 => '3rd edition'])
        ->and($reference->versions->firstWhere('number', 1)->identifier)->toBe('978-0-13-468599-1')
        ->and(freshResource($this->link)->currentVersion->url)->toBe('https://example.org/v1');
});

it('records nothing when nothing changed', function () {
    updateResource($this->teacher, $this->file, unchangedFileDetails(['title' => ' Torque  table ', 'tags' => ['welding'], 'lockVersion' => 1]));

    expect(freshResource($this->file)->lock_version)->toBe(1)
        ->and(auditEntries($this->organization, AuditAction::ResourceUpdated))->toHaveCount(0);
});

it('refuses a save based on an out-of-date copy and keeps the first save', function () {
    updateResource($this->manager, $this->file, unchangedFileDetails(['title' => 'First', 'lockVersion' => 1]));

    expect(fn () => updateResource($this->teacher, $this->file, unchangedFileDetails(['description' => 'Second', 'lockVersion' => 1])))
        ->toThrow(EditConflict::class);

    $resource = freshResource($this->file);

    expect($resource->title)->toBe('First')
        ->and($resource->description)->toBeNull()
        ->and($resource->lock_version)->toBe(2);
});

it('applies the rules of the kind when details change', function () {
    expect(fn () => updateResource($this->teacher, $this->file, unchangedFileDetails(['rightsNote' => ' '])))->toThrow(InvalidResource::class, InvalidResource::RIGHTS_NOTE)
        ->and(fn () => updateResource($this->teacher, $this->reference, ['title' => 'Welding Principles']))->toThrow(InvalidResource::class, InvalidResource::IDENTIFIER)
        ->and(fn () => updateResource($this->teacher, $this->link, ['title' => '']))->toThrow(InvalidResource::class, InvalidResource::TITLE);

    expect(freshResource($this->file)->rights_note)->toBe('Written by our staff.')
        ->and(freshResource($this->reference)->currentVersion->identifier)->toBe('978-0-13-468599-1');
});

// --- Superseding ------------------------------------------------------------

it('gives a file a new version and keeps the earlier one downloadable', function () {
    $first = freshResource($this->file)->currentVersion;

    supersede($this->teacher, $this->file, ['label' => '2nd edition', 'identifier' => 'TC-120', 'lockVersion' => 1], FileSamples::upload(FileSamples::office('docx'), 'torque-v2.docx'));

    $resource = freshResource($this->file);
    $current = $resource->currentVersion;

    expect($resource->versions->pluck('number')->all())->toBe([2, 1])
        ->and($current->number)->toBe(2)
        ->and($current->only(['label', 'identifier', 'file_name', 'note', 'created_by']))->toBe([
            'label' => '2nd edition', 'identifier' => 'TC-120', 'file_name' => 'torque-v2.docx', 'note' => 'Fixed the torque table', 'created_by' => $this->teacher->id,
        ])
        ->and($resource->type)->toBe(ResourceType::Document)
        ->and($resource->lock_version)->toBe(2)
        ->and($current->file->scan_state)->toBe(ScanState::Clean)
        ->and($current->file->attached_at)->not->toBeNull();

    $earlier = $resource->versions->firstWhere('number', 1);

    expect($earlier->only(['label', 'identifier', 'file_name', 'media_file_id']))->toBe([
        'label' => '1st edition', 'identifier' => 'TC-114', 'file_name' => 'torque-v1.pdf', 'media_file_id' => $first->media_file_id,
    ])
        ->and($earlier->updated_at->equalTo($first->updated_at))->toBeTrue()
        ->and(withinOrganization($this->organization, fn () => Gate::forUser($this->manager)->allows('download', [$earlier->file, $this->organization])))->toBeTrue()
        ->and(withinOrganization($this->organization, fn () => Gate::forUser($this->manager)->allows('download', [$current->file, $this->organization])))->toBeTrue();

    $entry = auditEntries($this->organization, AuditAction::ResourceSuperseded)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->reason)->toBe('Fixed the torque table')
        ->and($entry->metadata)->toMatchArray(['version' => 2, 'file' => 'torque-v2.docx', 'version_label' => '2nd edition', 'catalog_number' => 'TC-120']);
});

it('gives a link a new address and a catalog reference a new edition', function () {
    supersede($this->teacher, $this->link, ['note' => 'The guide moved', 'url' => 'https://example.org/v2']);
    supersede($this->teacher, $this->reference, ['note' => 'New edition', 'label' => '4th edition', 'identifier' => '978-0-13-999999-9', 'publishedOn' => '2026-01-10']);

    $link = freshResource($this->link);
    $reference = freshResource($this->reference);

    expect($link->currentVersion->only(['number', 'url']))->toBe(['number' => 2, 'url' => 'https://example.org/v2'])
        ->and($link->versions->firstWhere('number', 1)->url)->toBe('https://example.org/v1')
        ->and($link->type)->toBe(ResourceType::Link)
        ->and($reference->currentVersion->identifier)->toBe('978-0-13-999999-9')
        ->and($reference->versions->firstWhere('number', 1)->identifier)->toBe('978-0-13-468599-1')
        ->and(auditEntries($this->organization, AuditAction::ResourceSuperseded)->pluck('metadata.address')->filter()->values()->all())->toBe(['https://example.org/v2']);
});

it('keeps the current version when superseding is refused', function (Closure $attempt, string $exception) {
    expect(fn () => $attempt($this))->toThrow($exception);

    $file = freshResource($this->file);

    expect($file->versions)->toHaveCount(1)
        ->and($file->currentVersion->file_name)->toBe('torque-v1.pdf')
        ->and($file->lock_version)->toBe(1)
        ->and(freshResource($this->link)->versions)->toHaveCount(1)
        ->and(freshResource($this->reference)->versions)->toHaveCount(1)
        ->and(withinOrganization($this->organization, fn () => MediaFile::query()->count()))->toBe(1)
        ->and(auditEntries($this->organization, AuditAction::ResourceSuperseded))->toHaveCount(0);
})->with([
    'no note' => [fn ($test) => supersede($test->teacher, $test->file, ['note' => '  '], FileSamples::upload(FileSamples::pdf(), 'v2.pdf')), InvalidResource::class],
    'a note that is too long' => [fn ($test) => supersede($test->teacher, $test->file, ['note' => str_repeat('n', 501)], FileSamples::upload(FileSamples::pdf(), 'v2.pdf')), InvalidResource::class],
    'no file' => [fn ($test) => supersede($test->teacher, $test->file, []), InvalidResource::class],
    'a file that is not accepted' => [fn ($test) => supersede($test->teacher, $test->file, [], FileSamples::upload(FileSamples::zip(), 'v2.zip')), UploadRefused::class],
    'a macro-enabled document' => [fn ($test) => supersede($test->teacher, $test->file, [], FileSamples::upload(FileSamples::office('docx', ['parts' => ['word/vbaProject.bin' => 'x']]), 'v2.docx')), UploadRefused::class],
    'a link without a web address' => [fn ($test) => supersede($test->teacher, $test->link, ['url' => 'ftp://example.org']), InvalidResource::class],
    'a reference without a number' => [fn ($test) => supersede($test->teacher, $test->reference, ['label' => '4th edition']), InvalidResource::class],
    'an out-of-date copy' => [fn ($test) => supersede($test->teacher, $test->file, ['lockVersion' => 7], FileSamples::upload(FileSamples::pdf(), 'v2.pdf')), EditConflict::class],
]);

it('refuses the second of two people who supersede from the same copy', function () {
    supersede($this->manager, $this->link, ['note' => 'First', 'url' => 'https://example.org/first', 'lockVersion' => 1]);

    expect(fn () => supersede($this->teacher, $this->link, ['note' => 'Second', 'url' => 'https://example.org/second', 'lockVersion' => 1]))
        ->toThrow(EditConflict::class);

    $link = freshResource($this->link);

    expect($link->versions)->toHaveCount(2)
        ->and($link->currentVersion->url)->toBe('https://example.org/first');
});

// --- Archiving and restoring --------------------------------------------------

it('archives and restores, and keeps an archived resource as it is', function () {
    $archived = withinOrganization($this->organization, fn () => app(ArchiveResource::class)->handle($this->manager, $this->organization, $this->file));

    expect($archived->isArchived())->toBeTrue()
        ->and(freshResource($this->file)->lock_version)->toBe(2)
        ->and(fn () => updateResource($this->teacher, $this->file, unchangedFileDetails(['title' => 'Changed'])))->toThrow(ResourceArchived::class)
        ->and(fn () => supersede($this->teacher, $this->file, [], FileSamples::upload(FileSamples::pdf(), 'v2.pdf')))->toThrow(ResourceArchived::class);

    $kept = freshResource($this->file);

    expect($kept->title)->toBe('Torque table')
        ->and($kept->versions)->toHaveCount(1)
        ->and($kept->currentVersion->file->isDownloadable())->toBeTrue();

    // Archiving again does nothing.
    withinOrganization($this->organization, fn () => app(ArchiveResource::class)->handle($this->manager, $this->organization, $this->file));

    $restored = withinOrganization($this->organization, fn () => app(RestoreResource::class)->handle($this->teacher, $this->organization, $this->file));
    withinOrganization($this->organization, fn () => app(RestoreResource::class)->handle($this->teacher, $this->organization, $this->file));

    expect($restored->isArchived())->toBeFalse()
        ->and(freshResource($this->file)->lock_version)->toBe(3)
        ->and(auditEntries($this->organization, AuditAction::ResourceArchived)->sole()->actor_id)->toBe($this->manager->id)
        ->and(auditEntries($this->organization, AuditAction::ResourceRestored)->sole()->actor_id)->toBe($this->teacher->id);

    updateResource($this->teacher, $this->file, unchangedFileDetails(['title' => 'Changed after restoring']));

    expect(freshResource($this->file)->title)->toBe('Changed after restoring');
});

it('finds resources by availability', function () {
    FakeFileScanner::install()->reportsInfected();
    $infected = withinOrganization($this->organization, fn () => app(AddResource::class)->handle(
        $this->teacher, $this->organization, ResourceKind::File, new ResourceData(title: 'Infected', rightsNote: 'Ours.'), FileSamples::upload(FileSamples::pdf(), 'bad.pdf'),
    ));
    $pendingFile = MediaFile::factory()->create(['organization_id' => $this->organization->id, 'purpose' => 'resource', 'scan_state' => ScanState::Pending, 'attached_at' => now()]);
    $pending = LibraryResource::factory()->withFile($pendingFile)->create(['organization_id' => $this->organization->id, 'title' => 'Pending']);
    withinOrganization($this->organization, fn () => app(ArchiveResource::class)->handle($this->manager, $this->organization, $this->reference));

    $titles = fn (?string $availability) => withinOrganization($this->organization, fn () => LibraryResource::query()
        ->availability($availability === null ? null : ResourceAvailability::from($availability))
        ->orderBy('title')->pluck('title')->all());

    expect($titles(null))->toBe(['Infected', 'Pending', 'Safety guide', 'Torque table'])
        ->and($titles('available'))->toBe(['Safety guide', 'Torque table'])
        ->and($titles('checking'))->toBe(['Pending'])
        ->and($titles('refused'))->toBe(['Infected'])
        ->and($titles('archived'))->toBe(['Welding Principles'])
        ->and($infected->id)->not->toBe($pending->id);
});

// --- Deleting -----------------------------------------------------------------

it('deletes a resource with its versions and tag links, and hands its files to the cleanup', function () {
    $course = Course::factory()->create(['organization_id' => $this->organization->id]);
    withinOrganization($this->organization, fn () => $course->tags()->attach(Tag::query()->where('name', 'Welding')->value('id'), ['organization_id' => $this->organization->id]));
    supersede($this->teacher, $this->file, [], FileSamples::upload(FileSamples::pdf().'v2', 'torque-v2.pdf'));
    $files = freshResource($this->file)->versions->pluck('file');

    withinOrganization($this->organization, fn () => app(DeleteResource::class)->handle($this->teacher, $this->organization, $this->file));

    withinOrganization($this->organization, function () use ($files, $course) {
        expect(LibraryResource::query()->whereKey($this->file->id)->exists())->toBeFalse()
            ->and(ResourceVersion::query()->where('resource_id', $this->file->id)->count())->toBe(0)
            ->and(ResourceTag::query()->where('resource_id', $this->file->id)->count())->toBe(0)
            ->and(Tag::query()->where('name', 'Welding')->exists())->toBeTrue()
            ->and($course->tags()->count())->toBe(1)
            ->and(MediaFile::query()->whereIn('id', $files->pluck('id'))->whereNotNull('attached_at')->count())->toBe(0)
            ->and(MediaFile::query()->whereIn('id', $files->pluck('id'))->count())->toBe(2)
            ->and(LibraryResource::query()->count())->toBe(2);

        foreach ($files as $file) {
            expect(Gate::forUser($this->manager)->allows('download', [$file->fresh(), $this->organization]))->toBeFalse();
        }
    });

    $entry = auditEntries($this->organization, AuditAction::ResourceDeleted)->sole();

    expect($entry->actor_id)->toBe($this->teacher->id)
        ->and($entry->subject_label)->toBe('Torque table')
        ->and($entry->metadata)->toMatchArray(['kind' => 'file', 'versions' => 2]);
});

it('deletes an archived resource too', function () {
    withinOrganization($this->organization, fn () => app(ArchiveResource::class)->handle($this->manager, $this->organization, $this->link));
    withinOrganization($this->organization, fn () => app(DeleteResource::class)->handle($this->manager, $this->organization, $this->link));

    expect(withinOrganization($this->organization, fn () => LibraryResource::query()->whereKey($this->link->id)->exists()))->toBeFalse();
});

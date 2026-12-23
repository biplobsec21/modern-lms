<?php

declare(strict_types=1);

/*
 * The resource library's pages and requests (RES-01 to RES-06, RES-10;
 * openspec: resource-library).
 */

use App\Actions\Resources\AddResource;
use App\Actions\Resources\ArchiveResource;
use App\Actions\Resources\ResourceData;
use App\Actions\Resources\ResourceVersionData;
use App\Actions\Resources\SupersedeResource;
use App\Enums\AuditAction;
use App\Enums\ResourceKind;
use App\Enums\ScanState;
use App\Enums\SystemRole;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeFileScanner;
use Tests\Support\FileSamples;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('files');
    $this->scanner = FakeFileScanner::install()->reportsClean();
    $this->organization = Organization::factory()->create();

    foreach ([
        'manager' => ['Mona Manager', SystemRole::TrainingManager], 'teacher' => ['Tara Teacher', SystemRole::Teacher],
        'colleague' => ['Colin Colleague', SystemRole::Teacher], 'assessor' => ['Asha Assessor', SystemRole::Assessor],
        'learner' => ['Lina Learner', SystemRole::Learner],
    ] as $key => [$name, $role]) {
        $this->{$key} = User::factory()->create(['name' => $name]);
        $this->organization->addMember($this->{$key}, $role);
    }

    $add = fn (User $by, ResourceKind $kind, array $data, ?UploadedFile $upload = null): LibraryResource => withinOrganization(
        $this->organization,
        fn () => app(AddResource::class)->handle($by, $this->organization, $kind, new ResourceData(...$data), $upload),
    );

    $this->file = $add($this->teacher, ResourceKind::File, [
        'title' => 'Torque table', 'author' => 'R. Hossain', 'description' => 'Values for M6 to M20.', 'language' => 'en', 'audience' => 'Level 2 learners',
        'rightsNote' => 'Written by our staff. Internal use only.', 'tags' => ['Welding'], 'label' => '1st edition', 'publishedOn' => '2026-03-12', 'identifier' => 'TC-114',
    ], FileSamples::upload(FileSamples::pdf(), 'torque.pdf'));
    $this->link = $add($this->colleague, ResourceKind::Link, ['title' => 'Safety guide 100%', 'author' => 'Ministry of Labour', 'language' => 'bn', 'url' => 'https://example.org/safety-guide', 'tags' => ['Safety']]);
    $this->reference = $add($this->teacher, ResourceKind::Reference, ['title' => 'Welding Principles', 'author' => 'Jeffus', 'identifier' => '978-0-13-468599-1', 'tags' => ['Welding']]);
});

function libraryUrl(Organization $organization, array $query = []): string
{
    return route('organization.resources.index', ['organization' => $organization, ...$query]);
}

function resourceUrl(Organization $organization, LibraryResource $resource, string $page = 'show'): string
{
    return route("organization.resources.{$page}", ['organization' => $organization, 'resource' => $resource]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function resourceForm(string $kind, array $overrides = []): array
{
    return [
        'kind' => $kind, 'title' => 'Wire feed chart', 'author' => '', 'description' => '', 'language' => '', 'audience' => '',
        'rights_note' => $kind === 'file' ? 'Written by our staff.' : '', 'tags' => [], 'label' => '', 'published_on' => '', 'identifier' => '',
        ...$overrides,
    ];
}

function storeResource(User $as, Organization $organization, string $kind, array $overrides = [])
{
    return test()->actingAs($as)
        ->from(route('organization.resources.create', ['organization' => $organization, 'kind' => $kind]))
        ->post(route('organization.resources.store', ['organization' => $organization]), resourceForm($kind, $overrides));
}

function putResource(User $as, Organization $organization, LibraryResource $resource, array $overrides = [])
{
    $current = withinOrganization($organization, fn () => LibraryResource::query()->with(['currentVersion', 'tags'])->findOrFail($resource->id));

    return test()->actingAs($as)
        ->from(resourceUrl($organization, $resource, 'edit'))
        ->put(resourceUrl($organization, $resource, 'update'), [
            // The form sends the change counter of the resource as it loaded it.
            'lock_version' => $current->lock_version,
            'title' => $current->title, 'author' => $current->author, 'description' => $current->description, 'language' => $current->language,
            'audience' => $current->audience, 'rights_note' => $current->rights_note, 'tags' => $current->tags->pluck('name')->all(),
            'label' => $current->currentVersion->label, 'published_on' => $current->currentVersion->published_on?->toDateString(),
            'identifier' => $current->currentVersion->identifier,
            ...$overrides,
        ]);
}

function postVersion(User $as, Organization $organization, LibraryResource $resource, array $overrides = [])
{
    $counter = withinOrganization($organization, fn () => LibraryResource::query()->whereKey($resource->id)->value('lock_version'));

    return test()->actingAs($as)
        ->from(route('organization.resources.versions.create', ['organization' => $organization, 'resource' => $resource]))
        ->post(route('organization.resources.versions.store', ['organization' => $organization, 'resource' => $resource]), [
            'lock_version' => $counter, 'note' => 'Fixed the torque table', 'label' => '', 'published_on' => '', 'identifier' => '', ...$overrides,
        ]);
}

function libraryTitles(Organization $organization): array
{
    return withinOrganization($organization, fn () => LibraryResource::query()->orderBy('title')->pluck('title')->all());
}

describe('the library list', function () {
    it('lists resources by title with what the list shows', function () {
        $this->actingAs($this->assessor)
            ->get(libraryUrl($this->organization))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/index')
                ->has('resources.data', 3)
                ->where('resources.data.0', [
                    'id' => $this->link->public_id, 'title' => 'Safety guide 100%', 'type' => 'link', 'typeLabel' => 'Link', 'author' => 'Ministry of Labour',
                    'language' => 'বাংলা', 'version' => 1, 'versionLabel' => null, 'identifier' => null, 'availability' => 'available', 'availabilityLabel' => 'Available',
                ])
                ->where('resources.data.1', [
                    'id' => $this->file->public_id, 'title' => 'Torque table', 'type' => 'pdf', 'typeLabel' => 'PDF', 'author' => 'R. Hossain',
                    'language' => 'English', 'version' => 1, 'versionLabel' => '1st edition', 'identifier' => 'TC-114', 'availability' => 'available', 'availabilityLabel' => 'Available',
                ])
                ->where('resources.data.2.type', 'reference')
                ->where('resources.meta.total', 3)
                ->where('filters', ['search' => '', 'type' => '', 'language' => '', 'tag' => '', 'availability' => '', 'mine' => false])
                ->where('options.tags', ['Safety', 'Welding'])
                ->where('options.types.0', ['value' => 'pdf', 'label' => 'PDF'])
                ->has('options.types', 7)
                ->has('options.availabilities', 4)
                ->where('options.languages.0', ['value' => 'en', 'label' => 'English'])
                ->where('can', ['create' => false]));
    });

    it('searches and filters', function (array $query, array $titles) {
        $this->actingAs($this->teacher)
            ->get(libraryUrl($this->organization, $query))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('resources.data', fn ($rows) => collect($rows)->pluck('title')->all() === $titles)
                ->where('can.create', true));
    })->with([
        'by title' => [['search' => 'torque'], ['Torque table']],
        'by author' => [['search' => 'Hossain'], ['Torque table']],
        'by ISBN' => [['search' => '978-0-13'], ['Welding Principles']],
        'by catalog number' => [['search' => 'TC-1'], ['Torque table']],
        'a percent sign is plain text' => [['search' => '100%'], ['Safety guide 100%']],
        'a wildcard alone finds nothing else' => [['search' => '_'], []],
        'by type' => [['type' => 'pdf'], ['Torque table']],
        'by language' => [['language' => 'bn'], ['Safety guide 100%']],
        'by tag' => [['tag' => 'Welding'], ['Torque table', 'Welding Principles']],
        'by type and tag' => [['type' => 'reference', 'tag' => 'Welding'], ['Welding Principles']],
        'by tag and search' => [['tag' => 'Welding', 'search' => 'jeffus'], ['Welding Principles']],
        'added by me' => [['mine' => 1], ['Torque table', 'Welding Principles']],
        'available' => [['availability' => 'available'], ['Safety guide 100%', 'Torque table', 'Welding Principles']],
        'an unknown type is no filter' => [['type' => 'nonsense'], ['Safety guide 100%', 'Torque table', 'Welding Principles']],
    ]);

    it('leaves archived resources out unless asked for', function () {
        withinOrganization($this->organization, fn () => app(ArchiveResource::class)->handle($this->manager, $this->organization, $this->link));

        $this->actingAs($this->teacher)->get(libraryUrl($this->organization))
            ->assertInertia(fn (Assert $page) => $page->where('resources.data', fn ($rows) => collect($rows)->pluck('title')->all() === ['Torque table', 'Welding Principles']));

        $this->actingAs($this->teacher)->get(libraryUrl($this->organization, ['availability' => 'archived']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.availability', 'archived')
                ->where('resources.data', fn ($rows) => collect($rows)->pluck('availabilityLabel', 'title')->all() === ['Safety guide 100%' => 'Archived']));
    });

    it('shows files that are being checked or were refused as such', function () {
        MediaFile::query()->withoutGlobalScopes()->where('id', withinOrganization($this->organization, fn () => $this->file->currentVersion()->value('media_file_id')))
            ->update(['scan_state' => ScanState::Pending]);

        $this->actingAs($this->teacher)->get(libraryUrl($this->organization, ['availability' => 'checking']))
            ->assertInertia(fn (Assert $page) => $page->where('resources.data', fn ($rows) => collect($rows)->pluck('availabilityLabel', 'title')->all() === ['Torque table' => 'Being checked']));
    });

    it('pages the list and keeps the filters in the links', function () {
        LibraryResource::factory()->count(26)->create(['organization_id' => $this->organization->id, 'language' => 'ar']);

        $this->actingAs($this->teacher)->get(libraryUrl($this->organization, ['language' => 'ar']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('resources.data', 25)
                ->where('resources.meta.total', 26)
                ->where('resources.meta.next_page_url', fn (string $url) => str_contains($url, 'language=ar') && str_contains($url, 'page=2')));
    });

    it('is closed to people who may not view the library', function () {
        $this->actingAs($this->learner)->get(libraryUrl($this->organization))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(libraryUrl($this->organization))->assertNotFound();
    });

    it('never lists another organization\'s resources', function () {
        $other = Organization::factory()->create();
        LibraryResource::factory()->create(['organization_id' => $other->id, 'title' => 'Torque secrets']);

        $this->actingAs($this->teacher)->get(libraryUrl($this->organization, ['search' => 'torque']))
            ->assertInertia(fn (Assert $page) => $page->where('resources.data', fn ($rows) => collect($rows)->pluck('title')->all() === ['Torque table']));
    });
});

describe('a resource\'s page', function () {
    it('shows the details, the current version and the history, with a download for a clean file', function () {
        $this->actingAs($this->assessor)
            ->get(resourceUrl($this->organization, $this->file))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/show')
                ->has('resource', 20)
                ->where('resource.id', $this->file->public_id)
                ->where('resource.kind', 'file')
                ->where('resource.kindLabel', 'File')
                ->where('resource.type', 'pdf')
                ->where('resource.typeLabel', 'PDF')
                ->where('resource.title', 'Torque table')
                ->where('resource.author', 'R. Hossain')
                ->where('resource.description', 'Values for M6 to M20.')
                ->where('resource.language', ['code' => 'en', 'label' => 'English'])
                ->where('resource.audience', 'Level 2 learners')
                ->where('resource.rightsNote', 'Written by our staff. Internal use only.')
                ->where('resource.tags', ['Welding'])
                ->where('resource.availability', 'available')
                ->where('resource.archived', false)
                ->where('resource.addedBy', 'Tara Teacher')
                ->where('resource.lockVersion', 1)
                ->has('resource.addedAt')
                ->has('resource.changedAt')
                ->has('resource.versions', 1)
                ->has('resource.versions.0', 10)
                ->where('resource.versions.0.number', 1)
                ->where('resource.versions.0.current', true)
                ->where('resource.versions.0.label', '1st edition')
                ->where('resource.versions.0.publishedOn', '2026-03-12')
                ->where('resource.versions.0.identifier', 'TC-114')
                ->where('resource.versions.0.note', null)
                ->where('resource.versions.0.addedBy', 'Tara Teacher')
                ->where('resource.versions.0.url', null)
                ->where('resource.versions.0.file.name', 'torque.pdf')
                ->where('resource.versions.0.file.size', strlen(FileSamples::pdf()))
                ->where('resource.versions.0.file.extension', 'pdf')
                ->where('resource.versions.0.file.state', 'clean')
                ->where('resource.versions.0.file.downloadUrl', fn (string $url) => str_contains($url, '/files/') && str_contains($url, 'signature='))
                ->where('can', ['change' => false, 'update' => false, 'supersede' => false, 'archive' => false, 'restore' => false, 'delete' => false]));
    });

    it('serves the download as an attachment to someone who may view the library, and to no one else', function () {
        $url = null;
        $this->actingAs($this->assessor)->get(resourceUrl($this->organization, $this->file))
            ->assertInertia(function (Assert $page) use (&$url) {
                $url = $page->toArray()['props']['resource']['versions'][0]['file']['downloadUrl'];
            });

        $response = $this->actingAs($this->assessor)->get($url)->assertOk();

        expect($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('torque.pdf')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');

        $this->actingAs($this->learner)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    });

    it('offers no download while the file is being checked or after it was refused', function (ScanState $state, string $shown, string $availability) {
        MediaFile::query()->withoutGlobalScopes()->where('id', withinOrganization($this->organization, fn () => $this->file->currentVersion()->value('media_file_id')))
            ->update(['scan_state' => $state]);

        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->file))
            ->assertInertia(fn (Assert $page) => $page
                ->where('resource.availability', $availability)
                ->where('resource.versions.0.file.state', $shown)
                ->where('resource.versions.0.file.downloadUrl', null)
                ->where('can.change', true));
    })->with([
        'pending' => [ScanState::Pending, 'checking', 'checking'],
        'infected' => [ScanState::Infected, 'infected', 'refused'],
        'rejected' => [ScanState::Rejected, 'rejected', 'refused'],
    ]);

    it('shows a link\'s address and a reference\'s number, with nothing to download', function () {
        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->link))
            ->assertInertia(fn (Assert $page) => $page
                ->where('resource.kind', 'link')
                ->where('resource.rightsNote', null)
                ->where('resource.versions.0.url', 'https://example.org/safety-guide')
                ->where('resource.versions.0.file', null));

        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->reference))
            ->assertInertia(fn (Assert $page) => $page
                ->where('resource.kind', 'reference')
                ->where('resource.versions.0.identifier', '978-0-13-468599-1')
                ->where('resource.versions.0.url', null)
                ->where('resource.versions.0.file', null));
    });

    it('says what each person may do', function (string $who, string $which, array $can) {
        $this->actingAs($this->{$who})->get(resourceUrl($this->organization, $this->{$which}))
            ->assertInertia(fn (Assert $page) => $page->where('can', $can));
    })->with([
        'the teacher who added it' => ['teacher', 'file', ['change' => true, 'update' => true, 'supersede' => true, 'archive' => true, 'restore' => false, 'delete' => true]],
        'a teacher who did not' => ['teacher', 'link', ['change' => false, 'update' => false, 'supersede' => false, 'archive' => false, 'restore' => false, 'delete' => false]],
        'a manager' => ['manager', 'link', ['change' => true, 'update' => true, 'supersede' => true, 'archive' => true, 'restore' => false, 'delete' => true]],
    ]);

    it('lists the history newest first after superseding', function () {
        withinOrganization($this->organization, fn () => app(SupersedeResource::class)->handle(
            $this->manager, $this->organization, $this->file, new ResourceVersionData(note: 'Fixed the torque table', label: '2nd edition'), FileSamples::upload(FileSamples::office('docx'), 'torque-v2.docx'),
        ));

        $this->actingAs($this->assessor)->get(resourceUrl($this->organization, $this->file))
            ->assertInertia(fn (Assert $page) => $page
                ->where('resource.type', 'document')
                ->where('resource.lockVersion', 2)
                ->has('resource.versions', 2)
                ->where('resource.versions.0.number', 2)
                ->where('resource.versions.0.current', true)
                ->where('resource.versions.0.note', 'Fixed the torque table')
                ->where('resource.versions.0.addedBy', 'Mona Manager')
                ->where('resource.versions.0.file.name', 'torque-v2.docx')
                ->where('resource.versions.1.number', 1)
                ->where('resource.versions.1.current', false)
                ->where('resource.versions.1.file.name', 'torque.pdf')
                ->where('resource.versions.1.file.downloadUrl', fn (?string $url) => is_string($url)));
    });

    it('is closed to a learner, a non-member and another organization', function () {
        $other = Organization::factory()->create();
        $theirs = LibraryResource::factory()->create(['organization_id' => $other->id]);

        $this->actingAs($this->learner)->get(resourceUrl($this->organization, $this->file))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(resourceUrl($this->organization, $this->file))->assertNotFound();
        $this->actingAs($this->manager)->get(resourceUrl($this->organization, $theirs))->assertNotFound();
        $this->actingAs($this->manager)->get(resourceUrl($this->organization, $theirs, 'edit'))->assertNotFound();
    });
});

describe('adding a resource', function () {
    it('offers the form for the kind asked for', function (?string $asked, string $kind) {
        $this->actingAs($this->teacher)
            ->get(route('organization.resources.create', ['organization' => $this->organization, ...($asked === null ? [] : ['kind' => $asked])]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/create')
                ->where('kind', $kind)
                ->where('options.file.maxBytes', 25 * 1024 * 1024)
                ->where('options.file.extensions', ['pdf', 'docx', 'xlsx', 'pptx', 'txt', 'csv', 'png', 'jpg', 'jpeg', 'webp'])
                ->where('options.limits.title', 200)
                ->where('options.limits.note', 500)
                ->has('options.languages'));
    })->with([[null, 'file'], ['link', 'link'], ['reference', 'reference'], ['nonsense', 'file']]);

    it('adds a file, a link and a catalog reference', function () {
        storeResource($this->teacher, $this->organization, 'file', ['file' => FileSamples::upload(FileSamples::office('xlsx'), 'feed.xlsx'), 'tags' => ['Welding', 'MIG']])
            ->assertSessionHasNoErrors();
        storeResource($this->teacher, $this->organization, 'link', ['title' => 'Arc basics', 'url' => 'https://example.org/arc'])->assertSessionHasNoErrors();
        storeResource($this->manager, $this->organization, 'reference', ['title' => 'Metals Handbook', 'identifier' => 'MH-9'])->assertSessionHasNoErrors();

        $added = withinOrganization($this->organization, fn () => LibraryResource::query()->with('currentVersion.file')->where('title', 'Wire feed chart')->sole());

        expect(libraryTitles($this->organization))->toBe(['Arc basics', 'Metals Handbook', 'Safety guide 100%', 'Torque table', 'Welding Principles', 'Wire feed chart'])
            ->and($added->added_by)->toBe($this->teacher->id)
            ->and($added->type->value)->toBe('spreadsheet')
            ->and($added->currentVersion->file->scan_state)->toBe(ScanState::Clean)
            ->and(auditEntries($this->organization, AuditAction::ResourceCreated))->toHaveCount(6);
    });

    it('goes to the new resource\'s page', function () {
        $response = storeResource($this->teacher, $this->organization, 'link', ['title' => 'Arc basics', 'url' => 'https://example.org/arc']);
        $added = withinOrganization($this->organization, fn () => LibraryResource::query()->where('title', 'Arc basics')->sole());

        $response->assertRedirect(resourceUrl($this->organization, $added));
    });

    it('refuses what the rules refuse, with an error on the field', function (string $kind, Closure $overrides, string $field, string $message) {
        storeResource($this->teacher, $this->organization, $kind, $overrides())
            ->assertRedirect(route('organization.resources.create', ['organization' => $this->organization, 'kind' => $kind]))
            ->assertSessionHasErrors([$field => $message]);

        expect(libraryTitles($this->organization))->toBe(['Safety guide 100%', 'Torque table', 'Welding Principles'])
            ->and(withinOrganization($this->organization, fn () => MediaFile::query()->count()))->toBe(1);
    })->with([
        'no title' => ['link', fn () => ['title' => '', 'url' => 'https://example.org'], 'title', 'The title field is required.'],
        'no file' => ['file', fn () => [], 'file', 'Choose a file to upload.'],
        'no rights note for a file' => ['file', fn () => ['rights_note' => '', 'file' => FileSamples::upload(FileSamples::pdf(), 'a.pdf')], 'rights_note', 'Say what the rights to this file are, for example who wrote it or how your organization may use it.'],
        'a format that is not accepted' => ['file', fn () => ['file' => FileSamples::upload(FileSamples::zip(), 'a.zip')], 'file', 'This type of file is not accepted.'],
        'an older Word file' => ['file', fn () => ['file' => FileSamples::upload("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 512), 'old.doc')], 'file', 'Upload a file of type PDF, Word (.docx), Excel (.xlsx), PowerPoint (.pptx), text (.txt), CSV, PNG, JPEG, WebP.'],
        'a macro-enabled document' => ['file', fn () => ['file' => FileSamples::upload(FileSamples::office('docx', ['parts' => ['word/vbaProject.bin' => 'x']]), 'letter.docx')], 'file', 'This document contains macros or ActiveX controls, which are not accepted. Save it without them, or as a PDF.'],
        'a PDF named as a document' => ['file', fn () => ['file' => FileSamples::upload(FileSamples::pdf(), 'report.docx')], 'file', 'The file name does not match what the file contains.'],
        'a file PHP dropped for its size' => ['file', fn () => ['file' => new UploadedFile(FileSamples::temporary('x'), 'huge.pdf', null, UPLOAD_ERR_INI_SIZE, true)], 'file', 'The file may not be larger than 25 MB.'],
        'no address for a link' => ['link', fn () => [], 'url', 'Enter a web address that starts with http:// or https://.'],
        'a script as an address' => ['link', fn () => ['url' => 'javascript:alert(1)'], 'url', 'Enter a web address that starts with http:// or https://.'],
        'an ftp address' => ['link', fn () => ['url' => 'ftp://example.org/file'], 'url', 'Enter a web address that starts with http:// or https://.'],
        'no number for a catalog reference' => ['reference', fn () => [], 'identifier', 'A catalog reference needs its ISBN or catalog number.'],
        'an unlisted language' => ['link', fn () => ['url' => 'https://example.org', 'language' => 'xx'], 'language', 'The selected language is invalid.'],
        'a date that is not a date' => ['link', fn () => ['url' => 'https://example.org', 'published_on' => '12/03/2026'], 'published_on', 'The publication date field must match the format Y-m-d.'],
        'eleven tags' => ['link', fn () => ['url' => 'https://example.org', 'tags' => array_map(fn (int $n) => "tag {$n}", range(1, 11))], 'tags', 'The tags field must not have more than 10 items.'],
    ]);

    it('states the limit for a file over 25 MB that PHP let through', function () {
        config(['lms.files.limits.resource' => 1024]);

        storeResource($this->teacher, $this->organization, 'file', ['file' => FileSamples::upload(FileSamples::pdf().str_repeat('x', 2048), 'big.pdf')])
            ->assertSessionHasErrors(['file' => 'The file may not be larger than 1 KB.']);
    });

    it('answers a form larger than the server accepts with a message the page can show, not an error page', function () {
        // Such a request is stopped before any controller, with no session to flash to.
        $this->actingAs($this->teacher)
            ->call('POST', route('organization.resources.store', ['organization' => $this->organization]), [], [], [], [
                'CONTENT_LENGTH' => (string) (512 * 1024 * 1024 * 1024), 'HTTP_X_INERTIA' => 'true',
            ])
            ->assertStatus(413)
            ->assertExactJson(['message' => 'The file is larger than this server accepts.']);

        expect(libraryTitles($this->organization))->toHaveCount(3);
    });

    it('is closed to people who may not add', function (string $who, int $status) {
        $this->actingAs($this->{$who})->get(route('organization.resources.create', ['organization' => $this->organization]))->assertStatus($status);
        storeResource($this->{$who}, $this->organization, 'link', ['url' => 'https://example.org'])->assertStatus($status);

        expect(libraryTitles($this->organization))->toHaveCount(3);
    })->with(['assessor' => ['assessor', 403], 'learner' => ['learner', 403]]);
});

describe('changing a resource', function () {
    it('offers the form with the resource as it is', function () {
        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->file, 'edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/edit')
                ->where('resource.title', 'Torque table')
                ->where('resource.lockVersion', 1)
                ->where('options.limits.rightsNote', 1000));
    });

    it('saves the details and goes back to the resource', function () {
        putResource($this->teacher, $this->organization, $this->file, ['title' => 'Torque table M6 to M20', 'tags' => ['Fasteners'], 'label' => '1st edition, corrected'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(resourceUrl($this->organization, $this->file));

        $resource = withinOrganization($this->organization, fn () => LibraryResource::query()->with(['tags', 'currentVersion'])->findOrFail($this->file->id));

        expect($resource->title)->toBe('Torque table M6 to M20')
            ->and($resource->tags->pluck('name')->all())->toBe(['Fasteners'])
            ->and($resource->currentVersion->label)->toBe('1st edition, corrected')
            ->and($resource->lock_version)->toBe(2);
    });

    it('refuses a save from an out-of-date form and keeps the first save', function () {
        putResource($this->manager, $this->organization, $this->file, ['title' => 'First'])->assertSessionHasNoErrors();

        putResource($this->teacher, $this->organization, $this->file, ['lock_version' => 1, 'title' => 'Torque table', 'description' => 'Second'])
            ->assertRedirect(resourceUrl($this->organization, $this->file, 'edit'))
            ->assertSessionHasErrors(['lock_version' => 'Someone else changed this while you were editing. Nothing was saved.']);

        putResource($this->teacher, $this->organization, $this->file, ['lock_version' => ''])
            ->assertSessionHasErrors(['lock_version' => 'This form is out of date. Reload the page and try again.']);

        expect(libraryTitles($this->organization))->toContain('First');
    });

    it('refuses what the rules refuse', function (string $which, array $overrides, string $field) {
        putResource($this->teacher, $this->organization, $this->{$which}, $overrides)->assertSessionHasErrors([$field]);
    })->with([
        'a file without a rights note' => ['file', ['rights_note' => ''], 'rights_note'],
        'a reference without a number' => ['reference', ['identifier' => ''], 'identifier'],
        'no title' => ['file', ['title' => ''], 'title'],
    ]);

    it('is closed to people who may not change it', function (string $who, string $which, int $status) {
        $this->actingAs($this->{$who})->get(resourceUrl($this->organization, $this->{$which}, 'edit'))->assertStatus($status);
        putResource($this->{$who}, $this->organization, $this->{$which}, ['title' => 'Taken over'])->assertStatus($status);
        $this->actingAs($this->{$who})->get(route('organization.resources.versions.create', ['organization' => $this->organization, 'resource' => $this->{$which}]))->assertStatus($status);
        // A complete form, so the refusal is about the person and not about a field.
        postVersion($this->{$who}, $this->organization, $this->{$which}, ['url' => 'https://example.org/x', 'identifier' => 'X-1', 'file' => FileSamples::upload(FileSamples::pdf(), 'v2.pdf')])->assertStatus($status);
        $this->actingAs($this->{$who})->post(resourceUrl($this->organization, $this->{$which}, 'archive'))->assertStatus($status);
        $this->actingAs($this->{$who})->post(resourceUrl($this->organization, $this->{$which}, 'restore'))->assertStatus($status);
        $this->actingAs($this->{$who})->delete(resourceUrl($this->organization, $this->{$which}, 'destroy'))->assertStatus($status);

        expect(libraryTitles($this->organization))->toBe(['Safety guide 100%', 'Torque table', 'Welding Principles']);
    })->with([
        'a teacher on a colleague\'s resource' => ['teacher', 'link', 403],
        'an assessor' => ['assessor', 'file', 403],
        'a learner' => ['learner', 'file', 403],
    ]);
});

describe('superseding a resource', function () {
    it('offers the form', function () {
        $this->actingAs($this->teacher)->get(route('organization.resources.versions.create', ['organization' => $this->organization, 'resource' => $this->file]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/versions/create')
                ->where('resource.id', $this->file->public_id)
                ->where('resource.lockVersion', 1)
                ->where('options.file.maxBytes', 25 * 1024 * 1024));
    });

    it('adds a version of each kind and returns to the resource', function () {
        postVersion($this->teacher, $this->organization, $this->file, ['file' => FileSamples::upload(FileSamples::pdf().'2', 'torque-v2.pdf'), 'label' => '2nd edition'])
            ->assertSessionHasNoErrors()->assertRedirect(resourceUrl($this->organization, $this->file));
        postVersion($this->manager, $this->organization, $this->link, ['url' => 'https://example.org/moved'])->assertSessionHasNoErrors();
        postVersion($this->teacher, $this->organization, $this->reference, ['identifier' => '978-0-13-999999-9', 'label' => '4th edition'])->assertSessionHasNoErrors();

        $versions = fn (LibraryResource $resource) => withinOrganization($this->organization, fn () => LibraryResource::query()->findOrFail($resource->id)->versions()->pluck('number')->all());

        expect($versions($this->file))->toBe([2, 1])
            ->and($versions($this->link))->toBe([2, 1])
            ->and($versions($this->reference))->toBe([2, 1])
            ->and(auditEntries($this->organization, AuditAction::ResourceSuperseded))->toHaveCount(3);
    });

    it('refuses what the rules refuse and keeps the current version', function (string $which, Closure $overrides, string $field) {
        postVersion($this->teacher, $this->organization, $this->{$which}, $overrides())
            ->assertRedirect(route('organization.resources.versions.create', ['organization' => $this->organization, 'resource' => $this->{$which}]))
            ->assertSessionHasErrors([$field]);

        expect(withinOrganization($this->organization, fn () => $this->{$which}->versions()->count()))->toBe(1);
    })->with([
        'no note' => ['file', fn () => ['note' => '', 'file' => FileSamples::upload(FileSamples::pdf(), 'v2.pdf')], 'note'],
        'no file' => ['file', fn () => [], 'file'],
        'a file that is not accepted' => ['file', fn () => ['file' => FileSamples::upload(FileSamples::zip(), 'v2.zip')], 'file'],
        'a macro-enabled document' => ['file', fn () => ['file' => FileSamples::upload(FileSamples::office('docx', ['parts' => ['word/vbaProject.bin' => 'x']]), 'v2.docx')], 'file'],
        'no counter' => ['file', fn () => ['lock_version' => '', 'file' => FileSamples::upload(FileSamples::pdf(), 'v2.pdf')], 'lock_version'],
        'an out-of-date counter' => ['file', fn () => ['lock_version' => 9, 'file' => FileSamples::upload(FileSamples::pdf(), 'v2.pdf')], 'lock_version'],
    ]);

    it('refuses a link or reference without what its kind needs', function () {
        postVersion($this->manager, $this->organization, $this->link, ['url' => 'ftp://example.org'])->assertSessionHasErrors(['url']);
        postVersion($this->teacher, $this->organization, $this->reference, ['label' => '4th edition'])->assertSessionHasErrors(['identifier']);
    });
});

describe('archiving, restoring and deleting', function () {
    it('archives and restores a resource', function () {
        $this->actingAs($this->teacher)->post(resourceUrl($this->organization, $this->file, 'archive'))->assertRedirect(resourceUrl($this->organization, $this->file));

        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->file))
            ->assertInertia(fn (Assert $page) => $page
                ->where('resource.archived', true)
                ->where('resource.availability', 'archived')
                ->where('can', ['change' => true, 'update' => false, 'supersede' => false, 'archive' => false, 'restore' => true, 'delete' => true]));

        // An archived resource is kept as it is: its forms send the person back.
        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->file, 'edit'))->assertRedirect(resourceUrl($this->organization, $this->file));
        $this->actingAs($this->teacher)->get(route('organization.resources.versions.create', ['organization' => $this->organization, 'resource' => $this->file]))
            ->assertRedirect(resourceUrl($this->organization, $this->file));
        putResource($this->teacher, $this->organization, $this->file, ['title' => 'Changed'])->assertRedirect(resourceUrl($this->organization, $this->file));
        postVersion($this->teacher, $this->organization, $this->file, ['file' => FileSamples::upload(FileSamples::pdf(), 'v2.pdf')])->assertRedirect(resourceUrl($this->organization, $this->file));

        expect(libraryTitles($this->organization))->toContain('Torque table')
            ->and(withinOrganization($this->organization, fn () => $this->file->versions()->count()))->toBe(1);

        $this->actingAs($this->manager)->post(resourceUrl($this->organization, $this->file, 'restore'))->assertRedirect(resourceUrl($this->organization, $this->file));

        expect(withinOrganization($this->organization, fn () => LibraryResource::query()->findOrFail($this->file->id)->isArchived()))->toBeFalse()
            ->and(auditEntries($this->organization, AuditAction::ResourceArchived))->toHaveCount(1)
            ->and(auditEntries($this->organization, AuditAction::ResourceRestored))->toHaveCount(1);
    });

    it('deletes a resource and answers "not found" afterwards', function () {
        $url = null;
        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->file))
            ->assertInertia(function (Assert $page) use (&$url) {
                $url = $page->toArray()['props']['resource']['versions'][0]['file']['downloadUrl'];
            });

        $this->actingAs($this->teacher)->delete(resourceUrl($this->organization, $this->file, 'destroy'))
            ->assertRedirect(libraryUrl($this->organization));

        $this->actingAs($this->teacher)->get(resourceUrl($this->organization, $this->file))->assertNotFound();
        $this->actingAs($this->teacher)->get($url)->assertForbidden();

        expect(libraryTitles($this->organization))->toBe(['Safety guide 100%', 'Welding Principles'])
            ->and(auditEntries($this->organization, AuditAction::ResourceDeleted))->toHaveCount(1);
    });
});

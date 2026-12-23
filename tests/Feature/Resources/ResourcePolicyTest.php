<?php

declare(strict_types=1);

/*
 * Who may see and change the resource library (openspec: resource-library,
 * "Library permissions", "What each library permission allows",
 * "Downloading resource files").
 */

use App\Domain\Files\FilePurpose;
use App\Enums\Permission;
use App\Enums\PermissionGroup;
use App\Enums\ScanState;
use App\Enums\SystemRole;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\ResourceVersion;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('files');
    $this->organization = Organization::factory()->create();

    foreach ([
        'owner' => SystemRole::Owner, 'administrator' => SystemRole::Administrator, 'manager' => SystemRole::TrainingManager,
        'teacher' => SystemRole::Teacher, 'colleague' => SystemRole::Teacher, 'assessor' => SystemRole::Assessor, 'learner' => SystemRole::Learner,
    ] as $name => $role) {
        $this->{$name} = User::factory()->create();
        $this->organization->addMember($this->{$name}, $role);
    }

    $this->resource = LibraryResource::factory()->addedBy($this->teacher)->create(['organization_id' => $this->organization->id]);
});

function mayInLibrary(User $user, string $ability, Organization $organization, ?LibraryResource $resource = null): bool
{
    return withinOrganization($organization, fn () => Gate::forUser($user)->allows($ability, $resource === null ? [LibraryResource::class, $organization] : [$resource, $organization]));
}

function cleanResourceFile(Organization $organization, User $uploader, ScanState $state = ScanState::Clean): MediaFile
{
    $file = MediaFile::factory()->create([
        'organization_id' => $organization->id, 'uploaded_by' => $uploader->id, 'purpose' => FilePurpose::Resource,
        'original_name' => 'torque.pdf', 'extension' => 'pdf', 'mime_type' => 'application/pdf', 'scan_state' => $state,
        'attached_at' => now(),
    ]);

    Storage::disk($file->disk)->put($file->path, 'bytes');

    return $file;
}

it('gives each library permission to exactly its templates', function (Permission $permission, array $templates) {
    expect($permission->heldBy())->toBe($templates)
        ->and($permission->group())->toBe(PermissionGroup::Curriculum)
        ->and($permission->isSeparate())->toBeFalse()
        ->and($permission->isSupportViewable())->toBeFalse();

    foreach (SystemRole::cases() as $role) {
        $held = roleTemplate($role)->permissions->pluck('name')->contains($permission->value);

        expect($held)->toBe(in_array($role, $templates, true), "{$role->value} and {$permission->value}");
    }
})->with([
    'view the library' => [Permission::ViewResources, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager, SystemRole::Teacher, SystemRole::Assessor]],
    'add resources' => [Permission::AuthorResources, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager, SystemRole::Teacher]],
    'manage resources' => [Permission::ManageResources, [SystemRole::Owner, SystemRole::Administrator, SystemRole::TrainingManager]],
]);

it('lets each role do what its permissions say', function (string $who, bool $view, bool $create, bool $changeOwn, bool $changeOthers) {
    $user = $this->{$who};
    $own = LibraryResource::factory()->addedBy($user)->create(['organization_id' => $this->organization->id]);

    expect(mayInLibrary($user, 'viewAny', $this->organization))->toBe($view)
        ->and(mayInLibrary($user, 'view', $this->organization, $this->resource))->toBe($view)
        ->and(mayInLibrary($user, 'create', $this->organization))->toBe($create);

    foreach (['update', 'supersede', 'archive', 'restore', 'delete'] as $ability) {
        expect(mayInLibrary($user, $ability, $this->organization, $own))->toBe($changeOwn, "{$who} {$ability} own")
            ->and(mayInLibrary($user, $ability, $this->organization, $this->resource))->toBe($changeOthers, "{$who} {$ability} a colleague's");
    }
})->with([
    'owner' => ['owner', true, true, true, true],
    'administrator' => ['administrator', true, true, true, true],
    'training manager' => ['manager', true, true, true, true],
    'a teacher who did not add it' => ['colleague', true, true, true, false],
    // An assessor cannot add, so "own" is only a row that names them.
    'assessor' => ['assessor', true, false, false, false],
    'learner' => ['learner', false, false, false, false],
]);

it('lets the teacher who added a resource change it', function () {
    foreach (['update', 'supersede', 'archive', 'restore', 'delete'] as $ability) {
        expect(mayInLibrary($this->teacher, $ability, $this->organization, $this->resource))->toBeTrue($ability);
    }
});

it('allows nothing on a resource of another organization', function () {
    $other = Organization::factory()->create();
    $theirs = LibraryResource::factory()->create(['organization_id' => $other->id]);

    foreach (['view', 'update', 'supersede', 'archive', 'restore', 'delete'] as $ability) {
        expect(mayInLibrary($this->owner, $ability, $this->organization, $theirs))->toBeFalse($ability);
    }
});

it('allows nothing to someone who is not an active member', function () {
    $stranger = User::factory()->create();

    expect(mayInLibrary($stranger, 'viewAny', $this->organization))->toBeFalse()
        ->and(mayInLibrary($stranger, 'view', $this->organization, $this->resource))->toBeFalse()
        ->and(mayInLibrary($stranger, 'create', $this->organization))->toBeFalse();
});

it('lets people who may view the library download a clean file a version refers to', function () {
    $file = cleanResourceFile($this->organization, $this->teacher);
    LibraryResource::factory()->addedBy($this->teacher)->withFile($file)->create(['organization_id' => $this->organization->id]);

    $may = fn (User $user): bool => withinOrganization($this->organization, fn () => Gate::forUser($user)->allows('download', [$file, $this->organization]));

    expect($may($this->teacher))->toBeTrue()
        ->and($may($this->colleague))->toBeTrue()
        ->and($may($this->assessor))->toBeTrue()
        ->and($may($this->manager))->toBeTrue()
        ->and($may($this->learner))->toBeFalse()
        ->and($may(User::factory()->create()))->toBeFalse();
});

it('refuses a file that is not clean, even to the person who uploaded it', function (ScanState $state) {
    $file = cleanResourceFile($this->organization, $this->teacher, $state);
    LibraryResource::factory()->addedBy($this->teacher)->withFile($file)->create(['organization_id' => $this->organization->id]);

    expect(withinOrganization($this->organization, fn () => Gate::forUser($this->teacher)->allows('download', [$file, $this->organization])))->toBeFalse();
})->with([ScanState::Pending, ScanState::Infected, ScanState::Rejected]);

it('refuses a resource file that no version refers to any longer', function () {
    $file = cleanResourceFile($this->organization, $this->teacher);

    expect(withinOrganization($this->organization, fn () => ResourceVersion::query()->where('media_file_id', $file->id)->exists()))->toBeFalse()
        ->and(withinOrganization($this->organization, fn () => Gate::forUser($this->manager)->allows('download', [$file, $this->organization])))->toBeFalse();
});

it('refuses a resource file through another organization', function () {
    $other = Organization::factory()->create();
    $file = cleanResourceFile($other, User::factory()->create());
    LibraryResource::factory()->withFile($file)->create(['organization_id' => $other->id]);

    expect(withinOrganization($this->organization, fn () => Gate::forUser($this->owner)->allows('download', [$file, $this->organization])))->toBeFalse();
});

<?php

declare(strict_types=1);

use App\Actions\Files\CheckFile;
use App\Enums\AuditAction;
use App\Enums\ScanState;
use App\Enums\SystemRole;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeFileScanner;
use Tests\Support\FileSamples;

/*
 * Organization logo (ORG-09): uploaded by holders of "update organization",
 * in use only once its check is clean, shown to active members in
 * navigation, and audited as a profile update.
 */

beforeEach(function () {
    Storage::fake('files');
    config(['queue.default' => 'sync']);
    $this->scanner = FakeFileScanner::install();

    $this->organization = Organization::factory()->create();
    $this->owner = User::factory()->create();
    $this->teacher = User::factory()->create();
    $this->organization->addMember($this->owner, SystemRole::Owner);
    $this->organization->addMember($this->teacher, SystemRole::Teacher);
});

function uploadLogo(Organization $organization, string $bytes, string $name = 'logo.png'): TestResponse
{
    return test()->post(route('organization.logo.store', ['organization' => $organization->slug]), [
        'logo' => FileSamples::upload($bytes, $name),
    ]);
}

function currentLogo(Organization $organization): ?MediaFile
{
    return withinOrganization($organization, fn () => $organization->fresh()->logoFile);
}

function logoFiles(Organization $organization): Collection
{
    return withinOrganization($organization, fn () => MediaFile::query()->orderBy('id')->get());
}

it('puts a clean logo in use and audits it as a profile update', function () {
    $this->actingAs($this->owner);

    uploadLogo($this->organization, FileSamples::png(), 'Brand.png')
        ->assertRedirect(route('organization.settings.edit', ['organization' => $this->organization->slug]))
        ->assertInertiaFlash('toast.message', 'Logo uploaded. It appears once it has been checked.');

    $logo = currentLogo($this->organization);
    expect($logo)->not->toBeNull()
        ->and($logo->original_name)->toBe('Brand.png')
        ->and($logo->scan_state)->toBe(ScanState::Clean)
        ->and($logo->attached_at)->not->toBeNull();

    $entries = auditEntries($this->organization, AuditAction::OrganizationUpdated);
    expect($entries)->toHaveCount(1)
        ->and($entries[0]->actor_public_id)->toBe($this->owner->public_id)
        ->and($entries[0]->changes)->toBe(['logo' => ['from' => null, 'to' => $logo->public_id]]);

    $this->get(route('organization.settings.edit', ['organization' => $this->organization->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.logo.name', 'Brand.png')
            ->where('profile.logo.url', fn (string $url) => str_contains($url, "/files/{$logo->public_id}?expires="))
            ->where('logoUpload', null)
            ->where('currentOrganization.logoUrl', fn (string $url) => str_contains($url, $logo->public_id)));
});

it('keeps the previous logo while a new one is being checked', function () {
    $this->actingAs($this->owner);
    uploadLogo($this->organization, FileSamples::png(), 'old.png');
    $previous = currentLogo($this->organization);

    Queue::fake();
    uploadLogo($this->organization, FileSamples::png(80, 80), 'new.png')->assertSessionHasNoErrors();

    expect(currentLogo($this->organization)->id)->toBe($previous->id);

    $this->get(route('organization.settings.edit', ['organization' => $this->organization->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.logo.name', 'old.png')
            ->where('logoUpload', ['state' => 'pending', 'name' => 'new.png']));
});

it('replaces the previous logo once the new one is clean, deleting the old file', function () {
    $this->actingAs($this->owner);
    uploadLogo($this->organization, FileSamples::png(), 'old.png');
    $previous = currentLogo($this->organization);

    uploadLogo($this->organization, FileSamples::png(80, 80), 'new.png');

    $logo = currentLogo($this->organization);
    expect($logo->original_name)->toBe('new.png')
        ->and(logoFiles($this->organization)->pluck('id')->all())->toBe([$logo->id])
        ->and(auditEntries($this->organization, AuditAction::OrganizationUpdated)->last()->changes)
        ->toBe(['logo' => ['from' => $previous->public_id, 'to' => $logo->public_id]]);
    Storage::disk('files')->assertMissing($previous->path);
    Storage::disk('files')->assertExists($logo->path);
});

it('never uses an infected logo and shows that it was refused', function () {
    $this->actingAs($this->owner);
    $this->scanner->reportsInfected();

    uploadLogo($this->organization, FileSamples::png())->assertSessionHasNoErrors();

    expect(currentLogo($this->organization))->toBeNull()
        ->and(auditEntries($this->organization, AuditAction::FileInfected))->toHaveCount(1)
        ->and(auditEntries($this->organization, AuditAction::OrganizationUpdated))->toHaveCount(0);

    $this->get(route('organization.settings.edit', ['organization' => $this->organization->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.logo', null)
            ->where('logoUpload', ['state' => 'infected', 'name' => 'logo.png'])
            ->where('currentOrganization.logoUrl', null));
});

it('stops showing a refused upload after 24 hours', function () {
    $this->actingAs($this->owner);
    $this->scanner->reportsInfected();
    uploadLogo($this->organization, FileSamples::png());

    Carbon::setTestNow(now()->addHours(25));

    $this->get(route('organization.settings.edit', ['organization' => $this->organization->slug]))
        ->assertInertia(fn (Assert $page) => $page->where('logoUpload', null));

    Carbon::setTestNow();
});

it('refuses a file that is not an accepted image with a field error', function (string $bytes, string $name, string $message) {
    $this->actingAs($this->owner);

    uploadLogo($this->organization, $bytes, $name)->assertSessionHasErrors(['logo' => $message]);

    expect(logoFiles($this->organization))->toHaveCount(0)
        ->and(Storage::disk('files')->allFiles())->toBe([]);
})->with([
    'svg' => fn () => [FileSamples::svg(), 'logo.svg', 'This type of file is not accepted.'],
    'html renamed' => fn () => [FileSamples::html(), 'logo.png', 'This type of file is not accepted.'],
    'too large' => fn () => [FileSamples::png().str_repeat("\0", 2 * 1024 * 1024), 'logo.png', 'The file may not be larger than 2 MB.'],
]);

it('requires a file', function () {
    $this->actingAs($this->owner)
        ->post(route('organization.logo.store', ['organization' => $this->organization->slug]))
        ->assertSessionHasErrors('logo');
});

it('lets an older upload finishing late never replace a newer one', function () {
    $this->actingAs($this->owner);
    Queue::fake();
    uploadLogo($this->organization, FileSamples::png(), 'older.png');
    uploadLogo($this->organization, FileSamples::png(80, 80), 'newer.png');
    [$older, $newer] = logoFiles($this->organization)->all();

    withinOrganization($this->organization, fn () => app(CheckFile::class)->handle($newer));
    withinOrganization($this->organization, fn () => app(CheckFile::class)->handle($older));

    expect(currentLogo($this->organization)->id)->toBe($newer->id)
        ->and(withinOrganization($this->organization, fn () => $older->fresh())->attached_at)->toBeNull();
});

it('removes the logo, deletes the file and audits it', function () {
    $this->actingAs($this->owner);
    uploadLogo($this->organization, FileSamples::png());
    $logo = currentLogo($this->organization);

    $this->delete(route('organization.logo.destroy', ['organization' => $this->organization->slug]))
        ->assertRedirect(route('organization.settings.edit', ['organization' => $this->organization->slug]))
        ->assertInertiaFlash('toast.message', 'Logo removed.');

    expect(currentLogo($this->organization))->toBeNull()
        ->and(logoFiles($this->organization))->toHaveCount(0)
        ->and(auditEntries($this->organization, AuditAction::OrganizationUpdated)->last()->changes)
        ->toBe(['logo' => ['from' => $logo->public_id, 'to' => null]]);
    Storage::disk('files')->assertMissing($logo->path);
});

it('does nothing when there is no logo to remove', function () {
    $this->actingAs($this->owner)
        ->delete(route('organization.logo.destroy', ['organization' => $this->organization->slug]))
        ->assertRedirect();

    expect(auditEntries($this->organization, AuditAction::OrganizationUpdated))->toHaveCount(0);
});

it('refuses upload and removal to a member without permission', function () {
    $this->actingAs($this->owner);
    uploadLogo($this->organization, FileSamples::png());
    $logo = currentLogo($this->organization);

    $this->actingAs($this->teacher);
    uploadLogo($this->organization, FileSamples::png(80, 80))->assertForbidden();
    $this->delete(route('organization.logo.destroy', ['organization' => $this->organization->slug]))->assertForbidden();

    expect(currentLogo($this->organization)->id)->toBe($logo->id)
        ->and(logoFiles($this->organization))->toHaveCount(1);
});

it('shows the logo to every active member but not the upload state', function () {
    $this->actingAs($this->owner);
    uploadLogo($this->organization, FileSamples::png());
    $logo = currentLogo($this->organization);

    $this->actingAs($this->teacher)
        ->get(route('organization.settings.edit', ['organization' => $this->organization->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('logoUpload', null)
            ->where('currentOrganization.logoUrl', fn (string $url) => str_contains($url, $logo->public_id))
            ->where('organizations.0.logoUrl', fn (string $url) => str_contains($url, $logo->public_id)));

    $this->get(currentOrganizationLogoUrl($this->teacher, $this->organization))->assertOk();
});

it('shows each organization\'s logo in the switcher, whichever is selected', function () {
    $this->actingAs($this->owner);
    uploadLogo($this->organization, FileSamples::png());
    $other = Organization::factory()->create(['name' => 'Zeta Institute']);
    $other->addMember($this->owner, SystemRole::Owner);

    $this->get(route('dashboard', ['organization' => $other->slug]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentOrganization.logoUrl', null)
            ->where('organizations.0.slug', $this->organization->slug)
            ->where('organizations.0.logoUrl', fn (string $url) => str_contains($url, "/{$this->organization->slug}/files/"))
            ->where('organizations.1.logoUrl', null));
});

function currentOrganizationLogoUrl(User $user, Organization $organization): string
{
    return (string) $user->toUserOrganization($organization)->logoUrl;
}

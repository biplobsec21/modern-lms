<?php

declare(strict_types=1);

use App\Enums\MembershipStatus;
use App\Enums\SystemRole;
use App\Http\Responses\FileResponse;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\User;
use App\Support\Files\FileUrls;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FileSamples;

/*
 * Authorized, expiring downloads (RES-07, RES-15, SEC-08): signed links that
 * expire within 5 minutes, served to active members only, never sniffed, and
 * never before the file is clean.
 */

beforeEach(function () {
    Storage::fake('files');
    Carbon::setTestNow('2027-03-01 10:00:30');

    $this->organization = Organization::factory()->create();
    $this->member = User::factory()->create();
    $this->organization->addMember($this->member, SystemRole::Teacher);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * A file of the organization with real bytes on the faked disk.
 */
function storedFile(Organization $organization, string $state = 'clean', array $attributes = []): MediaFile
{
    $bytes = FileSamples::png();
    $factory = MediaFile::factory()->{$state}();
    $file = $factory->create([
        'organization_id' => $organization->id,
        'original_name' => 'Logo Final (2).png',
        'size' => strlen($bytes),
        'checksum' => hash('sha256', $bytes),
        ...$attributes,
    ]);

    Storage::disk('files')->put($file->path, $bytes);

    return $file;
}

function downloadLink(Organization $organization, MediaFile $file): string
{
    return app(FileUrls::class)->download($organization, $file);
}

it('serves a clean logo inline to an active member, with the protective headers', function () {
    $file = storedFile($this->organization);

    $response = $this->actingAs($this->member)->get(downloadLink($this->organization, $file));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline;')->toContain('Logo Final (2).png')
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=270')
        ->and($response->streamedContent())->toBe(Storage::disk('files')->get($file->path));
});

it('sends any type outside the inline allow-list as an attachment', function () {
    $file = storedFile($this->organization, attributes: ['mime_type' => 'application/pdf', 'original_name' => 'report.pdf']);

    $response = FileResponse::make($file, FileUrls::expiresAt());

    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment;')->toContain('report.pdf')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('withholds a file that is not clean, from its uploader too', function (string $state) {
    $file = storedFile($this->organization, $state, ['uploaded_by' => $this->member->id]);

    $this->actingAs($this->member)->get(downloadLink($this->organization, $file))->assertForbidden();
})->with(['pending', 'infected', 'rejected']);

it('withholds a clean file whose bytes are gone', function () {
    $file = storedFile($this->organization);
    Storage::disk('files')->delete($file->path);

    $this->actingAs($this->member)->get(downloadLink($this->organization, $file))->assertForbidden();
});

it('refuses a link more than 5 minutes after it was issued', function () {
    $link = downloadLink($this->organization, storedFile($this->organization));

    Carbon::setTestNow('2027-03-01 10:04:59');
    $this->actingAs($this->member)->get($link)->assertOk();

    Carbon::setTestNow('2027-03-01 10:05:01');
    $this->actingAs($this->member)->get($link)->assertForbidden();
});

it('never lets a link live longer than 5 minutes, and issues one link per minute', function () {
    $file = storedFile($this->organization);

    Carbon::setTestNow('2027-03-01 10:00:00');
    $first = downloadLink($this->organization, $file);
    Carbon::setTestNow('2027-03-01 10:00:59');
    $sameMinute = downloadLink($this->organization, $file);
    Carbon::setTestNow('2027-03-01 10:01:00');
    $nextMinute = downloadLink($this->organization, $file);

    expect($sameMinute)->toBe($first)
        ->and($nextMinute)->not->toBe($first)
        ->and(FileUrls::expiresAt())->toBe(Carbon::parse('2027-03-01 10:06:00')->getTimestamp());
});

it('refuses a link whose signature or expiry was altered, or that has none', function (Closure $alter) {
    $link = downloadLink($this->organization, storedFile($this->organization));

    $this->actingAs($this->member)->get($alter($link))->assertForbidden();
})->with([
    'signature' => [fn (string $link) => preg_replace('/signature=[0-9a-f]/', 'signature=0', $link)],
    'expiry' => [fn (string $link) => preg_replace('/expires=(\d+)/', 'expires=9999999999', $link)],
    'none' => [fn (string $link) => strtok($link, '?')],
]);

it('answers not found to someone who is not an active member, even with a valid link', function (Closure $person) {
    $link = downloadLink($this->organization, storedFile($this->organization));

    $this->actingAs($person($this->organization))->get($link)->assertNotFound();
})->with([
    'outsider' => [fn () => User::factory()->create()],
    'suspended member' => [function (Organization $organization) {
        $user = User::factory()->create();
        $organization->addMember($user, SystemRole::Teacher, MembershipStatus::Suspended);

        return $user;
    }],
]);

it('sends a guest to the login page', function () {
    $this->get(downloadLink($this->organization, storedFile($this->organization)))->assertRedirect(route('login'));
});

it('names the file only by its public identifier in the link', function () {
    $file = storedFile($this->organization);
    $link = downloadLink($this->organization, $file);

    expect($link)->toContain("/{$this->organization->slug}/files/{$file->public_id}?expires=")
        ->not->toContain($file->path)
        ->not->toContain('organizations/');
});

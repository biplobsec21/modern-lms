<?php

declare(strict_types=1);

/*
 * Choosing an organization's slug (TEN-02). Duplicate names and the reserved
 * words in the configuration are also covered in OrganizationTest.php; the
 * immutable-slug guard in RenameOrganizationActionTest.php.
 */

use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\OrganizationSlugs;
use App\Models\Organization;
use App\Support\Tenancy\ReservedSlugs;
use Illuminate\Support\Facades\Route;

it('derives the slug from the name', function () {
    expect(app(OrganizationSlugs::class)->forNewOrganization('Rajshahi Technical Centre'))->toBe('rajshahi-technical-centre');
});

it('rejects a name with nothing usable in an address', function () {
    expect(fn () => app(OrganizationSlugs::class)->forNewOrganization('—'))->toThrow(InvalidOrganizationName::class);
});

it('skips every taken suffix, including those of deleted organizations', function () {
    Organization::factory()->create(['slug' => 'acme']);
    Organization::factory()->create(['slug' => 'acme-2'])->delete();

    expect(app(OrganizationSlugs::class)->forNewOrganization('Acme'))->toBe('acme-3');
});

it('reserves the first path segment of every application route', function (string $segment) {
    expect(app(ReservedSlugs::class)->contains($segment))->toBeTrue()
        ->and(app(OrganizationSlugs::class)->forNewOrganization($segment))->toBe("{$segment}-2");
})->with(['invitations', 'no-organization', 'login', 'settings', 'set-password', 'up']);

it('reserves a page added later without anyone updating a list', function () {
    expect(app(ReservedSlugs::class)->contains('reports'))->toBeFalse();

    Route::get('reports/overview', fn () => 'ok');

    expect(app(ReservedSlugs::class)->contains('reports'))->toBeTrue();
});

it('compares reserved words without regard to case and never reserves the organization parameter', function () {
    $reserved = app(ReservedSlugs::class);

    expect($reserved->contains('SETTINGS'))->toBeTrue()
        ->and($reserved->all())->not->toContain('{organization}');
});

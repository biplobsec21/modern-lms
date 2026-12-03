<?php

declare(strict_types=1);

use App\Domain\DomainException;
use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\OrganizationNaming;

// Runs on the plain PHPUnit test case: the domain rule needs no application boot.

it('accepts names a URL slug can be derived from', function (string $name, string $slug) {
    $naming = new OrganizationNaming;

    expect($naming->isAcceptable($name))->toBeTrue()
        ->and($naming->slugFor($name))->toBe($slug);

    $naming->assertAcceptable($name);
})->with([
    ['Acme Training', 'acme-training'],
    ['Ünï Organization', 'uni-organization'],
    ['42', '42'],
]);

it('rejects names that leave no URL slug', function (string $name) {
    $naming = new OrganizationNaming;

    expect($naming->isAcceptable($name))->toBeFalse()
        ->and(fn () => $naming->assertAcceptable($name))->toThrow(InvalidOrganizationName::class);
})->with(['!!!', '---', '   ', '']);

it('normalizes surrounding and repeated whitespace', function () {
    expect((new OrganizationNaming)->normalize("  Acme \t  Training "))->toBe('Acme Training');
});

it('reports the violation as a domain exception with a user-facing message', function () {
    $exception = InvalidOrganizationName::hasNoUrlSlug();

    expect($exception)->toBeInstanceOf(DomainException::class)
        ->and($exception->getMessage())->not->toBeEmpty()
        ->and($exception->replacements())->toBe([]);
});

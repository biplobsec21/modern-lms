<?php

declare(strict_types=1);

use App\Domain\DomainException;
use App\Domain\Teams\InvalidTeamName;
use App\Domain\Teams\TeamNaming;

// Runs on the plain PHPUnit test case: the domain rule needs no application boot.

it('accepts names a URL slug can be derived from', function (string $name, string $slug) {
    $naming = new TeamNaming;

    expect($naming->isAcceptable($name))->toBeTrue()
        ->and($naming->slugFor($name))->toBe($slug);

    $naming->assertAcceptable($name);
})->with([
    ['Acme Training', 'acme-training'],
    ['Ünï Team', 'uni-team'],
    ['42', '42'],
]);

it('rejects names that leave no URL slug', function (string $name) {
    $naming = new TeamNaming;

    expect($naming->isAcceptable($name))->toBeFalse()
        ->and(fn () => $naming->assertAcceptable($name))->toThrow(InvalidTeamName::class);
})->with(['!!!', '---', '   ', '']);

it('normalizes surrounding and repeated whitespace', function () {
    expect((new TeamNaming)->normalize("  Acme \t  Training "))->toBe('Acme Training');
});

it('reports the violation as a domain exception with a user-facing message', function () {
    $exception = InvalidTeamName::hasNoUrlSlug();

    expect($exception)->toBeInstanceOf(DomainException::class)
        ->and($exception->getMessage())->not->toBeEmpty()
        ->and($exception->replacements())->toBe([]);
});

<?php

declare(strict_types=1);

use App\Domain\Resources\InvalidResource;
use App\Domain\Resources\ResourceRules;
use App\Enums\ResourceAvailability;
use App\Enums\ResourceKind;
use App\Enums\ResourceType;
use App\Enums\ScanState;

/*
 * The rules of a library resource (openspec: resource-library, "Resource
 * details", "Version details", "Link addresses", "Rights", "Library list").
 */

function detailsRefusal(ResourceKind $kind, array $overrides = []): ?InvalidResource
{
    $values = [
        'title' => 'Torque table', 'author' => null, 'description' => null, 'language' => null,
        'audience' => null, 'rightsNote' => 'Written by our staff.', 'tags' => [], ...$overrides,
    ];

    try {
        ResourceRules::details($kind, $values['title'], $values['author'], $values['description'], $values['language'], ['en', 'bn'], $values['audience'], $values['rightsNote'], $values['tags']);
    } catch (InvalidResource $invalid) {
        return $invalid;
    }

    return null;
}

function versionRefusal(ResourceKind $kind, ?string $label = null, ?string $publishedOn = null, ?string $identifier = null, ?string $address = null): ?InvalidResource
{
    try {
        ResourceRules::version($kind, $label, $publishedOn, $identifier, $address);
    } catch (InvalidResource $invalid) {
        return $invalid;
    }

    return null;
}

it('accepts details at their limits', function () {
    expect(detailsRefusal(ResourceKind::File, [
        'title' => str_repeat('t', 200), 'author' => str_repeat('a', 200), 'description' => str_repeat('d', 2000), 'language' => 'bn',
        'audience' => str_repeat('w', 120), 'rightsNote' => str_repeat('r', 1000), 'tags' => array_fill(0, 10, str_repeat('g', 40)),
    ]))->toBeNull();
});

it('refuses details that break a rule, on the field they belong to', function (array $overrides, string $message, string $field) {
    $refusal = detailsRefusal(ResourceKind::File, $overrides);

    expect($refusal?->getMessage())->toBe($message)
        ->and($refusal?->field())->toBe($field);
})->with([
    'no title' => [['title' => ''], InvalidResource::TITLE, 'title'],
    'a long title' => [['title' => str_repeat('t', 201)], InvalidResource::TOO_LONG, 'title'],
    'a long author' => [['author' => str_repeat('a', 201)], InvalidResource::TOO_LONG, 'author'],
    'a long description' => [['description' => str_repeat('d', 2001)], InvalidResource::TOO_LONG, 'description'],
    'a long audience' => [['audience' => str_repeat('w', 121)], InvalidResource::TOO_LONG, 'audience'],
    'a long rights note' => [['rightsNote' => str_repeat('r', 1001)], InvalidResource::TOO_LONG, 'rights_note'],
    'an unlisted language' => [['language' => 'xx'], InvalidResource::LANGUAGE, 'language'],
    'too many tags' => [['tags' => array_fill(0, 11, 'tag')], InvalidResource::TOO_MANY_TAGS, 'tags'],
    'a long tag' => [['tags' => [str_repeat('g', 41)]], InvalidResource::TAG_TOO_LONG, 'tags'],
]);

it('requires a rights note for a file and for nothing else', function () {
    expect(detailsRefusal(ResourceKind::File, ['rightsNote' => null])?->getMessage())->toBe(InvalidResource::RIGHTS_NOTE)
        ->and(detailsRefusal(ResourceKind::File, ['rightsNote' => null])?->field())->toBe('rights_note')
        ->and(detailsRefusal(ResourceKind::Link, ['rightsNote' => null]))->toBeNull()
        ->and(detailsRefusal(ResourceKind::Reference, ['rightsNote' => null]))->toBeNull();
});

it('requires an ISBN or catalog number for a catalog reference only', function () {
    expect(versionRefusal(ResourceKind::Reference)?->getMessage())->toBe(InvalidResource::IDENTIFIER)
        ->and(versionRefusal(ResourceKind::Reference)?->field())->toBe('identifier')
        ->and(versionRefusal(ResourceKind::Reference, identifier: '978-0-13-468599-1'))->toBeNull()
        ->and(versionRefusal(ResourceKind::File))->toBeNull();
});

it('accepts only a web address for a link', function (?string $address, bool $accepted) {
    $refusal = versionRefusal(ResourceKind::Link, address: $address);

    expect($refusal === null)->toBe($accepted);

    if (! $accepted) {
        expect($refusal->getMessage())->toBe(InvalidResource::ADDRESS)
            ->and($refusal->field())->toBe('url');
    }
})->with([
    'https' => ['https://example.org/safety-guide', true],
    'http' => ['http://example.org', true],
    'an address inside a network' => ['http://10.0.0.5/intranet/guide.pdf', true],
    'none' => [null, false],
    'a script' => ['javascript:alert(1)', false],
    'ftp' => ['ftp://example.org/file', false],
    'no scheme' => ['example.org/guide', false],
    'too long' => ['https://example.org/'.str_repeat('a', 2000), false],
]);

it('checks the label, the date and the number of a version', function () {
    expect(versionRefusal(ResourceKind::File, label: str_repeat('l', 41))?->field())->toBe('label')
        ->and(versionRefusal(ResourceKind::File, identifier: str_repeat('9', 61))?->field())->toBe('identifier')
        ->and(versionRefusal(ResourceKind::File, publishedOn: '2026-02-30')?->getMessage())->toBe(InvalidResource::DATE)
        ->and(versionRefusal(ResourceKind::File, publishedOn: '12/03/2026')?->field())->toBe('published_on')
        ->and(versionRefusal(ResourceKind::File, label: '3rd edition', publishedOn: '2026-03-12', identifier: 'TC-114'))->toBeNull();
});

it('requires a note of at most 500 characters when superseding', function () {
    expect(fn () => ResourceRules::note(null))->toThrow(InvalidResource::class, InvalidResource::NOTE)
        ->and(fn () => ResourceRules::note(str_repeat('n', 501)))->toThrow(InvalidResource::class, InvalidResource::TOO_LONG);

    ResourceRules::note(str_repeat('n', 500));
});

it('reads availability from the archive and the file check', function (bool $archived, ?ScanState $file, ResourceAvailability $expected) {
    expect(ResourceAvailability::of($archived, $file))->toBe($expected);
})->with([
    'a link' => [false, null, ResourceAvailability::Available],
    'a clean file' => [false, ScanState::Clean, ResourceAvailability::Available],
    'a pending file' => [false, ScanState::Pending, ResourceAvailability::Checking],
    'an infected file' => [false, ScanState::Infected, ResourceAvailability::Refused],
    'a rejected file' => [false, ScanState::Rejected, ResourceAvailability::Refused],
    'archived with a clean file' => [true, ScanState::Clean, ResourceAvailability::Archived],
    'archived with a refused file' => [true, ScanState::Infected, ResourceAvailability::Archived],
]);

it('files each format under its type', function (string $extension, ResourceType $type) {
    expect(ResourceType::ofFile($extension))->toBe($type);
})->with([
    ['pdf', ResourceType::Pdf], ['docx', ResourceType::Document], ['txt', ResourceType::Document],
    ['xlsx', ResourceType::Spreadsheet], ['csv', ResourceType::Spreadsheet], ['pptx', ResourceType::Presentation],
    ['png', ResourceType::Image], ['JPG', ResourceType::Image], ['webp', ResourceType::Image],
]);

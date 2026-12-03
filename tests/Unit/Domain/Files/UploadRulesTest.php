<?php

declare(strict_types=1);

use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Domain\Files\UploadRules;
use Tests\Support\FileSamples;
use Tests\TestCase;

/*
 * Upload checks (RES-06, RES-09, SEC-08): the type is read from the bytes,
 * refused types never pass, and the name must match the content.
 */

uses(TestCase::class);

function checkUpload(string $bytes, string $name): string
{
    return app(UploadRules::class)->check(FilePurpose::OrganizationLogo, FileSamples::temporary($bytes), $name)->mimeType;
}

function refusalOf(string $bytes, string $name): ?string
{
    try {
        checkUpload($bytes, $name);
    } catch (UploadRefused $refused) {
        return $refused->reason;
    }

    return null;
}

it('accepts a PNG, JPEG or WebP logo', function (string $bytes, string $name, string $type) {
    expect(checkUpload($bytes, $name))->toBe($type);
})->with([
    'png' => fn () => [FileSamples::png(), 'Logo Final (2).png', 'image/png'],
    'jpeg' => fn () => [FileSamples::jpeg(), 'logo.jpeg', 'image/jpeg'],
    'jpg' => fn () => [FileSamples::jpeg(), 'LOGO.JPG', 'image/jpeg'],
    'webp' => fn () => [FileSamples::webp(), 'logo.webp', 'image/webp'],
]);

it('refuses a file over the limit and states the limit', function () {
    config(['lms.files.limits.organization_logo' => 1024]);

    try {
        checkUpload(FileSamples::png(400, 400).str_repeat("\0", 2048), 'logo.png');
        $this->fail('The upload was accepted.');
    } catch (UploadRefused $refused) {
        expect($refused->reason)->toBe(UploadRefused::TOO_LARGE)
            ->and($refused->translated('en'))->toBe('The file may not be larger than 1 KB.');
    }
});

it('states a 2 MB limit in megabytes', function () {
    expect(UploadRefused::tooLarge(2 * 1024 * 1024)->translated('en'))->toBe('The file may not be larger than 2 MB.');
});

it('refuses an empty file', function () {
    expect(refusalOf('', 'logo.png'))->toBe(UploadRefused::EMPTY);
});

it('refuses an HTML document renamed to a picture', function () {
    expect(refusalOf(FileSamples::html(), 'logo.png'))->toBe(UploadRefused::TYPE_REFUSED);
});

it('refuses every stated-refused kind of file', function (string $bytes, string $name) {
    expect(refusalOf($bytes, $name))->toBe(UploadRefused::TYPE_REFUSED);
})->with([
    'svg' => fn () => [FileSamples::svg(), 'logo.svg'],
    'svg renamed' => fn () => [FileSamples::svg(), 'logo.png'],
    'executable' => fn () => [FileSamples::executable(), 'setup.exe'],
    'executable renamed' => fn () => [FileSamples::executable(), 'logo.png'],
    'macro document by name' => fn () => [FileSamples::png(), 'budget.xlsm'],
    'archive' => fn () => [FileSamples::zip(), 'logos.zip'],
    'archive renamed' => fn () => [FileSamples::zip(), 'logo.png'],
    'picture named as a script' => fn () => [FileSamples::png(), 'logo.php'],
]);

it('refuses a type the purpose does not accept', function () {
    expect(refusalOf("%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n", 'logo.pdf'))->toBe(UploadRefused::TYPE_NOT_ALLOWED);
});

it('refuses a name that does not match the content', function (string $bytes, string $name) {
    expect(refusalOf($bytes, $name))->toBe(UploadRefused::NAME_MISMATCH);
})->with([
    'jpeg named png' => fn () => [FileSamples::jpeg(), 'logo.png'],
    'png named webp' => fn () => [FileSamples::png(), 'logo.webp'],
    'no extension' => fn () => [FileSamples::png(), 'logo'],
]);

it('keeps only a clean base name', function (string $given, string $kept) {
    expect(UploadRules::cleanName($given))->toBe($kept);
})->with([
    'plain' => ['Logo Final (2).png', 'Logo Final (2).png'],
    'path parts' => ['../../etc/passwd.png', 'passwd.png'],
    'windows path' => ['C:\\Users\\me\\logo.png', 'logo.png'],
    'control characters' => ["lo\x00go\n.png", 'logo.png'],
    'nothing left' => ['..', 'file'],
]);

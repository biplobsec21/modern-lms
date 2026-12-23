<?php

declare(strict_types=1);

use App\Domain\Files\FilePurpose;
use App\Domain\Files\OfficeDocument;
use App\Domain\Files\UploadRefused;
use App\Domain\Files\UploadRules;
use Tests\Support\FileSamples;
use Tests\TestCase;

/*
 * The files the resource library accepts (RES-06) and what the type
 * detector reports for each. If a PHP build reports something else for one
 * of these samples, this file fails, not a teacher's upload.
 */

uses(TestCase::class);

function resourceType(string $bytes, string $name): string
{
    return app(UploadRules::class)->check(FilePurpose::Resource, FileSamples::temporary($bytes), $name)->mimeType;
}

function resourceRefusal(string $bytes, string $name): ?UploadRefused
{
    try {
        resourceType($bytes, $name);
    } catch (UploadRefused $refused) {
        return $refused;
    }

    return null;
}

it('reports the expected type for a sample of every accepted format', function (Closure $bytes, string $type) {
    expect(UploadRules::detectType(FileSamples::temporary($bytes())))->toBe($type);
})->with([
    'pdf' => [fn () => FileSamples::pdf(), 'application/pdf'],
    'docx' => [fn () => FileSamples::office('docx'), OfficeDocument::MEDIA_TYPES['docx']],
    'xlsx' => [fn () => FileSamples::office('xlsx'), OfficeDocument::MEDIA_TYPES['xlsx']],
    'pptx' => [fn () => FileSamples::office('pptx'), OfficeDocument::MEDIA_TYPES['pptx']],
    'docx in another order' => [fn () => FileSamples::office('docx', ['relsFirst' => true]), 'application/zip'],
    'txt' => [fn () => FileSamples::text(), 'text/plain'],
    'csv' => [fn () => FileSamples::csv(), 'text/csv'],
    'csv with one column' => [fn () => FileSamples::csv(oneColumn: true), 'text/plain'],
    'png' => [fn () => FileSamples::png(), 'image/png'],
]);

it('accepts every format of the library', function (Closure $bytes, string $name, string $type) {
    expect(resourceType($bytes(), $name))->toBe($type);
})->with([
    'pdf' => [fn () => FileSamples::pdf(), 'Torque table.pdf', 'application/pdf'],
    'docx' => [fn () => FileSamples::office('docx'), 'Handout.DOCX', OfficeDocument::MEDIA_TYPES['docx']],
    'docx the detector calls an archive' => [fn () => FileSamples::office('docx', ['relsFirst' => true]), 'handout.docx', OfficeDocument::MEDIA_TYPES['docx']],
    'xlsx' => [fn () => FileSamples::office('xlsx'), 'marks.xlsx', OfficeDocument::MEDIA_TYPES['xlsx']],
    'pptx' => [fn () => FileSamples::office('pptx'), 'slides.pptx', OfficeDocument::MEDIA_TYPES['pptx']],
    'txt' => [fn () => FileSamples::text(), 'checklist.txt', 'text/plain'],
    'csv' => [fn () => FileSamples::csv(), 'marks.csv', 'text/csv'],
    'csv with one column' => [fn () => FileSamples::csv(oneColumn: true), 'tools.csv', 'text/plain'],
    'png' => [fn () => FileSamples::png(), 'diagram.png', 'image/png'],
    'jpeg' => [fn () => FileSamples::jpeg(), 'photo.jpg', 'image/jpeg'],
    'webp' => [fn () => FileSamples::webp(), 'photo.webp', 'image/webp'],
]);

it('refuses what the library does not take', function (Closure $bytes, string $name, string $reason) {
    expect(resourceRefusal($bytes(), $name)?->reason)->toBe($reason);
})->with([
    'an archive' => [fn () => FileSamples::zip(), 'files.zip', UploadRefused::TYPE_REFUSED],
    'an executable' => [fn () => FileSamples::executable(), 'setup.exe', UploadRefused::TYPE_REFUSED],
    'a web page' => [fn () => FileSamples::html(), 'page.html', UploadRefused::TYPE_REFUSED],
    'a web page named as text' => [fn () => FileSamples::html(), 'page.txt', UploadRefused::TYPE_REFUSED],
    'a script named as text' => [fn () => "#!/bin/sh\necho hi\n", 'notes.txt', UploadRefused::TYPE_REFUSED],
    'an older Word file' => [fn () => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 512), 'old.doc', UploadRefused::TYPE_NOT_ALLOWED],
    'a PDF named as a document' => [fn () => FileSamples::pdf(), 'report.docx', UploadRefused::NAME_MISMATCH],
    'a document named as a PDF' => [fn () => FileSamples::office('docx'), 'report.pdf', UploadRefused::NAME_MISMATCH],
    'text named as a PDF' => [fn () => FileSamples::text(), 'notes.pdf', UploadRefused::NAME_MISMATCH],
    'a workbook named as a document' => [fn () => FileSamples::office('xlsx'), 'marks.docx', UploadRefused::NAME_MISMATCH],
    'an archive named as a document' => [fn () => FileSamples::zip(), 'files.docx', UploadRefused::DOCUMENT_UNREADABLE],
    'a macro-enabled document named as a plain one' => [fn () => FileSamples::office('docx', ['main' => 'application/vnd.ms-word.document.macroEnabled.main+xml', 'parts' => ['word/vbaProject.bin' => 'x']]), 'letter.docx', UploadRefused::DOCUMENT_MACROS],
    'a workbook that expands too far' => [fn () => FileSamples::office('xlsx', ['parts' => ['xl/worksheets/sheet1.xml' => str_repeat("\0", OfficeDocument::MAX_EXPANDED_BYTES + 1024)]]), 'big.xlsx', UploadRefused::DOCUMENT_EXPANDS],
]);

it('names the accepted formats when the type is not one of them', function () {
    expect(resourceRefusal("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 512), 'old.doc')?->translated('en'))
        ->toBe('Upload a file of type PDF, Word (.docx), Excel (.xlsx), PowerPoint (.pptx), text (.txt), CSV, PNG, JPEG, WebP.');
});

it('states the 25 MB limit', function () {
    config(['lms.files.limits.resource' => 25 * 1024 * 1024]);
    $path = FileSamples::temporary(FileSamples::pdf());
    $handle = fopen($path, 'r+b');
    ftruncate($handle, 25 * 1024 * 1024 + 1);
    fclose($handle);

    try {
        app(UploadRules::class)->check(FilePurpose::Resource, $path, 'big.pdf');
        $this->fail('The upload was accepted.');
    } catch (UploadRefused $refused) {
        expect($refused->reason)->toBe(UploadRefused::TOO_LARGE)
            ->and($refused->translated('en'))->toBe('The file may not be larger than 25 MB.');
    } finally {
        @unlink($path);
    }
});

it('keeps one type per extension for the image purposes', function (FilePurpose $purpose) {
    expect($purpose->mediaTypes())->toBe(['image/png', 'image/jpeg', 'image/webp'])
        ->and($purpose->allowedTypes()['jpg'])->toBe(['image/jpeg']);
})->with([FilePurpose::OrganizationLogo, FilePurpose::LessonImage]);

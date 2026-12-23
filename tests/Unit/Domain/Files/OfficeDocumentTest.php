<?php

declare(strict_types=1);

use App\Domain\Files\OfficeDocument;
use Tests\Support\FileSamples;

/*
 * What is looked for inside a Word, Excel or PowerPoint file (SEC-08): the
 * format its name states, no macros, no ActiveX, and a bounded size.
 */

function officeProblem(string $extension, array $options = [], ?string $named = null): ?string
{
    return OfficeDocument::problem(FileSamples::temporary(FileSamples::office($extension, $options)), $named ?? $extension);
}

it('accepts a plain document of each format', function (string $extension) {
    expect(officeProblem($extension))->toBeNull();
})->with(['docx', 'xlsx', 'pptx']);

it('accepts a document whose parts are in an order the type detector does not know', function () {
    expect(officeProblem('docx', ['relsFirst' => true]))->toBeNull();
});

it('accepts a document with an embedded workbook', function () {
    expect(officeProblem('pptx', ['parts' => ['ppt/embeddings/Microsoft_Excel_Sheet1.xlsx' => 'x']]))->toBeNull();
});

it('refuses macros and ActiveX controls', function (array $options) {
    expect(officeProblem('docx', $options))->toBe(OfficeDocument::MACROS);
})->with([
    'a macro project' => [['parts' => ['word/vbaProject.bin' => 'x']]],
    'a macro project in another folder and case' => [['parts' => ['customUI/VBAPROJECT.BIN' => 'x']]],
    'an ActiveX part' => [['parts' => ['word/activeX/activeX1.bin' => 'x']]],
    'a macro-enabled main part' => [['main' => 'application/vnd.ms-word.document.macroEnabled.main+xml']],
    'a declared macro project' => [['parts' => ['docProps/x.xml' => ''], 'main' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml" /><Override PartName="/word/x.bin" ContentType="application/vnd.ms-office.vbaProject']],
]);

it('refuses a container that is not the format its name states', function (Closure $path, string $named) {
    expect(OfficeDocument::problem($path(), $named))->toBe(OfficeDocument::UNREADABLE);
})->with([
    'a workbook named as a document' => [fn () => FileSamples::temporary(FileSamples::office('xlsx')), 'docx'],
    'a template' => [fn () => FileSamples::temporary(FileSamples::office('docx', ['main' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.template.main+xml'])), 'docx'],
    'no list of parts' => [fn () => FileSamples::temporary(FileSamples::office('docx', ['contentTypes' => false])), 'docx'],
    'an ordinary archive' => [fn () => FileSamples::temporary(FileSamples::zip()), 'docx'],
    'not an archive at all' => [fn () => FileSamples::temporary(FileSamples::pdf()), 'docx'],
    'an extension that is not an office format' => [fn () => FileSamples::temporary(FileSamples::office('docx')), 'pdf'],
]);

it('refuses a container with too many parts', function () {
    expect(officeProblem('xlsx', ['filler' => OfficeDocument::MAX_PARTS]))->toBe(OfficeDocument::EXPANDS);
});

it('refuses a small container that declares a huge expanded size', function () {
    // Zeros compress to almost nothing: 201 MB of them make a file of a few hundred kilobytes.
    $bytes = FileSamples::office('xlsx', ['parts' => ['xl/worksheets/sheet1.xml' => str_repeat("\0", OfficeDocument::MAX_EXPANDED_BYTES + 1024 * 1024)]]);

    expect(strlen($bytes))->toBeLessThan(1024 * 1024)
        ->and(OfficeDocument::problem(FileSamples::temporary($bytes), 'xlsx'))->toBe(OfficeDocument::EXPANDS);
});

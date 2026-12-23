<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Files\Scanning\LocalFileScanner;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

/**
 * Real file bytes for upload tests, written to temporary files: images made
 * with GD, plus the kinds of file the upload policy refuses.
 */
final class FileSamples
{
    /** The standard antivirus test string; harmless, flagged by every scanner. */
    public const string EICAR = LocalFileScanner::EICAR;

    public static function png(int $width = 64, int $height = 64): string
    {
        return self::image('png', $width, $height);
    }

    public static function jpeg(int $width = 64, int $height = 64): string
    {
        return self::image('jpeg', $width, $height);
    }

    public static function webp(int $width = 64, int $height = 64): string
    {
        return self::image('webp', $width, $height);
    }

    /**
     * A JPEG carrying an EXIF block with a camera make, to show re-encoding
     * drops metadata.
     */
    public static function jpegWithExif(): string
    {
        $jpeg = self::jpeg();
        $exif = "Exif\0\0".'II*'."\0".pack('V', 8).pack('v', 1)
            .pack('v', 0x010F).pack('v', 2).pack('V', 12).pack('V', 26).pack('V', 0)
            ."SecretCamera\0";
        $segment = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;

        return "\xFF\xD8".$segment.substr($jpeg, 2);
    }

    public static function html(): string
    {
        return "<!DOCTYPE html>\n<html><head><title>x</title></head><body><script>alert(1)</script></body></html>\n";
    }

    public static function svg(): string
    {
        return '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(1)</script></svg>';
    }

    public static function executable(): string
    {
        // A minimal DOS/PE header is enough for content detection.
        $header = 'MZ'.str_repeat("\0", 58).pack('V', 64);

        return $header.'PE'."\0\0".str_repeat("\0", 256);
    }

    public static function zip(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lms-zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('readme.txt', 'hello');
        $zip->close();

        return (string) file_get_contents($path);
    }

    public static function pdf(): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [] /Count 0 >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    }

    public static function text(): string
    {
        return "Workshop safety checklist\n\n1. Wear eye protection.\n2. Check the cables.\n";
    }

    /**
     * With a header row and commas the detector calls it CSV; one column is
     * plain text to it.
     */
    public static function csv(bool $oneColumn = false): string
    {
        return $oneColumn ? "Tools to bring\nGloves\nGoggles\n" : "name,score\nAmina,82\nRahim,74\n";
    }

    /**
     * A minimal Word, Excel or PowerPoint container. Options:
     *
     *  - `main`: the content type declared for the main part, in place of the
     *    format's own;
     *  - `parts`: extra parts, name => content;
     *  - `contentTypes`: false leaves the list of parts out;
     *  - `relsFirst`: true writes the relationships before the list of parts,
     *    an order the type detector does not recognize;
     *  - `filler`: a number of extra empty parts.
     *
     * @param  array{main?: string, parts?: array<string, string>, contentTypes?: bool, relsFirst?: bool, filler?: int}  $options
     */
    public static function office(string $extension, array $options = []): string
    {
        [$format, $mainPart] = match ($extension) {
            'docx' => ['wordprocessingml.document', 'word/document.xml'],
            'xlsx' => ['spreadsheetml.sheet', 'xl/workbook.xml'],
            'pptx' => ['presentationml.presentation', 'ppt/presentation.xml'],
            default => throw new RuntimeException("No office sample for [{$extension}]."),
        };

        $main = $options['main'] ?? "application/vnd.openxmlformats-officedocument.{$format}.main+xml";
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $contentTypes = $xml.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/'.$mainPart.'" ContentType="'.$main.'"/></Types>';
        $rels = $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="'.$mainPart.'"/></Relationships>';

        $parts = ($options['relsFirst'] ?? false)
            ? ['_rels/.rels' => $rels, '[Content_Types].xml' => $contentTypes]
            : ['[Content_Types].xml' => $contentTypes, '_rels/.rels' => $rels];

        if (($options['contentTypes'] ?? true) === false) {
            unset($parts['[Content_Types].xml']);
        }

        $parts[$mainPart] = $xml.'<root/>';
        $parts = [...$parts, ...($options['parts'] ?? [])];

        for ($index = 0; $index < ($options['filler'] ?? 0); $index++) {
            $parts["filler/part{$index}.xml"] = '';
        }

        $path = tempnam(sys_get_temp_dir(), 'lms-office');
        $zip = new ZipArchive;
        $zip->open((string) $path, ZipArchive::OVERWRITE);

        foreach ($parts as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        return (string) file_get_contents((string) $path);
    }

    /**
     * Bytes in a temporary file, as an upload with the given client name.
     */
    public static function upload(string $bytes, string $name): UploadedFile
    {
        return new UploadedFile(self::temporary($bytes), $name, null, null, true);
    }

    public static function temporary(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'lms-file');

        if ($path === false || file_put_contents($path, $bytes) === false) {
            throw new RuntimeException('Could not write a sample file.');
        }

        return $path;
    }

    private static function image(string $format, int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 22, 163, 74));

        ob_start();
        match ($format) {
            'png' => imagepng($image),
            'jpeg' => imagejpeg($image, null, 90),
            'webp' => imagewebp($image, null, 90),
        };

        return (string) ob_get_clean();
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\Files;

use ZipArchive;

/**
 * Looks inside a Word, Excel or PowerPoint file (SEC-08). Such a file is a
 * ZIP container whose `[Content_Types].xml` says what its parts are. The
 * type detector cannot tell a macro-enabled document from a plain one when
 * the file name lies, so the stated policy is enforced here:
 *
 *  - the container declares the main part of the format its name states;
 *  - it holds no macros and no ActiveX controls;
 *  - it has a bounded number of parts and a bounded expanded size, read from
 *    the container's own table. Nothing is extracted.
 *
 * Embedded objects (a chart's workbook, an equation) are allowed: refusing
 * them would refuse ordinary teaching documents, and the malware scanner
 * unpacks office files.
 */
final class OfficeDocument
{
    public const string MACROS = 'macros';

    public const string UNREADABLE = 'unreadable';

    public const string EXPANDS = 'expands';

    public const int MAX_PARTS = 2000;

    public const int MAX_EXPANDED_BYTES = 200 * 1024 * 1024;

    /**
     * What the type detector calls a container it does not recognize.
     */
    public const string CONTAINER_TYPE = 'application/zip';

    /**
     * The media type of each format, by file name extension.
     */
    public const array MEDIA_TYPES = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    private const string CONTENT_TYPES = '[Content_Types].xml';

    /**
     * The list of parts is small in any real document.
     */
    private const int MAX_CONTENT_TYPES_BYTES = 1024 * 1024;

    /**
     * Why the file is refused, or null when it is an acceptable document of
     * the format the extension states.
     *
     * @return self::MACROS|self::UNREADABLE|self::EXPANDS|null
     */
    public static function problem(string $path, string $extension): ?string
    {
        $format = self::MEDIA_TYPES[strtolower($extension)] ?? null;

        if ($format === null) {
            return self::UNREADABLE;
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return self::UNREADABLE;
        }

        try {
            return self::inspect($zip, $format);
        } finally {
            $zip->close();
        }
    }

    /**
     * @return self::MACROS|self::UNREADABLE|self::EXPANDS|null
     */
    private static function inspect(ZipArchive $zip, string $format): ?string
    {
        if ($zip->numFiles > self::MAX_PARTS) {
            return self::EXPANDS;
        }

        $expanded = 0;
        $contentTypesSize = null;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $part = $zip->statIndex($index);

            if ($part === false) {
                return self::UNREADABLE;
            }

            $name = strtolower(str_replace('\\', '/', (string) $part['name']));

            if (basename($name) === 'vbaproject.bin' || str_starts_with($name, 'activex/') || str_contains($name, '/activex/')) {
                return self::MACROS;
            }

            if ($name === strtolower(self::CONTENT_TYPES)) {
                $contentTypesSize = (int) $part['size'];
            }

            $expanded += (int) $part['size'];

            if ($expanded > self::MAX_EXPANDED_BYTES) {
                return self::EXPANDS;
            }
        }

        if ($contentTypesSize === null || $contentTypesSize > self::MAX_CONTENT_TYPES_BYTES) {
            return self::UNREADABLE;
        }

        $contentTypes = $zip->getFromName(self::CONTENT_TYPES, self::MAX_CONTENT_TYPES_BYTES);

        if (! is_string($contentTypes)) {
            return self::UNREADABLE;
        }

        // The declared types are read as text: the list is never parsed as
        // XML, so nothing it could reference is ever loaded.
        preg_match_all('/ContentType\s*=\s*(["\'])(.*?)\1/i', $contentTypes, $matches);
        $declared = array_map(strtolower(...), $matches[2]);

        foreach ($declared as $type) {
            if (str_contains($type, 'macroenabled') || str_contains($type, 'vbaproject') || str_contains($type, 'activex')) {
                return self::MACROS;
            }
        }

        return in_array(strtolower($format).'.main+xml', $declared, true) ? null : self::UNREADABLE;
    }
}

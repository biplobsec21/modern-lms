<?php

declare(strict_types=1);

namespace App\Domain\Files;

use finfo;

/**
 * The upload checks (RES-06, RES-09, SEC-08), in order:
 *
 *  1. the file is not empty and not larger than the purpose allows;
 *  2. neither its detected type nor its extension is on the refused list;
 *  3. its detected type is one the purpose accepts;
 *  4. its extension belongs to that detected type.
 *
 * The type is read from the bytes, never from what the browser sent. The
 * background check runs the same rules again on the stored bytes.
 */
final class UploadRules
{
    /**
     * @throws UploadRefused
     */
    public function check(FilePurpose $purpose, string $path, string $originalName): DetectedFile
    {
        $size = (int) @filesize($path);

        if ($size <= 0) {
            throw UploadRefused::empty();
        }

        if ($size > $purpose->maxBytes()) {
            throw UploadRefused::tooLarge($purpose->maxBytes());
        }

        $extension = self::extensionOf($originalName);
        $mimeType = self::detectType($path);

        if (UploadPolicy::refuses($mimeType, $extension)) {
            throw UploadRefused::typeRefused();
        }

        $allowed = $purpose->allowedTypes();

        if (! in_array($mimeType, $allowed, true)) {
            throw UploadRefused::typeNotAllowed($purpose);
        }

        if (($allowed[$extension] ?? null) !== $mimeType) {
            throw UploadRefused::nameMismatch();
        }

        return new DetectedFile($extension, $mimeType, $size);
    }

    public static function detectType(string $path): string
    {
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        return is_string($type) ? strtolower($type) : 'application/octet-stream';
    }

    public static function extensionOf(string $name): string
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);

        return strtolower(trim($extension));
    }

    /**
     * The name to keep on the record: the base name only, without control
     * characters or path parts, at most 255 characters (RES-08).
     */
    public static function cleanName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = trim($name, " .\t");

        if ($name === '') {
            return 'file';
        }

        return mb_substr($name, -255);
    }
}

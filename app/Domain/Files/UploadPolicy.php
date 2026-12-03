<?php

declare(strict_types=1);

namespace App\Domain\Files;

/**
 * The stated upload policy (SEC-08, RES-15): types refused for every purpose,
 * checked before a purpose's own list so no purpose can let one through, and
 * the types that may be displayed in the page.
 */
final class UploadPolicy
{
    /**
     * Media types refused for every purpose: SVG, HTML and scripts,
     * executables, macro-enabled office documents and archives.
     */
    public const array REFUSED_TYPES = [
        'image/svg+xml',
        'text/html',
        'application/xhtml+xml',
        'text/xml',
        'application/xml',
        'text/javascript',
        'application/javascript',
        'application/x-javascript',
        'text/x-shellscript',
        'application/x-sh',
        'text/x-php',
        'application/x-dosexec',
        'application/vnd.microsoft.portable-executable',
        'application/x-msdownload',
        'application/x-msdos-program',
        'application/x-executable',
        'application/x-elf',
        'application/x-sharedlib',
        'application/x-pie-executable',
        'application/x-mach-binary',
        'application/java-archive',
        'application/vnd.ms-word.document.macroenabled.12',
        'application/vnd.ms-word.template.macroenabled.12',
        'application/vnd.ms-excel.sheet.macroenabled.12',
        'application/vnd.ms-excel.template.macroenabled.12',
        'application/vnd.ms-powerpoint.presentation.macroenabled.12',
        'application/zip',
        'application/x-zip-compressed',
        'application/vnd.rar',
        'application/x-rar',
        'application/x-rar-compressed',
        'application/x-7z-compressed',
        'application/x-tar',
        'application/gzip',
        'application/x-gzip',
        'application/x-bzip2',
        'application/x-xz',
    ];

    /**
     * File name extensions refused for every purpose, whatever the content.
     */
    public const array REFUSED_EXTENSIONS = [
        'svg', 'svgz', 'html', 'htm', 'xhtml', 'shtml', 'xml', 'js', 'mjs', 'php', 'phtml',
        'exe', 'dll', 'msi', 'com', 'bat', 'cmd', 'scr', 'ps1', 'sh', 'app', 'bin', 'elf', 'jar', 'apk',
        'docm', 'dotm', 'xlsm', 'xltm', 'xlam', 'pptm', 'potm', 'ppsm',
        'zip', 'rar', '7z', 'tar', 'gz', 'tgz', 'bz2', 'xz',
    ];

    /**
     * Types a browser may display in the page; every other type is sent as
     * an attachment (RES-15).
     */
    public const array INLINE_TYPES = [
        'image/png',
        'image/jpeg',
        'image/webp',
    ];

    public static function refuses(string $mimeType, string $extension): bool
    {
        return in_array(strtolower($mimeType), self::REFUSED_TYPES, true)
            || in_array(strtolower($extension), self::REFUSED_EXTENSIONS, true);
    }

    public static function displaysInline(string $mimeType): bool
    {
        return in_array(strtolower($mimeType), self::INLINE_TYPES, true);
    }
}

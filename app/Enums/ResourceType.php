<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What the library lists and filters a resource by (RES-04): the format of
 * its current file, or that it is a link or a catalog reference.
 */
enum ResourceType: string
{
    case Pdf = 'pdf';
    case Document = 'document';
    case Spreadsheet = 'spreadsheet';
    case Presentation = 'presentation';
    case Image = 'image';
    case Link = 'link';
    case Reference = 'reference';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pdf => 'PDF',
            self::Document => 'Document',
            self::Spreadsheet => 'Spreadsheet',
            self::Presentation => 'Presentation',
            self::Image => 'Image',
            self::Link => 'Link',
            self::Reference => 'Catalog reference',
        };
    }

    /**
     * The type of a file, from its checked file name extension.
     */
    public static function ofFile(string $extension): self
    {
        return match (strtolower($extension)) {
            'pdf' => self::Pdf,
            'xlsx', 'csv' => self::Spreadsheet,
            'pptx' => self::Presentation,
            'png', 'jpg', 'jpeg', 'webp' => self::Image,
            default => self::Document,
        };
    }
}

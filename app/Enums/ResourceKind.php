<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a library resource is (RES-01). Chosen when it is added and never
 * changed: superseding gives a file a new file, a link a new address and a
 * catalog reference a new edition.
 */
enum ResourceKind: string
{
    case File = 'file';
    case Link = 'link';
    case Reference = 'reference';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::File => 'File',
            self::Link => 'Link',
            self::Reference => 'Catalog reference',
        };
    }
}

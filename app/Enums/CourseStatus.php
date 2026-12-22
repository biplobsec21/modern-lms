<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a course is in its life (CRS-08). Every course is a draft until the
 * lifecycle sub-task adds review, publication and archiving.
 */
enum CourseStatus: string
{
    case Draft = 'draft';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
        };
    }
}

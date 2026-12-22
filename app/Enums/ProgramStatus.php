<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a program is in its life. Every program is a draft until the
 * lifecycle sub-task adds further states.
 */
enum ProgramStatus: string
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

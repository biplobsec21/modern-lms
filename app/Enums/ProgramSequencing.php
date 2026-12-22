<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the courses of a program are taken (CRS-03). Stored only: nothing
 * enforces it until enrollment exists.
 */
enum ProgramSequencing: string
{
    case AnyOrder = 'any_order';
    case InOrder = 'in_order';

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::AnyOrder => 'In any order',
            self::InOrder => 'In the listed order',
        };
    }
}

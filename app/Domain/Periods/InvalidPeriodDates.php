<?php

declare(strict_types=1);

namespace App\Domain\Periods;

use App\Domain\DomainException;

/**
 * A period's days out of order (ORG-14).
 */
class InvalidPeriodDates extends DomainException
{
    public const string ENDS_BEFORE_START = 'The end date cannot be before the start date.';

    public const string GRADES_CLOSE_BEFORE_END = 'Grades cannot close before the period ends.';

    public static function endsBeforeStart(): self
    {
        return new self(self::ENDS_BEFORE_START);
    }

    public static function gradesCloseBeforeEnd(): self
    {
        return new self(self::GRADES_CLOSE_BEFORE_END);
    }

    /**
     * The form field the error belongs on.
     */
    public function field(): string
    {
        return $this->getMessage() === self::ENDS_BEFORE_START ? 'ends_on' : 'grades_close_on';
    }
}

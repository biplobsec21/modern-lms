<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use RuntimeException;

/**
 * A course that does not pass its publication checks was submitted or
 * published (CRS-08). It carries the report, so the page can list what is
 * missing; it is not a plain DomainException because one message cannot
 * say it.
 */
final class CourseNotReady extends RuntimeException
{
    public const string MESSAGE = 'The course is not ready to be published.';

    public function __construct(public readonly PublicationReport $report)
    {
        parent::__construct(self::MESSAGE);
    }
}

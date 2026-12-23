<?php

declare(strict_types=1);

namespace App\Domain\Courses;

use App\Enums\CourseMove;
use App\Enums\CourseStatus;

/**
 * The moves a course may make (CRS-01, CRS-08). Given where a course stands
 * (its status, whether a review is open, whether it has a version) this
 * says which status each move leads to, or that the move is not allowed.
 *
 * | Move      | Allowed when                                   | Leads to                      |
 * |-----------|------------------------------------------------|-------------------------------|
 * | submit    | draft, published or suspended; no open review  | in review (from draft), else same |
 * | withdraw  | a review is open                               | draft (from in review), else same |
 * | send back | a review is open                               | draft (from in review), else same |
 * | publish   | draft, in review, published or suspended       | published; suspended stays suspended |
 * | suspend   | published                                      | suspended                     |
 * | resume    | suspended                                      | published                     |
 * | archive   | draft, published or suspended; no open review  | archived                      |
 * | restore   | archived                                       | suspended if it has a version, else draft |
 * | retire    | has a version; published, suspended or archived; no open review | retired |
 *
 * Whether there is anything to publish, and whether the course passes its
 * checks, is for the Action to ask (PublicationRules, the content hash).
 */
final readonly class CourseLifecycle
{
    public function __construct(
        public CourseStatus $status,
        public bool $reviewOpen,
        public bool $hasVersion,
    ) {}

    /**
     * The status after the move.
     *
     * @throws CourseMoveNotAllowed
     */
    public function next(CourseMove $move): CourseStatus
    {
        $next = $this->target($move);

        if ($next === null) {
            throw CourseMoveNotAllowed::make();
        }

        return $next;
    }

    public function allows(CourseMove $move): bool
    {
        return $this->target($move) !== null;
    }

    /**
     * The moves open to this course, whoever asks.
     *
     * @return list<CourseMove>
     */
    public function moves(): array
    {
        return array_values(array_filter(CourseMove::cases(), $this->allows(...)));
    }

    /**
     * Details, outline, lessons and lesson images may change only while
     * this is true.
     */
    public function isOpenForEditing(): bool
    {
        return ! $this->reviewOpen
            && in_array($this->status, [CourseStatus::Draft, CourseStatus::Published, CourseStatus::Suspended], true);
    }

    /**
     * @throws CourseNotEditable
     */
    public function assertOpenForEditing(): void
    {
        if ($this->isOpenForEditing()) {
            return;
        }

        throw match (true) {
            $this->status === CourseStatus::Archived => CourseNotEditable::archived(),
            $this->status === CourseStatus::Retired => CourseNotEditable::retired(),
            default => CourseNotEditable::inReview(),
        };
    }

    /**
     * Only a course that was never published can be deleted (IMP-07).
     */
    public function canBeDeleted(): bool
    {
        return ! $this->hasVersion
            && ! $this->reviewOpen
            && in_array($this->status, [CourseStatus::Draft, CourseStatus::Archived], true);
    }

    /**
     * @throws CourseNotDeletable
     */
    public function assertCanBeDeleted(): void
    {
        if ($this->canBeDeleted()) {
            return;
        }

        throw $this->hasVersion ? CourseNotDeletable::published() : CourseNotDeletable::inReview();
    }

    private function target(CourseMove $move): ?CourseStatus
    {
        $live = in_array($this->status, [CourseStatus::Published, CourseStatus::Suspended], true);
        $closing = $this->reviewOpen ? ($this->status === CourseStatus::Review ? CourseStatus::Draft : $this->status) : null;

        return match ($move) {
            CourseMove::Submit => match (true) {
                $this->reviewOpen => null,
                $this->status === CourseStatus::Draft => CourseStatus::Review,
                $live => $this->status,
                default => null,
            },
            CourseMove::Withdraw, CourseMove::SendBack => $closing,
            CourseMove::Publish => match ($this->status) {
                CourseStatus::Draft, CourseStatus::Review, CourseStatus::Published => CourseStatus::Published,
                CourseStatus::Suspended => CourseStatus::Suspended,
                default => null,
            },
            CourseMove::Suspend => $this->status === CourseStatus::Published ? CourseStatus::Suspended : null,
            CourseMove::Resume => $this->status === CourseStatus::Suspended ? CourseStatus::Published : null,
            CourseMove::Archive => ! $this->reviewOpen && ($live || $this->status === CourseStatus::Draft) ? CourseStatus::Archived : null,
            CourseMove::Restore => match (true) {
                $this->status !== CourseStatus::Archived => null,
                $this->hasVersion => CourseStatus::Suspended,
                default => CourseStatus::Draft,
            },
            CourseMove::Retire => $this->hasVersion && ! $this->reviewOpen && ($live || $this->status === CourseStatus::Archived)
                ? CourseStatus::Retired
                : null,
        };
    }
}

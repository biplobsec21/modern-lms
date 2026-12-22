<?php

declare(strict_types=1);

namespace App\Domain\Courses;

/**
 * The prerequisite links of one organization's courses, as plain ids
 * (CRS-02). Answers whether a proposed set of prerequisites for one course
 * would make a course require itself, directly or through others.
 */
final class PrerequisiteGraph
{
    /**
     * @param  array<int, list<int>>  $links  course id => ids of the courses it requires
     */
    public function __construct(private array $links) {}

    /**
     * @param  list<array{0: int, 1: int}>  $pairs  [course id, prerequisite id]
     */
    public static function fromPairs(array $pairs): self
    {
        $links = [];

        foreach ($pairs as [$course, $prerequisite]) {
            $links[$course][] = $prerequisite;
        }

        return new self($links);
    }

    /**
     * Whether giving the course exactly these prerequisites closes a loop.
     *
     * @param  list<int>  $prerequisites
     */
    public function wouldLoop(int $course, array $prerequisites): bool
    {
        $links = $this->links;
        $links[$course] = $prerequisites;

        // Walk from each prerequisite along "requires"; meeting the course
        // again means it would require itself.
        $pending = $prerequisites;
        $seen = [];

        while ($pending !== []) {
            $current = array_pop($pending);

            if ($current === $course) {
                return true;
            }

            if (isset($seen[$current])) {
                continue;
            }

            $seen[$current] = true;

            foreach ($links[$current] ?? [] as $next) {
                $pending[] = $next;
            }
        }

        return false;
    }
}

<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\CourseEventType;
use App\Enums\CourseMove;
use App\Models\Course;
use App\Models\CourseEvent;
use App\Models\CourseVersion;
use App\Models\Organization;
use App\Models\User;
use App\Support\Courses\CourseSnapshot;
use Illuminate\Support\Facades\Gate;

/**
 * Where a course stands in its life, for the course page (CRS-08, CRS-09,
 * CRS-15; openspec: course-lifecycle, course-versions). The moves listed
 * are those this viewer may make now; the page offers nothing else, and
 * each Action checks again.
 */
final class CourseLifecycleData
{
    public const string NEVER_PUBLISHED = 'never_published';

    public const string UNPUBLISHED_CHANGES = 'unpublished_changes';

    public const string UP_TO_DATE = 'up_to_date';

    /** Moves that need only the right to write the course; the rest need "publish courses". */
    private const array AUTHOR_MOVES = [CourseMove::Submit, CourseMove::Withdraw];

    /**
     * @return array{
     *     status: array{value: string, label: string},
     *     review: array{by: string|null, at: string, note: string|null}|null,
     *     openForEditing: bool,
     *     changes: string,
     *     moves: list<string>,
     *     versions: list<array{id: string, number: int, publishedBy: string, publishedAt: string, note: string|null, latest: bool}>,
     *     history: list<array{type: string, label: string, by: string, at: string, note: string|null, version: int|null, changed: list<string>}>|null
     * }
     */
    public static function for(Course $course, User $viewer, Organization $organization): array
    {
        $lifecycle = $course->lifecycle();
        $changes = self::changes($course);
        $mayAuthor = Gate::forUser($viewer)->allows('author', [$course, $organization]);
        $mayPublish = Gate::forUser($viewer)->allows('publish', [$course, $organization]);

        $moves = array_values(array_filter($lifecycle->moves(), function (CourseMove $move) use ($changes, $mayAuthor, $mayPublish): bool {
            // Nothing to submit or publish while the working copy equals the latest version.
            if (in_array($move, [CourseMove::Submit, CourseMove::Publish], true) && $changes === self::UP_TO_DATE) {
                return false;
            }

            return in_array($move, self::AUTHOR_MOVES, true) ? $mayAuthor : $mayPublish;
        }));

        return [
            'status' => self::status($course),
            'review' => $course->review_requested_at === null ? null : [
                'by' => $course->reviewRequester?->name,
                'at' => $course->review_requested_at->toIso8601String(),
                'note' => $course->review_note,
            ],
            'openForEditing' => $lifecycle->isOpenForEditing(),
            'changes' => $changes,
            'moves' => array_map(fn (CourseMove $move): string => $move->name, $moves),
            'versions' => array_values($course->versions()->with('publisher')->get()->map(fn (CourseVersion $version): array => [
                'id' => $version->public_id,
                'number' => $version->number,
                'publishedBy' => $version->publisher->name,
                'publishedAt' => $version->published_at->toIso8601String(),
                'note' => $version->note,
                'latest' => $version->id === $course->latest_version_id,
            ])->all()),
            'history' => $mayAuthor || $mayPublish ? self::history($course) : null,
        ];
    }

    /**
     * @return array{value: string, label: string}
     */
    public static function status(Course $course): array
    {
        return ['value' => $course->status->value, 'label' => (string) __($course->status->label())];
    }

    /**
     * Whether the working copy differs from the latest version in anything
     * a version holds.
     */
    private static function changes(Course $course): string
    {
        $latest = $course->latestVersion;

        return match (true) {
            $latest === null => self::NEVER_PUBLISHED,
            $latest->content_hash === CourseSnapshot::hash(CourseSnapshot::of($course)) => self::UP_TO_DATE,
            default => self::UNPUBLISHED_CHANGES,
        };
    }

    /**
     * @return list<array{type: string, label: string, by: string, at: string, note: string|null, version: int|null, changed: list<string>}>
     */
    private static function history(Course $course): array
    {
        return array_values($course->events()->with(['actor', 'version'])->get()->map(fn (CourseEvent $event): array => [
            'type' => $event->type->value,
            'label' => (string) __($event->type->label()),
            'by' => $event->actor->name,
            'at' => $event->created_at->toIso8601String(),
            'note' => $event->note,
            'version' => $event->version?->number,
            // Which parts of the details changed, for a details change.
            'changed' => array_map(
                fn (string $key): string => (string) __(CourseEventType::detailLabels()[$key] ?? $key),
                $event->changed ?? [],
            ),
        ])->all());
    }
}

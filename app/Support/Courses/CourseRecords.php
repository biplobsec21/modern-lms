<?php

declare(strict_types=1);

namespace App\Support\Courses;

use App\Actions\Courses\CourseData;
use App\Domain\Courses\CircularPrerequisites;
use App\Domain\Courses\CourseCodeTaken;
use App\Domain\Courses\CourseLimitExceeded;
use App\Domain\Courses\CourseRules;
use App\Domain\Courses\IneligibleCourseOwner;
use App\Domain\Courses\IneligibleInstructor;
use App\Domain\Courses\InvalidCourseReference;
use App\Domain\Courses\PrerequisiteGraph;
use App\Domain\Courses\UnknownCourseLanguage;
use App\Enums\MembershipStatus;
use App\Enums\Permission;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseInstructor;
use App\Models\CourseOutcome;
use App\Models\CoursePrerequisite;
use App\Models\CourseTag;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Tag;
use App\Models\User;
use App\Support\Access\MemberRoles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * The rules and writes shared by creating and editing a course (CRS-02):
 * a free code, a listed language, records of the same organization only,
 * eligible people, no circular prerequisites, and the lists a course
 * carries. Runs inside the calling Action's transaction, with the
 * organization selected; the Action records the audit entry.
 */
final class CourseRecords
{
    /** Snapshot keys whose values are lists of names: audited as added and removed. */
    public const array LISTS = ['tags', 'prerequisites', 'instructors'];

    /** Snapshot keys audited only as "changed", never with their text. */
    public const array LONG = ['description', 'outcomes'];

    public function __construct(private readonly MemberRoles $roles) {}

    /**
     * The course's own columns, after the checks.
     *
     * @return array{title: string, code: string, description: string|null, level: string|null, language: string, duration_minutes: int|null, course_category_id: int|null}
     *
     * @throws CourseCodeTaken
     * @throws UnknownCourseLanguage
     * @throws InvalidCourseReference
     * @throws CourseLimitExceeded
     */
    public function attributes(Organization $organization, CourseData $data, ?Course $current = null): array
    {
        CourseRules::assertWithinLimits(count($data->outcomes), count($data->tags), count($data->prerequisites), count($data->instructors ?? []));

        $code = Str::squish($data->code);

        $taken = Course::query()
            ->where('organization_id', $organization->id)
            ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])
            ->when($current !== null, fn ($query) => $query->whereKeyNot($current?->id))
            ->exists();

        if ($taken) {
            throw CourseCodeTaken::inOrganization();
        }

        if (! array_key_exists($data->language, (array) config('lms.course_languages'))) {
            throw UnknownCourseLanguage::make();
        }

        $description = $data->description === null ? '' : trim($data->description);
        $level = $data->level === null ? '' : Str::squish($data->level);

        return [
            'title' => Str::squish($data->title),
            'code' => $code,
            'description' => $description === '' ? null : $description,
            'level' => $level === '' ? null : $level,
            'language' => $data->language,
            'duration_minutes' => $data->durationMinutes,
            'course_category_id' => $this->category($organization, $data->category),
        ];
    }

    /**
     * The member to own the course: the one named, else the fallback.
     *
     * @throws IneligibleCourseOwner
     */
    public function owner(Organization $organization, ?string $publicId, User $fallback): User
    {
        $owner = $this->roles
            ->activeMembersHolding($organization, Permission::AuthorCourses, Permission::ManageCourses)
            ->first(fn (User $member): bool => $publicId === null ? $member->is($fallback) : $member->public_id === $publicId);

        return $owner ?? throw IneligibleCourseOwner::make();
    }

    /**
     * @param  list<array{id: string|null, statement: string}>  $outcomes
     *
     * @throws InvalidCourseReference
     */
    public function syncOutcomes(Course $course, array $outcomes): void
    {
        $existing = CourseOutcome::query()->where('course_id', $course->id)->get()->keyBy('public_id');
        $kept = [];

        foreach ($outcomes as $index => $outcome) {
            $row = $outcome['id'] === null ? new CourseOutcome(['course_id' => $course->id]) : $existing->get($outcome['id']);

            if ($row === null) {
                throw InvalidCourseReference::outcome();
            }

            $row->fill(['position' => $index + 1, 'statement' => Str::squish($outcome['statement'])])->save();
            $kept[] = $row->id;
        }

        CourseOutcome::query()->where('course_id', $course->id)->whereKeyNot($kept)->get()->each->delete();
    }

    /**
     * Link the course to exactly these tags, creating the ones the
     * organization does not have yet. Labels match ignoring case.
     *
     * @param  list<string>  $labels
     */
    public function syncTags(Course $course, array $labels): void
    {
        $wanted = [];

        foreach ($labels as $label) {
            $label = Str::squish($label);

            if ($label !== '') {
                $wanted[mb_strtolower($label)] ??= $label;
            }
        }

        $tags = $wanted === [] ? collect() : Tag::query()
            ->whereIn('name', array_values($wanted))
            ->get()
            ->keyBy(fn (Tag $tag): string => mb_strtolower($tag->name));

        $ids = [];

        foreach ($wanted as $key => $label) {
            $ids[] = ($tags->get($key) ?? Tag::query()->create(['name' => $label]))->id;
        }

        $this->syncLinks(CourseTag::class, $course, 'tag_id', $ids);
    }

    /**
     * @param  list<string>  $publicIds
     *
     * @throws InvalidCourseReference
     * @throws CircularPrerequisites
     */
    public function syncPrerequisites(Course $course, array $publicIds): void
    {
        $publicIds = array_values(array_unique($publicIds));
        $ids = $publicIds === [] ? [] : Course::query()->whereIn('public_id', $publicIds)->pluck('id')->all();

        if (count($ids) !== count($publicIds)) {
            throw InvalidCourseReference::prerequisite();
        }

        // Lock the organization's links, so two saves cannot each pass the
        // check and close a loop together.
        $pairs = CoursePrerequisite::query()
            ->lockForUpdate()
            ->get(['course_id', 'prerequisite_id'])
            ->map(fn (CoursePrerequisite $link): array => [$link->course_id, $link->prerequisite_id])
            ->all();

        if (PrerequisiteGraph::fromPairs(array_values($pairs))->wouldLoop($course->id, array_values($ids))) {
            throw CircularPrerequisites::make();
        }

        $this->syncLinks(CoursePrerequisite::class, $course, 'prerequisite_id', array_values($ids));
    }

    /**
     * @param  list<string>  $publicIds
     *
     * @throws IneligibleInstructor
     */
    public function syncInstructors(Organization $organization, Course $course, array $publicIds): void
    {
        $publicIds = array_values(array_unique($publicIds));
        $eligible = $this->roles->activeMembersHolding($organization, Permission::ViewCourses)->keyBy('public_id');
        $ids = [];

        foreach ($publicIds as $publicId) {
            $ids[] = $eligible->get($publicId)->id ?? throw IneligibleInstructor::make();
        }

        $this->syncLinks(CourseInstructor::class, $course, 'user_id', $ids);
    }

    /**
     * The given people who are active members of the organization now.
     * Ownership and instruction count for nobody else.
     *
     * @param  list<int>  $userIds
     * @return list<int>
     */
    public static function activeMemberIds(Organization $organization, array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return array_values(Membership::query()
            ->where('organization_id', $organization->id)
            ->whereIn('user_id', $userIds)
            ->where('status', MembershipStatus::Active->value)
            ->pluck('user_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /**
     * Everything of the course that an audit entry compares.
     *
     * @return array{title: string, course_code: string, level: string|null, language: string, duration_minutes: int|null, category: string|null, owner: string, description: string, outcomes: list<string>, tags: list<string>, prerequisites: list<string>, instructors: list<string>}
     */
    public static function snapshot(Course $course): array
    {
        $course->unsetRelations();

        return [
            'title' => $course->title,
            // "code" alone would be redacted as a secret; see AuditChanges::SAFE.
            'course_code' => $course->code,
            'level' => $course->level,
            'language' => $course->language,
            'duration_minutes' => $course->duration_minutes,
            'category' => $course->category?->name,
            'owner' => $course->owner->name,
            'description' => (string) $course->description,
            'outcomes' => array_values($course->outcomes->pluck('statement')->all()),
            'tags' => array_values($course->tags->pluck('name')->all()),
            'prerequisites' => array_values($course->prerequisites->pluck('code')->all()),
            'instructors' => array_values($course->instructors->pluck('name')->all()),
        ];
    }

    /**
     * Turn a lost race on the unique code index into the up-front error.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     *
     * @throws CourseCodeTaken
     */
    public static function translatingCodeRace(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException $exception) {
            if (str_contains($exception->getMessage(), 'courses_organization_id_code_unique')) {
                throw CourseCodeTaken::inOrganization();
            }

            throw $exception;
        }
    }

    /**
     * @throws InvalidCourseReference
     */
    private function category(Organization $organization, ?string $publicId): ?int
    {
        if ($publicId === null || $publicId === '') {
            return null;
        }

        $id = CourseCategory::query()
            ->where('organization_id', $organization->id)
            ->where('public_id', $publicId)
            ->value('id');

        return is_int($id) ? $id : throw InvalidCourseReference::category();
    }

    /**
     * Make the course's rows in a link table match the given ids.
     *
     * @param  class-string<CourseTag|CoursePrerequisite|CourseInstructor>  $link
     * @param  list<int>  $ids
     */
    private function syncLinks(string $link, Course $course, string $column, array $ids): void
    {
        $existing = $link::query()->where('course_id', $course->id)->get();

        foreach ($existing as $row) {
            if (! in_array($row->getAttribute($column), $ids, true)) {
                $row->delete();
            }
        }

        $held = $existing->map(fn ($row) => $row->getAttribute($column))->all();

        foreach ($ids as $id) {
            if (! in_array($id, $held, true)) {
                $link::query()->create(['course_id' => $course->id, $column => $id]);
            }
        }
    }
}

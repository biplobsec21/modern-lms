<?php

namespace App\Data;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseTag;
use App\Models\Organization;
use App\Models\Tag;
use App\Models\User;
use App\Support\Access\MemberRoles;

/**
 * What the course form offers (CRS-02), all from the current organization:
 * its categories, the members who may own or instruct, its other courses,
 * and the tags and levels its courses already use.
 */
final class CourseFormOptions
{
    /**
     * @return array{
     *     categories: list<array{id: string, name: string}>,
     *     owners: list<array{id: string, name: string}>,
     *     instructors: list<array{id: string, name: string}>,
     *     courses: list<array{id: string, code: string, title: string}>,
     *     tags: list<string>, levels: list<string>,
     *     languages: list<array{code: string, label: string}>, defaultLanguage: string
     * }
     */
    public static function for(Organization $organization, MemberRoles $roles, ?Course $editing = null): array
    {
        $languages = (array) config('lms.course_languages');
        $person = fn (User $user): array => CourseDetails::person($user);

        return [
            'categories' => self::categories(),
            'owners' => array_values($roles->activeMembersHolding($organization, Permission::AuthorCourses, Permission::ManageCourses)->map($person)->all()),
            'instructors' => array_values($roles->activeMembersHolding($organization, Permission::ViewCourses)->map($person)->all()),
            'courses' => CourseDetails::courses(Course::query()
                ->when($editing !== null, fn ($query) => $query->whereKeyNot($editing?->id))
                ->orderBy('code')
                ->get(['id', 'public_id', 'code', 'title'])),
            // Only tags a course uses: unused ones are not suggested.
            'tags' => array_values(Tag::query()
                ->whereIn('id', CourseTag::query()->select('tag_id'))
                ->orderBy('name')
                ->pluck('name')
                ->map(fn (mixed $name): string => (string) $name)
                ->all()),
            'levels' => array_values(Course::query()
                ->whereNotNull('level')
                ->distinct()
                ->orderBy('level')
                ->pluck('level')
                ->map(fn (mixed $level): string => (string) $level)
                ->all()),
            'languages' => array_map(
                fn (string $code): array => ['code' => $code, 'label' => (string) $languages[$code]],
                array_map(strval(...), array_keys($languages)),
            ),
            'defaultLanguage' => array_key_exists($organization->locale, $languages) ? $organization->locale : (string) array_key_first($languages),
        ];
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function categories(): array
    {
        return array_values(CourseCategory::query()
            ->orderBy('name')
            ->get()
            ->map(fn (CourseCategory $category): array => ['id' => $category->public_id, 'name' => $category->name])
            ->all());
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Courses;

use App\Domain\Courses\CategoryNameTaken;
use App\Models\CourseCategory;
use App\Models\Organization;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * The rule shared by creating and renaming a course category: a squished
 * name that is free in the organization, ignoring case.
 */
final class CategoryRecords
{
    /**
     * @throws CategoryNameTaken
     */
    public static function name(Organization $organization, string $name, ?CourseCategory $current = null): string
    {
        $name = Str::squish($name);

        $taken = CourseCategory::query()
            ->where('organization_id', $organization->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($current !== null, fn ($query) => $query->whereKeyNot($current?->id))
            ->exists();

        return $taken ? throw CategoryNameTaken::inOrganization() : $name;
    }

    /**
     * Turn a lost race on the unique name index into the up-front error.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     *
     * @throws CategoryNameTaken
     */
    public static function translatingNameRace(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException $exception) {
            if (str_contains($exception->getMessage(), 'course_categories_organization_id_name_unique')) {
                throw CategoryNameTaken::inOrganization();
            }

            throw $exception;
        }
    }
}

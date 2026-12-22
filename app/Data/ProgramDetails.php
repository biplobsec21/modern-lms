<?php

namespace App\Data;

use App\Enums\Permission;
use App\Enums\ProgramSequencing;
use App\Models\Course;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramCourse;
use App\Models\ProgramOutcome;
use App\Models\User;
use App\Support\Access\MemberRoles;
use App\Support\Courses\CourseRecords;

/**
 * Programs as their pages see them (CRS-03): list rows, one program with
 * its ordered courses, and what the program form offers. Everything comes
 * from the current organization; an owner who is no longer an active member
 * is not shown.
 */
final class ProgramDetails
{
    /**
     * @param  iterable<Program>  $programs  with owner loaded and course links counted
     * @return list<array{id: string, code: string, title: string, courses: int, owner: string|null, status: string}>
     */
    public static function list(iterable $programs, Organization $organization): array
    {
        $programs = [...$programs];
        $active = CourseRecords::activeMemberIds($organization, array_values(array_unique(array_map(fn (Program $program): int => $program->owner_id, $programs))));

        return array_values(array_map(fn (Program $program): array => [
            'id' => $program->public_id,
            'code' => $program->code,
            'title' => $program->title,
            'courses' => (int) $program->getAttribute('course_links_count'),
            'owner' => in_array($program->owner_id, $active, true) ? $program->owner->name : null,
            'status' => __($program->status->label()),
        ], $programs));
    }

    /**
     * @return array{
     *     id: string, code: string, title: string, description: string|null, status: string,
     *     sequencing: array{value: string, label: string}, electivesRequired: int,
     *     owner: array{id: string, name: string}|null,
     *     outcomes: list<array{id: string, statement: string}>,
     *     courses: list<array{id: string, code: string, title: string, required: bool}>
     * }
     */
    public static function from(Program $program, Organization $organization): array
    {
        $active = CourseRecords::activeMemberIds($organization, [$program->owner_id]);

        return [
            'id' => $program->public_id,
            'code' => $program->code,
            'title' => $program->title,
            'description' => $program->description,
            'status' => __($program->status->label()),
            'sequencing' => ['value' => $program->sequencing->value, 'label' => __($program->sequencing->label())],
            'electivesRequired' => $program->electives_required,
            'owner' => $active === [] ? null : CourseDetails::person($program->owner),
            'outcomes' => array_values($program->outcomes->map(fn (ProgramOutcome $outcome): array => ['id' => $outcome->public_id, 'statement' => $outcome->statement])->all()),
            'courses' => array_values($program->courseLinks()->with('course')->get()->map(fn (ProgramCourse $link): array => [
                'id' => $link->course->public_id,
                'code' => $link->course->code,
                'title' => $link->course->title,
                'required' => $link->required,
            ])->all()),
        ];
    }

    /**
     * @return array{
     *     owners: list<array{id: string, name: string}>,
     *     courses: list<array{id: string, code: string, title: string}>,
     *     sequencings: list<array{value: string, label: string}>
     * }
     */
    public static function formOptions(Organization $organization, MemberRoles $roles): array
    {
        return [
            'owners' => array_values($roles->activeMembersHolding($organization, Permission::ManagePrograms)->map(fn (User $user): array => CourseDetails::person($user))->all()),
            'courses' => CourseDetails::courses(Course::query()->orderBy('code')->get(['id', 'public_id', 'code', 'title'])),
            'sequencings' => array_map(
                fn (ProgramSequencing $sequencing): array => ['value' => $sequencing->value, 'label' => __($sequencing->label())],
                ProgramSequencing::cases(),
            ),
        ];
    }
}

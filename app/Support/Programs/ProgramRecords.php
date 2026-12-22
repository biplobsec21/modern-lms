<?php

declare(strict_types=1);

namespace App\Support\Programs;

use App\Actions\Programs\ProgramData;
use App\Domain\Programs\IneligibleProgramOwner;
use App\Domain\Programs\InvalidProgramComposition;
use App\Domain\Programs\InvalidProgramOutcome;
use App\Domain\Programs\ProgramCodeTaken;
use App\Domain\Programs\ProgramComposition;
use App\Enums\Permission;
use App\Enums\ProgramSequencing;
use App\Models\Course;
use App\Models\Organization;
use App\Models\Program;
use App\Models\ProgramCourse;
use App\Models\ProgramOutcome;
use App\Models\User;
use App\Support\Access\MemberRoles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * The rules and writes shared by creating and editing a program (CRS-03):
 * a free code, a valid composition, courses of the same organization only
 * and an eligible owner. Runs inside the calling Action's transaction, with
 * the organization selected; the Action records the audit entry.
 */
final class ProgramRecords
{
    /** Snapshot keys whose values are lists of course codes: audited as added and removed. */
    public const array LISTS = ['courses', 'required_courses'];

    /** Snapshot keys audited only as "changed", never with their text. */
    public const array LONG = ['description', 'outcomes', 'course_order'];

    public function __construct(private readonly MemberRoles $roles) {}

    /**
     * The program's own columns, after the checks.
     *
     * @return array{title: string, code: string, description: string|null, sequencing: ProgramSequencing, electives_required: int}
     *
     * @throws ProgramCodeTaken
     * @throws InvalidProgramComposition
     */
    public function attributes(Organization $organization, ProgramData $data, ?Program $current = null): array
    {
        ProgramComposition::assertValid($data->courses, $data->electivesRequired);

        $code = Str::squish($data->code);

        $taken = Program::query()
            ->where('organization_id', $organization->id)
            ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])
            ->when($current !== null, fn ($query) => $query->whereKeyNot($current?->id))
            ->exists();

        if ($taken) {
            throw ProgramCodeTaken::make();
        }

        $description = $data->description === null ? '' : trim($data->description);

        return [
            'title' => Str::squish($data->title),
            'code' => $code,
            'description' => $description === '' ? null : $description,
            'sequencing' => ProgramSequencing::from($data->sequencing),
            'electives_required' => $data->electivesRequired,
        ];
    }

    /**
     * The member to own the program: the one named, else the fallback.
     *
     * @throws IneligibleProgramOwner
     */
    public function owner(Organization $organization, ?string $publicId, User $fallback): User
    {
        $owner = $this->roles
            ->activeMembersHolding($organization, Permission::ManagePrograms)
            ->first(fn (User $member): bool => $publicId === null ? $member->is($fallback) : $member->public_id === $publicId);

        return $owner ?? throw IneligibleProgramOwner::make();
    }

    /**
     * @param  list<array{id: string|null, statement: string}>  $outcomes
     *
     * @throws InvalidProgramOutcome
     */
    public function syncOutcomes(Program $program, array $outcomes): void
    {
        $existing = ProgramOutcome::query()->where('program_id', $program->id)->get()->keyBy('public_id');
        $kept = [];

        foreach ($outcomes as $index => $outcome) {
            $row = $outcome['id'] === null ? new ProgramOutcome(['program_id' => $program->id]) : $existing->get($outcome['id']);

            if ($row === null) {
                throw InvalidProgramOutcome::make();
            }

            $row->fill(['position' => $index + 1, 'statement' => Str::squish($outcome['statement'])])->save();
            $kept[] = $row->id;
        }

        ProgramOutcome::query()->where('program_id', $program->id)->whereKeyNot($kept)->get()->each->delete();
    }

    /**
     * Make the program's courses exactly these, in this order.
     *
     * @param  list<array{id: string, required: bool}>  $courses
     *
     * @throws InvalidProgramComposition
     */
    public function syncCourses(Program $program, array $courses): void
    {
        $ids = Course::query()
            ->whereIn('public_id', array_map(fn (array $course): string => $course['id'], $courses))
            ->pluck('id', 'public_id');

        if ($ids->count() !== count($courses)) {
            throw InvalidProgramComposition::unknownCourse();
        }

        $existing = ProgramCourse::query()->where('program_id', $program->id)->get()->keyBy('course_id');
        $kept = [];

        foreach ($courses as $index => $course) {
            $courseId = (int) $ids[$course['id']];
            $row = $existing->get($courseId) ?? new ProgramCourse(['program_id' => $program->id, 'course_id' => $courseId]);

            $row->fill(['position' => $index + 1, 'required' => $course['required']])->save();
            $kept[] = $row->id;
        }

        ProgramCourse::query()->where('program_id', $program->id)->whereKeyNot($kept)->get()->each->delete();
    }

    /**
     * Everything of the program that an audit entry compares.
     *
     * @return array{title: string, program_code: string, sequencing: string, electives_required: int, owner: string, description: string, outcomes: list<string>, courses: list<string>, required_courses: list<string>, course_order: string}
     */
    public static function snapshot(Program $program): array
    {
        $program->unsetRelations();

        $links = $program->courseLinks()->with('course')->get();
        $codes = array_values($links->map(fn (ProgramCourse $link): string => $link->course->code)->all());

        return [
            'title' => $program->title,
            // "code" alone would be redacted as a secret; see AuditChanges::SAFE.
            'program_code' => $program->code,
            'sequencing' => $program->sequencing->value,
            'electives_required' => $program->electives_required,
            'owner' => $program->owner->name,
            'description' => (string) $program->description,
            'outcomes' => array_values($program->outcomes->pluck('statement')->all()),
            'courses' => $codes,
            'required_courses' => array_values($links->filter(fn (ProgramCourse $link): bool => $link->required)->map(fn (ProgramCourse $link): string => $link->course->code)->all()),
            'course_order' => implode(' ', $codes),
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
     * @throws ProgramCodeTaken
     */
    public static function translatingCodeRace(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException $exception) {
            if (str_contains($exception->getMessage(), 'programs_organization_id_code_unique')) {
                throw ProgramCodeTaken::make();
            }

            throw $exception;
        }
    }
}

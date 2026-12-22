import type { PaginationMeta } from '@/types/pagination';

/*
 * Prop shapes of the program pages (CRS-03; openspec: programs), as
 * `App\Data\ProgramDetails` sends them. Ids are public ids.
 */

export type Person = {
    id: string;
    name: string;
};

export type CourseRef = {
    id: string;
    code: string;
    title: string;
};

/** A row of the programs list. */
export type ProgramSummary = {
    id: string;
    code: string;
    title: string;
    /** Number of courses in the program. */
    courses: number;
    /** Null when the owner is no longer an active member. */
    owner: string | null;
    /** Translated status label. */
    status: string;
};

export type ProgramSequencingValue = 'any_order' | 'in_order';

export type ProgramOutcome = {
    id: string;
    statement: string;
};

/** A course of a program; `required` false means it is an elective. */
export type ProgramCourse = CourseRef & {
    required: boolean;
};

export type ProgramDetails = {
    id: string;
    code: string;
    title: string;
    description: string | null;
    /** Translated status label. */
    status: string;
    sequencing: { value: ProgramSequencingValue; label: string };
    /** How many of the electives a learner must complete. */
    electivesRequired: number;
    /** Null when the owner is no longer an active member. */
    owner: Person | null;
    outcomes: ProgramOutcome[];
    /** In program order. */
    courses: ProgramCourse[];
};

export type ProgramFormOptions = {
    /** Active members who can manage programs. */
    owners: Person[];
    /** Every course of the organization, by code. */
    courses: CourseRef[];
    sequencings: { value: string; label: string }[];
};

export type PaginatedPrograms = {
    data: ProgramSummary[];
    meta: PaginationMeta;
};

export type ProgramFilters = {
    search: string;
};

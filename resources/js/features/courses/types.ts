/*
 * Courses as the server sends them (openspec: programs-and-courses, CRS-01,
 * CRS-02). Every `id` is a public id. Titles, codes, names, levels, tags and
 * statements are organization content and shown as entered; `status` and
 * language labels arrive already translated.
 */

import type { CourseStatusRef, CourseStatusValue } from '@/types/course-status';
import type { LastChange } from '@/types/edit-lock';
import type { PaginationMeta } from '@/types/pagination';

/** An active member of the organization. */
export type Person = { id: string; name: string };

/** A course named in a list: a prerequisite, a program's course. */
export type CourseRef = { id: string; code: string; title: string };

export type CourseCategoryOption = { id: string; name: string };

export type CourseLanguage = { code: string; label: string };

/** A row of the course list (`App\Data\CourseSummary`). */
export type CourseSummary = {
    id: string;
    code: string;
    title: string;
    level: string | null;
    /** The language's label. */
    language: string;
    category: string | null;
    /** Null when the owner is no longer an active member. */
    owner: string | null;
    /** Translated status label. */
    status: string;
    statusValue: CourseStatusValue;
    /**
     * Whether a review is open: true for a course in review, and for a
     * published or suspended course whose changes are in review.
     */
    inReview: boolean;
};

/** A status the course list can be filtered by. */
export type CourseStatusOption = CourseStatusRef;

export type PaginatedCourses = {
    data: CourseSummary[];
    meta: PaginationMeta;
};

/** The filters the server applied to the course list. */
export type CourseFilters = {
    search: string;
    /** A category id, or '' for every category. */
    category: string;
    mine: boolean;
    /**
     * A status, or '' for the open courses: everything except archived and
     * retired.
     */
    status: string;
};

export type CourseOutcome = { id: string; statement: string };

/** A course on its own page and in its edit form (`App\Data\CourseDetails`). */
export type CourseDetails = {
    id: string;
    code: string;
    title: string;
    description: string | null;
    level: string | null;
    language: CourseLanguage;
    durationMinutes: number | null;
    /** Translated status label. */
    status: string;
    category: CourseCategoryOption | null;
    /** Null when the owner is no longer an active member. */
    owner: Person | null;
    /** In the order they are shown. */
    outcomes: CourseOutcome[];
    tags: string[];
    prerequisites: CourseRef[];
    /** Courses that name this one as a prerequisite. */
    requiredBy: CourseRef[];
    instructors: Person[];
    /** Programs this course is part of (`code` and `title` of the program). */
    programs: CourseRef[];
    /**
     * The change counter of the course's details, which the edit form sends
     * back as `lock_version` (openspec: edit-conflicts).
     */
    lockVersion: number;
    /** Who last changed the details and when; null when nobody has yet. */
    lastChange: LastChange | null;
};

/** What the course form offers (`App\Data\CourseFormOptions`). */
export type CourseFormOptions = {
    categories: CourseCategoryOption[];
    /** Members who may own a course. */
    owners: Person[];
    /** Members who may instruct a course. */
    instructors: Person[];
    /** The organization's other courses, for prerequisites. */
    courses: CourseRef[];
    /** Tags its courses already use, as suggestions. */
    tags: string[];
    /** Levels its courses already use, as suggestions. */
    levels: string[];
    languages: CourseLanguage[];
    /** Code of the language a new course starts with. */
    defaultLanguage: string;
};

/** What the signed-in user may do in the course form. */
export type CourseFormAbilities = {
    assignOwner: boolean;
    assignInstructors: boolean;
};

/** A category on the categories page, with its number of courses. */
export type CourseCategory = CourseCategoryOption & { courses: number };

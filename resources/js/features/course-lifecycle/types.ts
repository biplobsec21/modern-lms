/*
 * The life of a course as the server sends it (CRS-08, CRS-09, CRS-15;
 * openspec: course-lifecycle, course-versions). See
 * App\Data\CourseLifecycleData, App\Data\CourseVersionDetails and
 * App\Support\Courses\PublicationCheck. Names and notes are organization
 * content and shown as entered; every label and message arrives translated;
 * every time is an ISO 8601 string.
 */

import type { CourseStatusRef } from '@/types/course-status';

/** A step in the life of a course (`App\Enums\CourseMove` case names). */
export type CourseMoveName =
    | 'Submit'
    | 'Withdraw'
    | 'SendBack'
    | 'Publish'
    | 'Suspend'
    | 'Resume'
    | 'Archive'
    | 'Restore'
    | 'Retire';

/** How the working copy stands against the latest version. */
export type CourseChanges =
    | 'never_published'
    | 'unpublished_changes'
    | 'up_to_date';

/** An open review. `by` is null when that person's account is gone. */
export type CourseReview = {
    by: string | null;
    at: string;
    note: string | null;
};

/** A published version as the course page lists it. */
export type CourseVersionSummary = {
    id: string;
    number: number;
    publishedBy: string;
    publishedAt: string;
    note: string | null;
    latest: boolean;
};

/**
 * One row of the course's history: a step in its life (`type` is the value
 * of an `App\Enums\CourseMove`), or a change of its details
 * (`details_changed`).
 */
export type CourseHistoryEvent = {
    type: string;
    /** What the row is called, translated: "Published", "Details changed". */
    label: string;
    by: string;
    at: string;
    note: string | null;
    /** The version a publication made. */
    version: number | null;
    /**
     * For `details_changed`, the parts that changed, as translated labels
     * ("Owner", "Prerequisites"). Empty for every other type.
     */
    changed: string[];
};

export type CourseLifecycle = {
    status: CourseStatusRef;
    review: CourseReview | null;
    openForEditing: boolean;
    changes: CourseChanges;
    /** The moves this viewer may make now. Nothing else is offered. */
    moves: CourseMoveName[];
    /** Newest first. */
    versions: CourseVersionSummary[];
    /** Newest first. Null when this viewer may not see it. */
    history: CourseHistoryEvent[] | null;
};

export type PublicationFinding = { code: string; message: string };

/**
 * What stands between a course and publication. The page asks for it when
 * a publish or submit dialog opens; null means this viewer gets no report.
 */
export type PublicationReportData = {
    ready: boolean;
    blockers: PublicationFinding[];
    warnings: PublicationFinding[];
};

/** The course as the version pages name it. */
export type VersionCourse = { id: string; code: string; title: string };

/** The version a version page shows. */
export type CourseVersion = {
    id: string;
    number: number;
    latest: boolean;
    publishedBy: string;
    publishedAt: string;
    note: string | null;
};

/** A version's copy of the course details, as they were at publication. */
export type CourseVersionDetails = {
    title: string;
    code: string;
    description: string | null;
    level: string | null;
    /** The language's label. */
    language: string;
    durationMinutes: number | null;
    /** The category's name. */
    category: string | null;
    /** In the order they are shown. */
    outcomes: string[];
};

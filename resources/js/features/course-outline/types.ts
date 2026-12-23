/*
 * The shapes the server sends for a course's outline, its lessons and a
 * lesson's revisions (CRS-04 to CRS-06, CRS-15; openspec: course-outline,
 * lesson-revisions, edit-conflicts). See App\Data\CourseOutline,
 * App\Data\LessonDetails and App\Data\LessonRevisionDetails.
 */

import type {
    RichTextDocument,
    RichTextImages,
    RichTextIssue,
} from '@/components/rich-text/types';
import type { LastChange } from '@/types/edit-lock';

export type LessonTypeValue =
    | 'text'
    | 'video'
    | 'reading'
    | 'external_link'
    | 'live_session'
    | 'quiz'
    | 'assignment'
    | 'practical';

/** A lesson type with its translated label. */
export type LessonTypeRef = { value: LessonTypeValue; label: string };

/** A lesson type as the lesson form offers it. */
export type LessonTypeOption = LessonTypeRef & {
    /** Stands for an activity that a later feature sets up. */
    activity: boolean;
    /** Carries a web address (external link only). */
    hasLink: boolean;
};

/** A lesson as the outline lists it. */
export type OutlineLesson = {
    id: string;
    title: string;
    type: LessonTypeRef;
    estimatedMinutes: number | null;
};

/** A module as any outline lists it. */
export type OutlineModuleSummary = {
    id: string;
    title: string;
    summary: string | null;
    /** In order. */
    lessons: OutlineLesson[];
};

/** A module of the course as it is now. */
export type OutlineModule = OutlineModuleSummary & {
    /** The change counter the rename dialog sends back as `lock_version`. */
    lockVersion: number;
    /** When the module was last changed (ISO 8601). Nobody is named. */
    changedAt: string | null;
};

/** The outline of the course as it is now: the course page and the builder. */
export type CourseOutline = {
    /** In order. */
    modules: OutlineModule[];
    lessonCount: number;
    totalMinutes: number;
};

/**
 * An outline that is only read: the one a published version holds, whose
 * modules carry no change counter. A `CourseOutline` is one too.
 */
export type ReadOnlyOutline = Omit<CourseOutline, 'modules'> & {
    /** In order. */
    modules: OutlineModuleSummary[];
};

export type OutlineLimits = {
    modules: number;
    lessonsPerModule: number;
    objectives: number;
    objectiveLength: number;
};

/** The course as the outline pages name it. */
export type OutlineCourse = { id: string; code: string; title: string };

/**
 * What a lesson holds, as its own page, a published version and a revision
 * all show it.
 */
export type LessonContent = {
    id: string;
    title: string;
    type: LessonTypeRef;
    activity: boolean;
    /** "The quiz is not set up yet." for an activity lesson, else null. */
    notice: string | null;
    estimatedMinutes: number | null;
    objectives: string[];
    /** The rich-text body (CRS-21), or null when there is none. */
    body: RichTextDocument | null;
    /** The body's images by file id, for the files the viewer may see. */
    images: RichTextImages;
    /**
     * The accessibility report for the body (A11Y-09). Null when the viewer
     * may not edit the lesson; empty when it was checked and is fine.
     */
    issues: RichTextIssue[] | null;
    /** For staff only. */
    instructorGuidance: string | null;
    /** Set for an external link lesson only. */
    url: string | null;
    module: { id: string; title: string };
};

/** One saved state of a lesson, as the lists and the revision page name it. */
export type LessonRevisionSummary = {
    id: string;
    /** 1, 2, 3 and so on within the lesson. */
    number: number;
    /** Null for the state a lesson had before revisions were kept. */
    savedBy: string | null;
    /** ISO 8601. */
    savedAt: string;
    /** The number of the revision this one was restored from, if it was. */
    restoredFrom: number | null;
    /** Whether the lesson holds this revision now. */
    current: boolean;
};

/** A lesson as its own page and its form see it. */
export type LessonDetails = LessonContent & {
    /**
     * The change counter the edit form sends back as `lock_version`. It is
     * also the number of the lesson's current revision. On a revision page
     * it is the counter of the lesson as it is now.
     */
    lockVersion: number;
    /** Who last saved the lesson and when. */
    lastChange: LastChange | null;
    /**
     * Newest first. Null when the viewer may not see them, in the edit form
     * and on a revision page.
     */
    revisions: LessonRevisionSummary[] | null;
};

/**
 * What the lesson form's rich-text editor works with (CRS-06, CRS-21): the
 * languages a run of text can be marked as and the limits for images. See
 * App\Data\CourseOutline::editor().
 */
export type LessonEditorOptions = {
    languages: { code: string; label: string }[];
    image: {
        /** The largest file accepted, in bytes. */
        maxBytes: number;
        /** The largest width and height accepted, in pixels. */
        maxDimension: number;
        /** How many images one lesson body may hold. */
        maxCount: number;
        /** The media types accepted, e.g. "image/png". */
        types: string[];
        /** The accepted types in words, e.g. "PNG, JPEG, WebP". */
        typesLabel: string;
    };
};

/** What `PUT courses/{course}/outline` takes as `order`. */
export type OutlineOrder = { module: string; lessons: string[] }[];

/*
 * The shapes the server sends for a course's outline and its lessons
 * (CRS-04 to CRS-06; openspec: course-outline). See App\Data\CourseOutline
 * and App\Data\LessonDetails.
 */

import type {
    RichTextDocument,
    RichTextImages,
    RichTextIssue,
} from '@/components/rich-text/types';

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

export type OutlineModule = {
    id: string;
    title: string;
    summary: string | null;
    /** In order. */
    lessons: OutlineLesson[];
};

export type CourseOutline = {
    /** In order. */
    modules: OutlineModule[];
    lessonCount: number;
    totalMinutes: number;
};

export type OutlineLimits = {
    modules: number;
    lessonsPerModule: number;
    objectives: number;
    objectiveLength: number;
};

/** The course as the outline pages name it. */
export type OutlineCourse = { id: string; code: string; title: string };

/** A lesson as its own page and its form see it. */
export type LessonDetails = {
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

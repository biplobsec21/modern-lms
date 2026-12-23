/*
 * The shapes the server sends for a course's outline and its lessons
 * (CRS-04 to CRS-06; openspec: course-outline). See App\Data\CourseOutline
 * and App\Data\LessonDetails.
 */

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
    body: string | null;
    /** For staff only. */
    instructorGuidance: string | null;
    /** Set for an external link lesson only. */
    url: string | null;
    module: { id: string; title: string };
};

/** What `PUT courses/{course}/outline` takes as `order`. */
export type OutlineOrder = { module: string; lessons: string[] }[];

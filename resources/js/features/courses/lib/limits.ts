/**
 * The most entries a course may have, as `App\Domain\Courses\CourseRules`
 * sets them. Used to stop adding early and to word the hints; the server
 * checks every limit again.
 */
export const COURSE_LIMITS = {
    outcomes: 30,
    tags: 10,
    tagLength: 40,
    prerequisites: 20,
    instructors: 30,
} as const;

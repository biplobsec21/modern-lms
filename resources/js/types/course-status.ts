/*
 * Where a course is in its life (CRS-08), as `App\Enums\CourseStatus` names
 * it. Shared by the course list and the course lifecycle feature.
 */

export type CourseStatusValue =
    | 'draft'
    | 'review'
    | 'published'
    | 'suspended'
    | 'archived'
    | 'retired';

/** A status with its translated label. */
export type CourseStatusRef = { value: CourseStatusValue; label: string };

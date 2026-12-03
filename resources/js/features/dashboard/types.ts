/** Types for the dashboard blocks (openspec: compact-theme). */

export type EnrollmentStatus =
    | 'active'
    | 'pending'
    | 'waitlisted'
    | 'withdrawn';

export type Enrollment = {
    id: number;
    learner: string;
    course: string;
    batch: string;
    /** ISO 8601 date. */
    enrolledOn: string;
    status: EnrollmentStatus;
};

export type UpcomingSession = {
    id: number;
    title: string;
    batch: string;
    /** ISO 8601 local date-time. */
    startsAt: string;
    mode: 'in_person' | 'online';
    place: string;
};

export type DashboardFigures = {
    activeCourses: number;
    draftCourses: number;
    enrolledLearners: number;
    joinedThisMonth: number;
    sessionsThisWeek: number;
    sessionsNeedingAttendance: number;
    certificatesIssued: number;
    certificatesAwaitingApproval: number;
};

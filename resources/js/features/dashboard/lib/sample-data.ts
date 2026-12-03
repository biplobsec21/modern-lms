import type {
    DashboardFigures,
    Enrollment,
    UpcomingSession,
} from '@/features/dashboard/types';

/*
 * SAMPLE DATA for the reference dashboard (openspec: compact-theme). The
 * real queries arrive with courses, batches and sessions in later phases.
 * Names are organization content, so they are not passed through `t()`.
 */

export const sampleStats: DashboardFigures = {
    activeCourses: 12,
    draftCourses: 3,
    enrolledLearners: 348,
    joinedThisMonth: 42,
    sessionsThisWeek: 27,
    sessionsNeedingAttendance: 4,
    certificatesIssued: 96,
    certificatesAwaitingApproval: 7,
};

export const sampleEnrollments: Enrollment[] = [
    {
        id: 1,
        learner: 'Rahim Uddin',
        course: 'Electrical Installation Level 2',
        batch: 'EI-2026-04',
        enrolledOn: '2026-11-28',
        status: 'active',
    },
    {
        id: 2,
        learner: 'Nusrat Jahan',
        course: 'Caregiving Fundamentals',
        batch: 'CG-2026-07',
        enrolledOn: '2026-11-27',
        status: 'pending',
    },
    {
        id: 3,
        learner: 'Sohel Rana',
        course: 'Welding and Fabrication',
        batch: 'WF-2026-02',
        enrolledOn: '2026-11-26',
        status: 'waitlisted',
    },
    {
        id: 4,
        learner: 'Farzana Akter',
        course: 'Japanese Language N5',
        batch: 'JP-2026-09',
        enrolledOn: '2026-11-25',
        status: 'active',
    },
    {
        id: 5,
        learner: 'Imran Hossain',
        course: 'Pre-departure Orientation',
        batch: 'PD-2026-12',
        enrolledOn: '2026-11-24',
        status: 'withdrawn',
    },
];

export const sampleSessions: UpcomingSession[] = [
    {
        id: 1,
        title: 'Workshop safety and tools',
        batch: 'EI-2026-04',
        startsAt: '2026-12-04T09:00:00',
        mode: 'in_person',
        place: 'Workshop 2',
    },
    {
        id: 2,
        title: 'Hiragana reading practice',
        batch: 'JP-2026-09',
        startsAt: '2026-12-04T14:30:00',
        mode: 'online',
        place: 'Online classroom',
    },
    {
        id: 3,
        title: 'Patient handling assessment',
        batch: 'CG-2026-07',
        startsAt: '2026-12-05T10:00:00',
        mode: 'in_person',
        place: 'Skills lab',
    },
];

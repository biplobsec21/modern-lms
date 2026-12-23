import {
    Archive,
    ArchiveRestore,
    Ban,
    CornerUpLeft,
    Pause,
    Play,
    Send,
    Undo2,
    Upload,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { CourseMoveName } from '@/features/course-lifecycle/types';
import type { TranslationKey } from '@/lib/i18n';
import {
    archive,
    restore,
    resume,
    retire,
    suspend,
} from '@/routes/organization/courses';
import {
    destroy as withdrawReview,
    returnMethod as sendBack,
    store as submitForReview,
} from '@/routes/organization/courses/review';
import { store as publish } from '@/routes/organization/courses/versions';
import type { RouteFormDefinition } from '@/wayfinder';

/** The note or reason a move takes. The server sets the same limit. */
export const MOVE_NOTE_MAX_LENGTH = 500;

export type CourseMoveNote = {
    /** Whether the server refuses the move without it. */
    required: boolean;
    /** Says "(optional)" or "(required)" in words. */
    label: TranslationKey;
    hint: TranslationKey;
};

/**
 * What the shared move dialog needs to know about one move. Whether a move
 * is offered at all is never decided here: the server lists the moves.
 */
export type CourseMoveConfig = {
    /** The form the dialog submits, for an organization and a course. */
    form: (
        args: [organization: string, course: string],
    ) => RouteFormDefinition<'post'>;
    icon: LucideIcon;
    /** On the button that opens the dialog and on the one that confirms. */
    action: TranslationKey;
    title: TranslationKey;
    /** Takes `:title`, the course's title. */
    description: TranslationKey;
    /** Null for a move that is only confirmed. */
    note: CourseMoveNote | null;
    /** Whether the dialog shows the publication report (CRS-08). */
    report: boolean;
    /** A move that cannot be undone. */
    destructive: boolean;
};

const REASON: CourseMoveNote = {
    required: true,
    label: 'Reason (required)',
    hint: 'Shown in the course history. Up to 500 characters.',
};

export const COURSE_MOVES: Record<CourseMoveName, CourseMoveConfig> = {
    Publish: {
        form: (args) => publish.form(args),
        icon: Upload,
        action: 'Publish',
        title: 'Publish course',
        description:
            'Publishing saves :title as it is now as a new version. Earlier versions are kept.',
        note: {
            required: false,
            label: 'What changed (optional)',
            hint: 'Shown with the version and in the course history. Up to 500 characters.',
        },
        report: true,
        destructive: false,
    },
    Submit: {
        form: (args) => submitForReview.form(args),
        icon: Send,
        action: 'Submit for review',
        title: 'Submit course for review',
        description:
            'Someone who can publish courses will check :title. The course cannot be edited while it is in review.',
        note: {
            required: false,
            label: 'Note for the reviewer (optional)',
            hint: 'Shown with the review and in the course history. Up to 500 characters.',
        },
        report: true,
        destructive: false,
    },
    Withdraw: {
        form: (args) => withdrawReview.form(args),
        icon: Undo2,
        action: 'Withdraw review',
        title: 'Withdraw review',
        description:
            'Withdraw the review of :title? The course can be edited again.',
        note: null,
        report: false,
        destructive: false,
    },
    SendBack: {
        form: (args) => sendBack.form(args),
        icon: CornerUpLeft,
        action: 'Send back',
        title: 'Send course back',
        description:
            'Send :title back with a note on what needs to change. The course can be edited again.',
        note: {
            required: true,
            label: 'What needs to change (required)',
            hint: 'The authors see this in the course history. Up to 500 characters.',
        },
        report: false,
        destructive: false,
    },
    Resume: {
        form: (args) => resume.form(args),
        icon: Play,
        action: 'Resume',
        title: 'Resume course',
        description: 'Resume :title? The course becomes published again.',
        note: null,
        report: false,
        destructive: false,
    },
    Suspend: {
        form: (args) => suspend.form(args),
        icon: Pause,
        action: 'Suspend',
        title: 'Suspend course',
        description:
            'Suspending takes :title out of use until it is resumed. Its versions are kept and it can still be edited.',
        note: REASON,
        report: false,
        destructive: false,
    },
    Restore: {
        form: (args) => restore.form(args),
        icon: ArchiveRestore,
        action: 'Restore',
        title: 'Restore course',
        description:
            'Restore :title? A course that was published comes back suspended, so making it available again is a step of its own. A course that was never published comes back as a draft.',
        note: null,
        report: false,
        destructive: false,
    },
    Archive: {
        form: (args) => archive.form(args),
        icon: Archive,
        action: 'Archive',
        title: 'Archive course',
        description:
            'Archive :title? It leaves the list of open courses and cannot be edited until it is restored. Its versions are kept.',
        note: null,
        report: false,
        destructive: false,
    },
    Retire: {
        form: (args) => retire.form(args),
        icon: Ban,
        action: 'Retire',
        title: 'Retire course',
        description:
            'Retiring :title cannot be undone: the course can never be edited, published or restored again. Its versions are kept and can still be read.',
        note: REASON,
        report: false,
        destructive: true,
    },
};

/** The order the moves are offered in, the most likely next step first. */
const MOVE_ORDER: CourseMoveName[] = [
    'Publish',
    'Submit',
    'Withdraw',
    'SendBack',
    'Resume',
    'Suspend',
    'Restore',
    'Archive',
    'Retire',
];

/** The moves the server offers, in the order they are shown. */
export function orderedMoves(moves: CourseMoveName[]): CourseMoveName[] {
    return MOVE_ORDER.filter((move) => moves.includes(move));
}

import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { toOrder } from '@/features/course-outline/lib/outline-moves';
import type {
    CourseOutline,
    OutlineModule,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { update } from '@/routes/organization/courses/outline';

export type UseOutlineOrderOptions = {
    /** The course's public id. */
    courseId: string;
    /** The outline as the server holds it (the page prop). */
    outline: CourseOutline;
    /** Called when a save did not reach the server or was refused as invalid. */
    onSaveFailed?: () => void;
};

export type UseOutlineOrder = {
    /** The outline as shown: the server's, with the moves made since. */
    modules: OutlineModule[];
    /** Shows an order without saving it (while something is dragged). */
    preview: (modules: OutlineModule[]) => void;
    /** Shows an order and sends the whole of it to the server. */
    commit: (modules: OutlineModule[]) => void;
    /** Keeps what is shown while a drag is in progress. */
    startDrag: () => void;
    endDrag: () => void;
};

/**
 * The order of a course outline while it is being arranged (CRS-04).
 *
 * The outline is kept in state so a move shows at once, and every move
 * (drop, move button, "Move to module") is saved the same way: the whole
 * order in one `PUT`. The state follows the server's props again after each
 * answer, so an order the server refused (the outline changed meanwhile)
 * snaps back to what it holds.
 *
 * Only one save runs at a time. A move made while one is in flight is kept
 * and sent, as the newest whole order, when that save has finished.
 */
export function useOutlineOrder({
    courseId,
    outline,
    onSaveFailed,
}: UseOutlineOrderOptions): UseOutlineOrder {
    const organization = useOrganizationSlug();
    const [modules, setModules] = useState(outline.modules);
    // The props the state was last taken from; null takes them again.
    const [synced, setSynced] = useState<CourseOutline | null>(outline);
    // What is shown is newer than the props: a drag is in progress, or a
    // move is waiting for the save in flight.
    const [held, setHeld] = useState(false);
    const flight = useRef<{
        busy: boolean;
        waiting: OutlineModule[] | null;
        dragging: boolean;
    }>({ busy: false, waiting: null, dragging: false });

    if (!held && outline !== synced) {
        setSynced(outline);
        setModules(outline.modules);
    }

    const send = (next: OutlineModule[]) => {
        let result: 'answered' | 'cancelled' | 'failed' = 'failed';

        flight.current.busy = true;

        router.put(
            update.url([organization, courseId]),
            { order: toOrder(next) },
            {
                preserveScroll: true,
                // A refused stale order is an answer too: it comes back
                // with the server's outline and a message.
                onSuccess: () => {
                    result = 'answered';
                },
                onCancel: () => {
                    result = 'cancelled';
                },
                onFinish: () => {
                    const { waiting } = flight.current;

                    flight.current.busy = false;
                    flight.current.waiting = null;

                    // Another visit took this one's place (the user went
                    // on): a waiting order is dropped, not sent over it.
                    if (waiting !== null && result !== 'cancelled') {
                        send(waiting);

                        return;
                    }

                    // Take the server's outline again, whatever happened.
                    setHeld(flight.current.dragging);
                    setSynced(null);

                    if (result === 'failed') {
                        onSaveFailed?.();
                    }
                },
            },
        );
    };

    const commit = (next: OutlineModule[]) => {
        // What is shown is now newer than these props; the answer brings
        // new ones.
        setSynced(outline);
        setModules(next);

        if (flight.current.busy) {
            flight.current.waiting = next;
            setHeld(true);

            return;
        }

        send(next);
    };

    const startDrag = () => {
        flight.current.dragging = true;
        setHeld(true);
    };

    const endDrag = () => {
        flight.current.dragging = false;
        setHeld(flight.current.waiting !== null);
    };

    return { modules, preview: setModules, commit, startDrag, endDrag };
}

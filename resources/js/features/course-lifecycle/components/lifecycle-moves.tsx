import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { MoveDialog } from '@/features/course-lifecycle/components/move-dialog';
import { usePublicationReport } from '@/features/course-lifecycle/hooks/use-publication-report';
import {
    COURSE_MOVES,
    orderedMoves,
} from '@/features/course-lifecycle/lib/course-moves';
import type {
    CourseMoveName,
    PublicationReportData,
} from '@/features/course-lifecycle/types';
import { useTranslation } from '@/hooks/use-translation';

export type LifecycleMovesProps = {
    course: { id: string; title: string };
    /** The moves the server offers this viewer now. */
    moves: CourseMoveName[];
    /** The page's `publication` prop: undefined until it is asked for. */
    publication?: PublicationReportData | null;
    /**
     * Where focus goes when a dialog closes and the button that opened it
     * is no longer offered (after publishing, "Publish" is gone).
     */
    fallbackFocus: () => HTMLElement | null;
};

/**
 * One button for each move the server offers, the likeliest next step
 * first, and the dialog of the move that was chosen. Opening the publish or
 * submit dialog asks the server for a fresh publication report.
 */
export function LifecycleMoves({
    course,
    moves,
    publication,
    fallbackFocus,
}: LifecycleMovesProps) {
    const { t } = useTranslation();
    const report = usePublicationReport();
    // The move stays chosen after its dialog closes, so the text does not
    // change while the closing animation runs.
    const [move, setMove] = useState<CourseMoveName | null>(null);
    const [open, setOpen] = useState(false);
    const buttons = useRef<
        Partial<Record<CourseMoveName, HTMLButtonElement | null>>
    >({});
    const offered = orderedMoves(moves);

    const start = (name: CourseMoveName) => {
        setMove(name);
        setOpen(true);

        if (COURSE_MOVES[name].report) {
            report.load();
        }
    };

    return (
        <>
            {offered.length > 0 ? (
                <div className="flex flex-wrap gap-2">
                    {offered.map((name, index) => {
                        const config = COURSE_MOVES[name];
                        const Icon = config.icon;

                        return (
                            <Button
                                key={name}
                                ref={(node) => {
                                    buttons.current[name] = node;
                                }}
                                type="button"
                                variant={
                                    config.destructive
                                        ? 'destructive'
                                        : index === 0
                                          ? 'default'
                                          : 'outline'
                                }
                                data-test={`lifecycle-move-${name.toLowerCase()}`}
                                onClick={() => start(name)}
                            >
                                <Icon aria-hidden="true" />
                                {t(config.action)}
                            </Button>
                        );
                    })}
                </div>
            ) : null}

            {move !== null ? (
                <MoveDialog
                    course={course}
                    move={move}
                    open={open}
                    onOpenChange={setOpen}
                    returnFocusTo={() =>
                        buttons.current[move] ?? fallbackFocus()
                    }
                    publication={publication}
                    publicationLoading={report.loading}
                    onNotReady={report.load}
                />
            ) : null}
        </>
    );
}

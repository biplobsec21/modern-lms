import { move } from '@dnd-kit/helpers';
import { DragDropProvider } from '@dnd-kit/react';
import { isSortable } from '@dnd-kit/react/sortable';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { ModuleDeleteDialog } from '@/features/course-outline/components/module-delete-dialog';
import { ModuleDialog } from '@/features/course-outline/components/module-dialog';
import { OutlineLessonDeleteDialog } from '@/features/course-outline/components/outline-lesson-delete-dialog';
import { OutlineModuleBlock } from '@/features/course-outline/components/outline-module-block';
import { useDragAccessibility } from '@/features/course-outline/hooks/use-drag-accessibility';
import { useOutlineOrder } from '@/features/course-outline/hooks/use-outline-order';
import {
    lessonMovedMessage,
    moduleMovedMessage,
} from '@/features/course-outline/lib/outline-announcements';
import {
    controlAfterMove,
    controlName,
    focusControl,
} from '@/features/course-outline/lib/outline-controls';
import type {
    MoveDirection,
    OutlineRowActions,
} from '@/features/course-outline/lib/outline-controls';
import {
    findLesson,
    lessonsByModule,
    placeLesson,
    placeModule,
    sameOrder,
    withLessons,
} from '@/features/course-outline/lib/outline-moves';
import type {
    CourseOutline,
    OutlineCourse,
    OutlineLesson,
    OutlineLimits,
    OutlineModule,
} from '@/features/course-outline/types';
import { useTranslation } from '@/hooks/use-translation';

export type OutlineBuilderProps = {
    course: OutlineCourse;
    /** The outline as the server holds it. */
    outline: CourseOutline;
    limits: OutlineLimits;
};

type BuilderDialog = 'rename-module' | 'delete-module' | 'delete-lesson';

/**
 * The course builder (CRS-04, A11Y-05): the modules of a course and their
 * lessons, to be put in order.
 *
 * A module or a lesson can be dragged, and every such move can also be made
 * with a button (up, down, "Move to module"), which is the way without a
 * pointer. Whatever made the move, it goes one path: the new outline is
 * worked out, shown, announced in the live region, and its whole order is
 * saved (see `useOutlineOrder`). After a button move, focus stays on the
 * row that moved.
 */
export function OutlineBuilder({
    course,
    outline,
    limits,
}: OutlineBuilderProps) {
    const { t, locale } = useTranslation();
    const plugins = useDragAccessibility();
    const [announcement, setAnnouncement] = useState('');
    const { modules, preview, commit, startDrag, endDrag } = useOutlineOrder({
        courseId: course.id,
        outline,
        onSaveFailed: () =>
            toast.error(
                t(
                    'The order could not be saved. The outline shows the saved order.',
                ),
            ),
    });

    // The module or lesson stays selected after its dialog closes, so the
    // text does not change while the closing animation runs.
    const [dialog, setDialog] = useState<BuilderDialog | null>(null);
    const [module, setModule] = useState<OutlineModule | null>(null);
    const [lesson, setLesson] = useState<OutlineLesson | null>(null);

    // The rename dialog gets the module as the outline has it now: after a
    // refused save that is the latest, with the change counter and the time
    // its conflict notice shows (openspec: edit-conflicts).
    const moduleNow =
        module === null
            ? null
            : (modules.find((item) => item.id === module.id) ?? module);

    // The outline when the drag started, and as the drag has it now.
    const drag = useRef<{
        start: OutlineModule[];
        draft: OutlineModule[];
    } | null>(null);

    // A row is drawn again in its new place (a lesson that changes module
    // is a new element), so the control to focus is looked up by name once
    // React has rendered the move.
    const focusAfterRender = useRef<string | null>(null);

    useEffect(() => {
        if (focusAfterRender.current === null) {
            return;
        }

        focusControl(focusAfterRender.current);
        focusAfterRender.current = null;
    });

    /** The one path of every move: show it, announce it, save it. */
    const apply = (next: OutlineModule[], message: string) => {
        setAnnouncement(message);
        commit(next);
    };

    const moveModule = (moduleId: string, direction: MoveDirection) => {
        const from = modules.findIndex((item) => item.id === moduleId);
        const to = direction === 'up' ? from - 1 : from + 1;

        if (from === -1 || to < 0 || to >= modules.length) {
            return;
        }

        const next = placeModule(modules, moduleId, to);

        focusAfterRender.current = controlName(
            moduleId,
            controlAfterMove(direction, to, next.length),
        );
        apply(next, moduleMovedMessage(next, moduleId, t, locale));
    };

    const moveLesson = (lessonId: string, direction: MoveDirection) => {
        const place = findLesson(modules, lessonId);

        if (place === null) {
            return;
        }

        const total = place.module.lessons.length;
        const to = direction === 'up' ? place.index - 1 : place.index + 1;

        if (to < 0 || to >= total) {
            return;
        }

        const next = placeLesson(modules, lessonId, place.module.id, to);

        focusAfterRender.current = controlName(
            lessonId,
            controlAfterMove(direction, to, total),
        );
        apply(next, lessonMovedMessage(next, lessonId, t, locale));
    };

    const moveLessonTo = (lessonId: string, moduleId: string) => {
        const target = modules.find((item) => item.id === moduleId);

        if (!target) {
            return;
        }

        const next = placeLesson(
            modules,
            lessonId,
            moduleId,
            target.lessons.length,
        );

        if (next === modules) {
            return;
        }

        focusAfterRender.current = controlName(lessonId, 'to-module');
        apply(next, lessonMovedMessage(next, lessonId, t, locale));
    };

    const dialogProps = (name: BuilderDialog) => ({
        open: dialog === name,
        onOpenChange: (isOpen: boolean) => setDialog(isOpen ? name : null),
    });

    const actions: OutlineRowActions = {
        controlName,
        moveModule,
        moveLesson,
        moveLessonTo,
        renameModule: (item) => {
            setModule(item);
            setDialog('rename-module');
        },
        deleteModule: (item) => {
            setModule(item);
            setDialog('delete-module');
        },
        deleteLesson: (item) => {
            setLesson(item);
            setDialog('delete-lesson');
        },
    };

    return (
        <div className="grid max-w-4xl gap-4">
            {modules.length === 0 ? (
                <div className="grid gap-1 rounded-xl border border-dashed bg-card p-card text-sm">
                    <p className="font-medium">{t('No modules yet.')}</p>
                    <p className="text-muted-foreground">
                        {t('Add a module to start the outline.')}
                    </p>
                </div>
            ) : (
                <DragDropProvider
                    plugins={plugins}
                    onDragStart={() => {
                        drag.current = { start: modules, draft: modules };
                        startDrag();
                    }}
                    onDragOver={(event) => {
                        const state = drag.current;
                        const { source, target } = event.operation;

                        // Modules are put in order by dnd-kit while they
                        // are dragged, and placed when they are dropped.
                        if (!state || !target || source?.type !== 'lesson') {
                            return;
                        }

                        // Over the frame of its own module: leave the
                        // lesson where it is.
                        if (
                            target.type === 'module' &&
                            findLesson(state.draft, String(source.id))?.module
                                .id === target.id
                        ) {
                            return;
                        }

                        const lessons = lessonsByModule(state.draft);
                        const moved = move(lessons, event);

                        if (moved !== lessons) {
                            state.draft = withLessons(state.draft, moved);
                            preview(state.draft);
                        }
                    }}
                    onDragEnd={(event) => {
                        const state = drag.current;
                        const { source } = event.operation;

                        drag.current = null;
                        endDrag();

                        if (!state || !source) {
                            return;
                        }

                        const id = String(source.id);
                        const isModule = source.type === 'module';
                        // A module goes where dnd-kit has it; a lesson is
                        // already where the drag put it.
                        const next =
                            isModule && isSortable(source)
                                ? placeModule(state.start, id, source.index)
                                : state.draft;

                        // A lesson dragged into another module is a new
                        // element there: a keyboard drag would leave focus
                        // nowhere, so it goes back to the grip.
                        if (!document.activeElement?.closest('main')) {
                            focusAfterRender.current = controlName(
                                id,
                                'handle',
                            );
                        }

                        if (event.canceled || sameOrder(next, state.start)) {
                            preview(state.start);

                            return;
                        }

                        apply(
                            next,
                            isModule
                                ? moduleMovedMessage(next, id, t, locale)
                                : lessonMovedMessage(next, id, t, locale),
                        );
                    }}
                >
                    <ol className="grid gap-4" data-test="outline-modules">
                        {modules.map((item, index) => (
                            <OutlineModuleBlock
                                key={item.id}
                                courseId={course.id}
                                module={item}
                                index={index}
                                total={modules.length}
                                otherModules={modules.filter(
                                    (other) => other.id !== item.id,
                                )}
                                lessonLimit={limits.lessonsPerModule}
                                actions={actions}
                            />
                        ))}
                    </ol>
                </DragDropProvider>
            )}

            <p role="status" className="sr-only" data-test="outline-status">
                {announcement}
            </p>

            <ModuleDialog
                courseId={course.id}
                module={moduleNow}
                {...dialogProps('rename-module')}
                returnFocusTo={() =>
                    module
                        ? document.querySelector<HTMLElement>(
                              `[data-rename-module="${CSS.escape(module.id)}"]`,
                          )
                        : null
                }
            />
            <ModuleDeleteDialog
                courseId={course.id}
                module={module}
                {...dialogProps('delete-module')}
            />
            <OutlineLessonDeleteDialog
                courseId={course.id}
                lesson={lesson}
                {...dialogProps('delete-lesson')}
            />
        </div>
    );
}

import { useSortable } from '@dnd-kit/react/sortable';
import { ArrowDown, ArrowUp, Pencil, Trash2 } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { TextLink } from '@/components/common/text-link';
import { DragHandle } from '@/features/course-outline/components/drag-handle';
import { LessonTypeBadge } from '@/features/course-outline/components/lesson-type-badge';
import { OutlineLessonMoveMenu } from '@/features/course-outline/components/outline-lesson-move-menu';
import { formatDuration } from '@/lib/duration';
import type { OutlineRowActions } from '@/features/course-outline/lib/outline-controls';
import type {
    OutlineLesson,
    OutlineModule,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { edit, show } from '@/routes/organization/courses/lessons';

export type OutlineLessonRowProps = {
    /** The course's public id. */
    courseId: string;
    /** Public id of the module the lesson is in. */
    moduleId: string;
    lesson: OutlineLesson;
    /** Position in the module, from 0. */
    index: number;
    /** Number of lessons in the module. */
    total: number;
    /** The course's other modules; empty when it has one module. */
    otherModules: OutlineModule[];
    lessonLimit: number;
    actions: OutlineRowActions;
};

/**
 * One lesson in the course builder (CRS-04): it can be dragged by its grip
 * within its module or into another one, and every such move also has a
 * button: up, down and "Move to module".
 */
export function OutlineLessonRow({
    courseId,
    moduleId,
    lesson,
    index,
    total,
    otherModules,
    lessonLimit,
    actions,
}: OutlineLessonRowProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const { ref, handleRef, isDragSource } = useSortable({
        id: lesson.id,
        index,
        group: moduleId,
        type: 'lesson',
        accept: 'lesson',
        data: { title: lesson.title },
    });
    const { title } = lesson;

    return (
        <li
            ref={ref}
            data-test="outline-lesson"
            className={cn(
                'flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg border bg-card px-1.5 py-1',
                isDragSource && 'opacity-60',
            )}
        >
            <DragHandle
                control={actions.controlName(lesson.id, 'handle')}
                ref={handleRef}
                label={t('Drag to move :title', { title })}
            />

            <div className="flex min-w-0 flex-1 basis-44 flex-wrap items-center gap-x-2 gap-y-0.5 text-sm">
                <LessonTypeBadge type={lesson.type} />
                <TextLink
                    href={show([organization, courseId, lesson.id])}
                    className="inline-flex min-h-6 min-w-0 items-center font-medium break-words"
                >
                    {title}
                </TextLink>
                {lesson.estimatedMinutes !== null ? (
                    <span className="tabular text-xs text-muted-foreground">
                        {formatDuration(lesson.estimatedMinutes, t, locale)}
                    </span>
                ) : null}
            </div>

            <div className="ms-auto flex items-center gap-0.5">
                <IconButton
                    type="button"
                    data-control={actions.controlName(lesson.id, 'up')}
                    icon={ArrowUp}
                    label={t('Move :title up', { title })}
                    disabled={index === 0}
                    data-test="lesson-move-up"
                    onClick={() => actions.moveLesson(lesson.id, 'up')}
                />
                <IconButton
                    type="button"
                    data-control={actions.controlName(lesson.id, 'down')}
                    icon={ArrowDown}
                    label={t('Move :title down', { title })}
                    disabled={index === total - 1}
                    data-test="lesson-move-down"
                    onClick={() => actions.moveLesson(lesson.id, 'down')}
                />
                {otherModules.length > 0 ? (
                    <OutlineLessonMoveMenu
                        control={actions.controlName(lesson.id, 'to-module')}
                        lesson={lesson}
                        modules={otherModules}
                        lessonLimit={lessonLimit}
                        onMove={(target) =>
                            actions.moveLessonTo(lesson.id, target)
                        }
                    />
                ) : null}
                <IconButton
                    href={edit([organization, courseId, lesson.id])}
                    icon={Pencil}
                    label={t('Edit :name', { name: title })}
                    data-test="lesson-edit"
                />
                <IconButton
                    type="button"
                    icon={Trash2}
                    label={t('Delete :title', { title })}
                    data-test="lesson-delete"
                    onClick={() => actions.deleteLesson(lesson)}
                />
            </div>
        </li>
    );
}

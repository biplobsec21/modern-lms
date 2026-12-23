import { CollisionPriority } from '@dnd-kit/abstract';
import { useSortable } from '@dnd-kit/react/sortable';
import { Link } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Pencil, Plus, Trash2 } from 'lucide-react';
import { useId } from 'react';
import { IconButton } from '@/components/common/icon-button';
import { Button } from '@/components/ui/button';
import { DragHandle } from '@/features/course-outline/components/drag-handle';
import { OutlineLessonRow } from '@/features/course-outline/components/outline-lesson-row';
import type { OutlineRowActions } from '@/features/course-outline/lib/outline-controls';
import type { OutlineModule } from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { create } from '@/routes/organization/courses/lessons';

export type OutlineModuleBlockProps = {
    /** The course's public id. */
    courseId: string;
    module: OutlineModule;
    /** Position in the course, from 0. */
    index: number;
    /** Number of modules in the course. */
    total: number;
    /** The course's other modules, for "Move to module". */
    otherModules: OutlineModule[];
    /** Most lessons a module can have. */
    lessonLimit: number;
    actions: OutlineRowActions;
};

/**
 * One module in the course builder (CRS-04) with its lessons. The module is
 * dragged by its grip among the modules. The whole block takes a dropped
 * lesson, so a lesson can be dragged into a module that has none.
 */
export function OutlineModuleBlock({
    courseId,
    module,
    index,
    total,
    otherModules,
    lessonLimit,
    actions,
}: OutlineModuleBlockProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const { ref, handleRef, isDragSource } = useSortable({
        id: module.id,
        index,
        type: 'module',
        accept: ['lesson', 'module'],
        // A lesson under the pointer wins over the module around it.
        collisionPriority: CollisionPriority.Low,
        data: { title: module.title },
    });
    const { title } = module;
    const full = module.lessons.length >= lessonLimit;
    const limitId = useId();

    return (
        <li
            ref={ref}
            data-test="outline-module"
            className={cn(
                'rounded-xl border bg-card',
                isDragSource && 'opacity-60',
            )}
        >
            <div className="flex flex-wrap items-start gap-x-2 gap-y-1 p-card">
                <DragHandle
                    control={actions.controlName(module.id, 'handle')}
                    ref={handleRef}
                    label={t('Drag to move :title', { title })}
                />

                <div className="grid min-w-0 flex-1 basis-40 gap-0.5 pt-1">
                    <h2 className="text-base leading-snug font-semibold break-words">
                        {title}
                    </h2>
                    {module.summary ? (
                        <p className="text-sm break-words whitespace-pre-line text-muted-foreground">
                            {module.summary}
                        </p>
                    ) : null}
                </div>

                <div className="ms-auto flex items-center gap-0.5">
                    <IconButton
                        type="button"
                        data-control={actions.controlName(module.id, 'up')}
                        icon={ArrowUp}
                        label={t('Move :title up', { title })}
                        disabled={index === 0}
                        data-test="module-move-up"
                        onClick={() => actions.moveModule(module.id, 'up')}
                    />
                    <IconButton
                        type="button"
                        data-control={actions.controlName(module.id, 'down')}
                        icon={ArrowDown}
                        label={t('Move :title down', { title })}
                        disabled={index === total - 1}
                        data-test="module-move-down"
                        onClick={() => actions.moveModule(module.id, 'down')}
                    />
                    <IconButton
                        type="button"
                        icon={Pencil}
                        label={t('Rename :title', { title })}
                        data-test="module-rename"
                        data-rename-module={module.id}
                        onClick={() => actions.renameModule(module)}
                    />
                    <IconButton
                        type="button"
                        icon={Trash2}
                        label={t('Delete :title', { title })}
                        data-test="module-delete"
                        onClick={() => actions.deleteModule(module)}
                    />
                </div>
            </div>

            <div className="grid gap-3 border-t p-card">
                {module.lessons.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No lessons yet.')}
                    </p>
                ) : (
                    <ol className="grid gap-1.5">
                        {module.lessons.map((lesson, position) => (
                            <OutlineLessonRow
                                key={lesson.id}
                                courseId={courseId}
                                moduleId={module.id}
                                lesson={lesson}
                                index={position}
                                total={module.lessons.length}
                                otherModules={otherModules}
                                lessonLimit={lessonLimit}
                                actions={actions}
                            />
                        ))}
                    </ol>
                )}

                <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                    {full ? (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled
                            aria-describedby={limitId}
                        >
                            <Plus aria-hidden="true" />
                            {t('Add lesson')}
                        </Button>
                    ) : (
                        <Button asChild variant="outline" size="sm">
                            <Link
                                href={create([
                                    organization,
                                    courseId,
                                    module.id,
                                ])}
                                aria-label={t('Add lesson to :module', {
                                    module: title,
                                })}
                                data-test="add-lesson"
                            >
                                <Plus aria-hidden="true" />
                                {t('Add lesson')}
                            </Link>
                        </Button>
                    )}
                    {full ? (
                        <p
                            id={limitId}
                            className="text-xs text-muted-foreground"
                        >
                            {t('A module can have at most :max lessons.', {
                                max: new Intl.NumberFormat(locale).format(
                                    lessonLimit,
                                ),
                            })}
                        </p>
                    ) : null}
                </div>
            </div>
        </li>
    );
}

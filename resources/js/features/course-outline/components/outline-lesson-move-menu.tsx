import { FolderInput } from 'lucide-react';
import { useRef } from 'react';
import { IconButton } from '@/components/common/icon-button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type {
    OutlineLesson,
    OutlineModule,
} from '@/features/course-outline/types';
import { useTranslation } from '@/hooks/use-translation';

export type OutlineLessonMoveMenuProps = {
    /** `data-control` value of the menu button: the builder puts focus back on it. */
    control: string;
    lesson: Pick<OutlineLesson, 'title'>;
    /** The other modules of the course, in order. */
    modules: OutlineModule[];
    /** Most lessons a module can have; a full module cannot be chosen. */
    lessonLimit: number;
    onMove: (moduleId: string) => void;
};

/**
 * "Move to module": a menu of the course's other modules. The chosen one
 * gets the lesson at its end. This is the way to move a lesson between
 * modules without dragging.
 */
export function OutlineLessonMoveMenu({
    control,
    lesson,
    modules,
    lessonLimit,
    onMove,
}: OutlineLessonMoveMenuProps) {
    const { t } = useTranslation();
    // The row is drawn again inside the chosen module, with a new menu
    // button. The builder focuses that one; the menu must not send focus to
    // the button it was opened from.
    const moved = useRef(false);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <IconButton
                    type="button"
                    data-control={control}
                    icon={FolderInput}
                    label={t('Move :title to another module', {
                        title: lesson.title,
                    })}
                    data-test="lesson-move-to-module"
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="max-w-[min(20rem,calc(100vw-2rem))]"
                onCloseAutoFocus={(event) => {
                    if (moved.current) {
                        event.preventDefault();
                        moved.current = false;
                    }
                }}
            >
                <DropdownMenuLabel>{t('Move to module')}</DropdownMenuLabel>
                {modules.map((module) => (
                    <DropdownMenuItem
                        key={module.id}
                        disabled={module.lessons.length >= lessonLimit}
                        data-test="lesson-move-target"
                        onSelect={() => {
                            moved.current = true;
                            onMove(module.id);
                        }}
                    >
                        <span className="min-w-0 break-words">
                            {module.title}
                        </span>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

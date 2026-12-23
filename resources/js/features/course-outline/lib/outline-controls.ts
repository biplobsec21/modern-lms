import type {
    OutlineLesson,
    OutlineModule,
} from '@/features/course-outline/types';

export type MoveDirection = 'up' | 'down';

/** A move control of a row; focus returns to it after the move. */
export type MoveControl = MoveDirection | 'to-module' | 'handle';

/**
 * The `data-control` value of a row's move control, by which the builder
 * finds it again after the move. (Not a DOM id: the menu button of "Move
 * to module" already has one, which its menu is named by.)
 */
export function controlName(itemId: string, control: MoveControl): string {
    return `${itemId}-${control}`;
}

/** Puts focus on the control of that name, if it is on the page. */
export function focusControl(name: string): void {
    document
        .querySelector<HTMLElement>(`[data-control="${CSS.escape(name)}"]`)
        ?.focus();
}

/** What the rows of the course builder ask of it. */
export type OutlineRowActions = {
    /** The `data-control` value of a row's move control. */
    controlName: (itemId: string, control: MoveControl) => string;
    moveModule: (moduleId: string, direction: MoveDirection) => void;
    moveLesson: (lessonId: string, direction: MoveDirection) => void;
    /** Puts the lesson at the end of another module. */
    moveLessonTo: (lessonId: string, moduleId: string) => void;
    renameModule: (module: OutlineModule) => void;
    deleteModule: (module: OutlineModule) => void;
    deleteLesson: (lesson: OutlineLesson) => void;
};

/**
 * The control to focus after a row moved one place: the one that was
 * pressed, or the opposite one when the row reached an end of its list and
 * the pressed one is now disabled.
 */
export function controlAfterMove(
    direction: MoveDirection,
    position: number,
    total: number,
): MoveDirection {
    const atEnd = position === 0 || position === total - 1;
    const opposite = direction === 'up' ? 'down' : 'up';

    return atEnd ? opposite : direction;
}

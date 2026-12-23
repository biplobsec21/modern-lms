import type {
    OutlineLesson,
    OutlineModule,
    OutlineOrder,
} from '@/features/course-outline/types';

/*
 * Pure moves on a course outline (CRS-04). Dragging, the move buttons and
 * "Move to module" all end in one of these, so every way of moving gives the
 * same result. Nothing here changes its arguments.
 */

/** Where a lesson is in the outline. */
export type LessonPlace = {
    module: OutlineModule;
    lesson: OutlineLesson;
    /** Position of the lesson in its module, from 0. */
    index: number;
};

/** The whole outline as `PUT courses/{course}/outline` takes it. */
export function toOrder(modules: OutlineModule[]): OutlineOrder {
    return modules.map((module) => ({
        module: module.id,
        lessons: module.lessons.map((lesson) => lesson.id),
    }));
}

/** Whether two outlines hold the same modules and lessons in the same order. */
export function sameOrder(a: OutlineModule[], b: OutlineModule[]): boolean {
    return JSON.stringify(toOrder(a)) === JSON.stringify(toOrder(b));
}

export function findLesson(
    modules: OutlineModule[],
    lessonId: string,
): LessonPlace | null {
    for (const module of modules) {
        const index = module.lessons.findIndex(
            (lesson) => lesson.id === lessonId,
        );

        if (index !== -1) {
            return { module, lesson: module.lessons[index], index };
        }
    }

    return null;
}

/** The outline with a module moved to position `to` (from 0). */
export function placeModule(
    modules: OutlineModule[],
    moduleId: string,
    to: number,
): OutlineModule[] {
    const from = modules.findIndex((module) => module.id === moduleId);

    if (from === -1 || to < 0 || to >= modules.length || from === to) {
        return modules;
    }

    const next = [...modules];
    next.splice(to, 0, ...next.splice(from, 1));

    return next;
}

/**
 * The outline with a lesson taken out of its module and put at position
 * `to` (from 0) of the module `moduleId`, which may be the one it is in.
 */
export function placeLesson(
    modules: OutlineModule[],
    lessonId: string,
    moduleId: string,
    to: number,
): OutlineModule[] {
    const place = findLesson(modules, lessonId);

    if (
        place === null ||
        !modules.some((module) => module.id === moduleId) ||
        (place.module.id === moduleId && place.index === to)
    ) {
        return modules;
    }

    return modules.map((module) => {
        const lessons = module.lessons.filter(
            (lesson) => lesson.id !== lessonId,
        );

        if (module.id === moduleId) {
            lessons.splice(
                Math.max(0, Math.min(to, lessons.length)),
                0,
                place.lesson,
            );
        }

        return lessons.length === module.lessons.length &&
            module.id !== moduleId
            ? module
            : { ...module, lessons };
    });
}

/** Each module's lessons by module id: the shape dnd-kit's `move` works on. */
export function lessonsByModule(
    modules: OutlineModule[],
): Record<string, OutlineLesson[]> {
    return Object.fromEntries(
        modules.map((module) => [module.id, module.lessons]),
    );
}

/** The modules, in their order, holding the lessons of `lessons`. */
export function withLessons(
    modules: OutlineModule[],
    lessons: Record<string, OutlineLesson[]>,
): OutlineModule[] {
    return modules.map((module) =>
        lessons[module.id] === module.lessons
            ? module
            : { ...module, lessons: lessons[module.id] ?? module.lessons },
    );
}

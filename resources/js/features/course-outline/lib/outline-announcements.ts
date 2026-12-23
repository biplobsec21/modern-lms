import { findLesson } from '@/features/course-outline/lib/outline-moves';
import type { OutlineModule } from '@/features/course-outline/types';
import type { Translate } from '@/lib/i18n';

/*
 * What the builder's live region says after a move (A11Y-05): where the
 * module or lesson is now, read from the outline after the move.
 */

/** "Module Basics moved to position 1 of 3." */
export function moduleMovedMessage(
    modules: OutlineModule[],
    moduleId: string,
    t: Translate,
    locale: string,
): string {
    const number = new Intl.NumberFormat(locale);
    const index = modules.findIndex((module) => module.id === moduleId);

    if (index === -1) {
        return '';
    }

    return t('Module :title moved to position :position of :total.', {
        title: modules[index].title,
        position: number.format(index + 1),
        total: number.format(modules.length),
    });
}

/** "Lesson Welcome moved to position 2 of 4 in Basics." */
export function lessonMovedMessage(
    modules: OutlineModule[],
    lessonId: string,
    t: Translate,
    locale: string,
): string {
    const number = new Intl.NumberFormat(locale);
    const place = findLesson(modules, lessonId);

    if (place === null) {
        return '';
    }

    return t(
        'Lesson :title moved to position :position of :total in :module.',
        {
            title: place.lesson.title,
            position: number.format(place.index + 1),
            total: number.format(place.module.lessons.length),
            module: place.module.title,
        },
    );
}

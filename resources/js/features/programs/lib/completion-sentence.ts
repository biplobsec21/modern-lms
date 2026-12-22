import type { ProgramCourse } from '@/features/programs/types';
import type { Translate } from '@/lib/i18n';

/**
 * What a learner must complete, in one sentence, from the program's courses
 * and the number of electives it asks for (CRS-03). Numbers are written in
 * the reader's locale.
 */
export function completionSentence(
    t: Translate,
    locale: string,
    courses: Pick<ProgramCourse, 'required'>[],
    electivesRequired: number,
): string {
    if (electivesRequired <= 0) {
        return t('Complete every required course.');
    }

    const number = new Intl.NumberFormat(locale);
    const electives = courses.filter((course) => !course.required).length;
    const replacements = {
        count: number.format(electivesRequired),
        total: number.format(electives),
    };

    return electives === courses.length
        ? t('Complete :count of the :total electives.', replacements)
        : t(
              'Complete every required course and :count of the :total electives.',
              replacements,
          );
}

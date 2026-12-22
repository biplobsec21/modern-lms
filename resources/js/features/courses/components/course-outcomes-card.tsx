import { SectionCard } from '@/components/data/section-card';
import type { CourseOutcome } from '@/features/courses/types';
import { useTranslation } from '@/hooks/use-translation';

export type CourseOutcomesCardProps = {
    /** In the order they are shown. */
    outcomes: CourseOutcome[];
};

/** A course's learning outcomes as a numbered list. */
export function CourseOutcomesCard({ outcomes }: CourseOutcomesCardProps) {
    const { t } = useTranslation();

    return (
        <SectionCard
            title={t('Outcomes')}
            description={t(
                'What a learner can do after completing the course.',
            )}
        >
            {outcomes.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('No outcomes yet.')}
                </p>
            ) : (
                <ol className="grid list-decimal gap-1.5 ps-5 text-sm marker:text-muted-foreground">
                    {outcomes.map((outcome) => (
                        <li key={outcome.id} data-test="course-outcome">
                            {outcome.statement}
                        </li>
                    ))}
                </ol>
            )}
        </SectionCard>
    );
}

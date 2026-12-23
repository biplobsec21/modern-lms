import { SectionCard } from '@/components/data/section-card';
import { useTranslation } from '@/hooks/use-translation';

export type LessonObjectivesCardProps = {
    /** In the order they are shown. */
    objectives: string[];
};

/** A lesson's learning objectives as a numbered list (CRS-06). */
export function LessonObjectivesCard({
    objectives,
}: LessonObjectivesCardProps) {
    const { t } = useTranslation();

    return (
        <SectionCard
            title={t('Learning objectives')}
            description={t('What a learner can do after this lesson.')}
        >
            {objectives.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('No objectives yet.')}
                </p>
            ) : (
                <ol className="grid list-decimal gap-1.5 ps-5 text-sm marker:text-muted-foreground">
                    {objectives.map((objective, index) => (
                        // Objectives are plain strings and may repeat.
                        <li key={index} data-test="lesson-objective">
                            {objective}
                        </li>
                    ))}
                </ol>
            )}
        </SectionCard>
    );
}

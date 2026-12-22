import { SectionCard } from '@/components/data/section-card';
import type { ProgramOutcome } from '@/features/programs/types';
import { useTranslation } from '@/hooks/use-translation';

export type ProgramOutcomesCardProps = {
    /** In the order they were written. */
    outcomes: ProgramOutcome[];
};

/** A program's learning outcomes as a numbered list. */
export function ProgramOutcomesCard({ outcomes }: ProgramOutcomesCardProps) {
    const { t } = useTranslation();

    return (
        <SectionCard title={t('Outcomes')}>
            {outcomes.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('No outcomes yet.')}
                </p>
            ) : (
                <ol className="grid list-decimal gap-1.5 ps-5 text-sm">
                    {outcomes.map((outcome) => (
                        <li key={outcome.id} className="break-words">
                            {outcome.statement}
                        </li>
                    ))}
                </ol>
            )}
        </SectionCard>
    );
}

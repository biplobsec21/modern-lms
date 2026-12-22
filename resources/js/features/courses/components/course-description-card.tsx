import { SectionCard } from '@/components/data/section-card';
import { useTranslation } from '@/hooks/use-translation';

export type CourseDescriptionCardProps = {
    description: string | null;
};

/** A course's description, with its line breaks kept. */
export function CourseDescriptionCard({
    description,
}: CourseDescriptionCardProps) {
    const { t } = useTranslation();

    return (
        <SectionCard title={t('Description')}>
            {description ? (
                <p className="text-sm break-words whitespace-pre-line">
                    {description}
                </p>
            ) : (
                <p className="text-sm text-muted-foreground">
                    {t('No description.')}
                </p>
            )}
        </SectionCard>
    );
}

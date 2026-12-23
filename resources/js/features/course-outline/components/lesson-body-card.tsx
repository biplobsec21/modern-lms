import { SectionCard } from '@/components/data/section-card';
import { useTranslation } from '@/hooks/use-translation';

export type LessonBodyCardProps = {
    body: string | null;
};

/** A lesson's body as plain text, with its line breaks kept. */
export function LessonBodyCard({ body }: LessonBodyCardProps) {
    const { t } = useTranslation();

    return (
        <SectionCard title={t('Content')}>
            {body ? (
                <p
                    className="text-sm break-words whitespace-pre-line"
                    data-test="lesson-body"
                >
                    {body}
                </p>
            ) : (
                <p className="text-sm text-muted-foreground">
                    {t('No content yet.')}
                </p>
            )}
        </SectionCard>
    );
}

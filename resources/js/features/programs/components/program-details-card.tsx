import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import { completionSentence } from '@/features/programs/lib/completion-sentence';
import type { ProgramDetails } from '@/features/programs/types';
import { useTranslation } from '@/hooks/use-translation';

export type ProgramDetailsCardProps = {
    program: ProgramDetails;
};

/**
 * A program's owner, how its courses are taken, what completing it takes
 * and its description. The description is organization content and keeps
 * its line breaks.
 */
export function ProgramDetailsCard({ program }: ProgramDetailsCardProps) {
    const { t, locale } = useTranslation();

    return (
        <SectionCard title={t('Details')}>
            <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                <DetailItem label={t('Owner')}>
                    {program.owner?.name ?? (
                        <span className="text-muted-foreground">
                            {t('No current owner')}
                        </span>
                    )}
                </DetailItem>
                <DetailItem label={t('How it is taken')}>
                    {program.sequencing.label}
                </DetailItem>
                <div className="sm:col-span-2">
                    <DetailItem label={t('To complete the program')}>
                        <span data-test="program-completion">
                            {completionSentence(
                                t,
                                locale,
                                program.courses,
                                program.electivesRequired,
                            )}
                        </span>
                    </DetailItem>
                </div>
                <div className="sm:col-span-2">
                    <DetailItem label={t('Description')}>
                        {program.description ? (
                            <span className="whitespace-pre-line">
                                {program.description}
                            </span>
                        ) : (
                            <span className="text-muted-foreground">
                                {t('No description.')}
                            </span>
                        )}
                    </DetailItem>
                </div>
            </dl>
        </SectionCard>
    );
}

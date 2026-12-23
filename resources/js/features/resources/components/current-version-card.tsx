import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import { VersionContent } from '@/features/resources/components/version-content';
import { currentVersion } from '@/features/resources/lib/current-version';
import type { ResourceDetails } from '@/features/resources/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type CurrentVersionCardProps = {
    resource: ResourceDetails;
    /** One of the people who may change it: told why a file was refused. */
    canChange: boolean;
    canSupersede: boolean;
};

/**
 * What the resource offers now (RES-05): the file to download, the link to
 * open, or the ISBN or catalog number of a catalog reference, with the
 * rights note beside it (RES-10). Only what a person wrote about the
 * rights is shown; without a note the card says that none was given and
 * nothing more.
 */
export function CurrentVersionCard({
    resource,
    canChange,
    canSupersede,
}: CurrentVersionCardProps) {
    const { t, locale } = useTranslation();
    const { day } = useDateFormat();
    const version = currentVersion(resource.versions);

    return (
        <SectionCard title={t('Current version')}>
            <div
                className="grid gap-x-6 gap-y-4 md:grid-cols-2"
                data-test="current-version"
            >
                {version ? (
                    <div className="grid content-start gap-3">
                        {resource.kind === 'reference' ? (
                            <div className="grid gap-0.5">
                                <p className="text-xs text-muted-foreground">
                                    {t('ISBN or catalog number')}
                                </p>
                                <p
                                    className="tabular text-lg font-semibold break-all"
                                    data-test="resource-catalog-number"
                                >
                                    {version.identifier ?? t('Not provided')}
                                </p>
                            </div>
                        ) : (
                            // A polite live region: the page looks again
                            // while a file is being checked, and the
                            // outcome is announced.
                            <div role="status">
                                <VersionContent
                                    version={version}
                                    canChange={canChange}
                                    supersedeHint={canSupersede}
                                />
                            </div>
                        )}

                        <dl className="grid grid-cols-2 gap-x-6 gap-y-3">
                            <DetailItem label={t('Version')}>
                                <span className="tabular">
                                    {new Intl.NumberFormat(locale).format(
                                        version.number,
                                    )}
                                </span>
                            </DetailItem>
                            {version.label ? (
                                <DetailItem label={t('Version label')}>
                                    {version.label}
                                </DetailItem>
                            ) : null}
                            {version.publishedOn ? (
                                <DetailItem label={t('Publication date')}>
                                    {day(version.publishedOn)}
                                </DetailItem>
                            ) : null}
                            {version.identifier &&
                            resource.kind !== 'reference' ? (
                                <DetailItem label={t('ISBN or catalog number')}>
                                    <span className="tabular break-all">
                                        {version.identifier}
                                    </span>
                                </DetailItem>
                            ) : null}
                        </dl>
                    </div>
                ) : null}

                <dl
                    className="grid content-start md:border-s md:ps-6"
                    data-test="rights-note"
                >
                    <DetailItem label={t('Rights')}>
                        {resource.rightsNote ? (
                            <span className="whitespace-pre-line">
                                {resource.rightsNote}
                            </span>
                        ) : (
                            <span className="text-muted-foreground">
                                {t('No rights note was given.')}
                            </span>
                        )}
                    </DetailItem>
                </dl>
            </div>
        </SectionCard>
    );
}

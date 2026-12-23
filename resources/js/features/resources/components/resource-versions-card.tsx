import { SectionCard } from '@/components/data/section-card';
import { Badge } from '@/components/ui/badge';
import { VersionContent } from '@/features/resources/components/version-content';
import type { ResourceKind, ResourceVersion } from '@/features/resources/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type ResourceVersionsCardProps = {
    kind: ResourceKind;
    /** Newest first. */
    versions: ResourceVersion[];
    /** One of the people who may change it: told why a file was refused. */
    canChange: boolean;
};

/**
 * Every version of a resource (RES-05), newest first: which one is
 * current, its label, publication date and ISBN or catalog number, what
 * changed, who added it and when, and its file or address. An earlier
 * file stays downloadable while it is clean.
 */
export function ResourceVersionsCard({
    kind,
    versions,
    canChange,
}: ResourceVersionsCardProps) {
    const { t, locale } = useTranslation();
    const { dateTime, day } = useDateFormat();
    const number = new Intl.NumberFormat(locale);

    const added = (version: ResourceVersion): string | null => {
        if (version.addedAt === null) {
            return version.addedBy;
        }

        return version.addedBy === null
            ? dateTime(version.addedAt)
            : t(':date by :name', {
                  date: dateTime(version.addedAt),
                  name: version.addedBy,
              });
    };

    return (
        <SectionCard
            title={t('Versions')}
            description={t(
                'Superseding keeps every earlier version of the resource.',
            )}
        >
            <ol className="grid gap-3 text-sm" data-test="resource-versions">
                {versions.map((version) => (
                    <li
                        key={version.number}
                        data-test="version-row"
                        data-current={version.current ? 'true' : 'false'}
                        className="grid gap-1 border-t pt-3 first:border-t-0 first:pt-0"
                    >
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="font-medium">
                                {t('Version :number', {
                                    number: number.format(version.number),
                                })}
                            </span>
                            {version.current ? (
                                <Badge>{t('Current')}</Badge>
                            ) : (
                                <Badge variant="secondary">
                                    {t('Superseded')}
                                </Badge>
                            )}
                            {version.label ? (
                                <span className="break-words">
                                    {version.label}
                                </span>
                            ) : null}
                        </div>

                        {version.publishedOn || version.identifier ? (
                            <dl className="flex flex-wrap gap-x-4 gap-y-0.5 text-xs text-muted-foreground">
                                {version.publishedOn ? (
                                    <div className="flex gap-1">
                                        <dt>{t('Publication date')}</dt>
                                        <dd className="text-foreground">
                                            {day(version.publishedOn)}
                                        </dd>
                                    </div>
                                ) : null}
                                {version.identifier ? (
                                    <div className="flex min-w-0 gap-1">
                                        <dt className="shrink-0">
                                            {t('ISBN or catalog number')}
                                        </dt>
                                        <dd className="tabular break-all text-foreground">
                                            {version.identifier}
                                        </dd>
                                    </div>
                                ) : null}
                            </dl>
                        ) : null}

                        {version.note ? (
                            <p className="break-words whitespace-pre-line">
                                {version.note}
                            </p>
                        ) : null}

                        {kind !== 'reference' ? (
                            <VersionContent
                                version={version}
                                canChange={canChange}
                            />
                        ) : null}

                        {added(version) ? (
                            <p className="text-xs text-muted-foreground">
                                {added(version)}
                            </p>
                        ) : null}
                    </li>
                ))}
            </ol>
        </SectionCard>
    );
}

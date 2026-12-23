import { TextLink } from '@/components/common/text-link';
import { SectionCard } from '@/components/data/section-card';
import { Badge } from '@/components/ui/badge';
import type { CourseVersionSummary } from '@/features/course-lifecycle/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/courses/versions';

export type CourseVersionsCardProps = {
    /** The course's public id. */
    courseId: string;
    /** Newest first. */
    versions: CourseVersionSummary[];
};

/**
 * The published versions of a course (CRS-09), newest first: number, who
 * published it, when and with what note. Each links to the version as it
 * was at publication.
 */
export function CourseVersionsCard({
    courseId,
    versions,
}: CourseVersionsCardProps) {
    const { t, locale } = useTranslation();
    const { dateTime } = useDateFormat();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale);

    return (
        <SectionCard
            title={t('Versions')}
            description={t(
                'Each publication keeps a copy of the course as it was.',
            )}
        >
            <div data-test="course-versions">
                {versions.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('Not published yet.')}
                    </p>
                ) : (
                    <ul className="grid gap-3 text-sm">
                        {versions.map((version) => (
                            <li
                                key={version.id}
                                data-test="course-version"
                                className="grid gap-0.5 border-t pt-3 first:border-t-0 first:pt-0"
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <TextLink
                                        href={show([
                                            organization,
                                            courseId,
                                            version.id,
                                        ])}
                                        data-test="course-version-link"
                                        className="inline-flex min-h-6 items-center font-medium"
                                    >
                                        {t('Version :number', {
                                            number: number.format(
                                                version.number,
                                            ),
                                        })}
                                    </TextLink>
                                    {version.latest ? (
                                        <Badge variant="secondary">
                                            {t('Latest')}
                                        </Badge>
                                    ) : null}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {t(':date by :name', {
                                        date: dateTime(version.publishedAt),
                                        name: version.publishedBy,
                                    })}
                                </p>
                                {version.note ? (
                                    <p className="break-words whitespace-pre-line">
                                        {version.note}
                                    </p>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </SectionCard>
    );
}

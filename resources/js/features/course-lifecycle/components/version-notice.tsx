import { History } from 'lucide-react';
import { TextLink } from '@/components/common/text-link';
import { Alert, AlertDescription } from '@/components/ui/alert';
import type { CourseVersion } from '@/features/course-lifecycle/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/courses';

export type VersionNoticeProps = {
    /** The course's public id. */
    courseId: string;
    version: CourseVersion;
};

/**
 * Says at the top of a version page that this is a published copy and not
 * the course as it is now (CRS-09): which version, published when and by
 * whom, whether a newer one exists, and the way back to the course. It is
 * part of the page, not an alert, so it is a note.
 */
export function VersionNotice({ courseId, version }: VersionNoticeProps) {
    const { t, locale } = useTranslation();
    const { dateTime } = useDateFormat();
    const organization = useOrganizationSlug();

    return (
        <Alert
            role="note"
            className="border-info/40 bg-info-soft text-info"
            data-test="version-notice"
            data-latest={version.latest ? 'true' : 'false'}
        >
            <History aria-hidden="true" />
            <AlertDescription className="text-info">
                <p>
                    {t(
                        'You are reading version :number, published on :date by :name.',
                        {
                            number: new Intl.NumberFormat(locale).format(
                                version.number,
                            ),
                            date: dateTime(version.publishedAt),
                            name: version.publishedBy,
                        },
                    )}
                </p>
                <p>
                    {version.latest
                        ? t('This is the latest version.')
                        : t('A newer version exists.')}{' '}
                    {t('It cannot be changed.')}
                </p>
                <TextLink
                    href={show([organization, courseId])}
                    className="inline-flex min-h-6 items-center font-medium text-info"
                    data-test="version-course-link"
                >
                    {t('Go to the course as it is now')}
                </TextLink>
            </AlertDescription>
        </Alert>
    );
}

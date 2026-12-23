import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { VersionDetailsCard } from '@/features/course-lifecycle/components/version-details-card';
import { VersionNotice } from '@/features/course-lifecycle/components/version-notice';
import type {
    CourseVersion,
    CourseVersionDetails,
    VersionCourse,
} from '@/features/course-lifecycle/types';
import { OutlineCard } from '@/features/course-outline/components/outline-card';
import type { ReadOnlyOutline } from '@/features/course-outline/types';
import { CourseDescriptionCard } from '@/features/courses/components/course-description-card';
import { CourseOutcomesCard } from '@/features/courses/components/course-outcomes-card';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show as showCourse } from '@/routes/organization/courses';
import { show } from '@/routes/organization/courses/versions';
import { show as showLesson } from '@/routes/organization/courses/versions/lessons';

/*
 * One published version of a course (openspec: course-versions, "Reading
 * versions"; CRS-09): its details, outcomes and outline as they were at
 * publication. Read-only: a version never changes, so the page has no
 * control to change anything. `course` is the course as it is named now;
 * `details` is the copy the version holds. A lesson's id in `outline` is
 * the id of the version's copy of that lesson.
 */

type Props = {
    course: VersionCourse;
    version: CourseVersion;
    details: CourseVersionDetails;
    outline: ReadOnlyOutline;
};

export default function CourseVersionsShow({
    course,
    version,
    details,
    outline,
}: Props) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const versionLabel = t('Version :number', {
        number: new Intl.NumberFormat(locale).format(version.number),
    });

    return (
        <>
            <Head
                title={`${versionLabel} - ${details.code} ${details.title}`}
            />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={
                        <span className="inline-flex flex-wrap items-center gap-2">
                            <span className="tabular font-medium text-muted-foreground">
                                {details.code}
                            </span>
                            {details.title}
                            <Badge
                                variant="secondary"
                                data-test="version-badge"
                            >
                                {versionLabel}
                            </Badge>
                        </span>
                    }
                    actions={
                        <Button variant="outline" asChild>
                            <Link
                                href={showCourse([organization, course.id])}
                                data-test="back-to-course"
                            >
                                <ArrowLeft
                                    aria-hidden="true"
                                    className="rtl:rotate-180"
                                />
                                {t('Back to course')}
                            </Link>
                        </Button>
                    }
                />

                <div className="grid max-w-4xl gap-4">
                    <VersionNotice courseId={course.id} version={version} />

                    <VersionDetailsCard details={details} note={version.note} />
                    <CourseDescriptionCard description={details.description} />
                    <CourseOutcomesCard
                        // A version holds the statements only, in order.
                        outcomes={details.outcomes.map((statement, order) => ({
                            id: String(order),
                            statement,
                        }))}
                    />

                    <OutlineCard
                        courseId={course.id}
                        outline={outline}
                        canEdit={false}
                        lessonHref={(lesson) =>
                            showLesson([
                                organization,
                                course.id,
                                version.id,
                                lesson.id,
                            ])
                        }
                    />
                </div>
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CourseVersionsShow.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    course?: { id: string; title: string };
    version?: { id: string; number: number };
}) => {
    const organization = props.currentOrganization?.slug;
    const { course, version } = props;

    return {
        breadcrumbs: [
            {
                title: translate(props.translations, 'Courses'),
                href: organization ? index(organization) : '/',
            },
            ...(organization && course
                ? [
                      {
                          title: course.title,
                          href: showCourse([organization, course.id]),
                      },
                      ...(version
                          ? [
                                {
                                    title: translate(
                                        props.translations,
                                        'Version :number',
                                        { number: version.number },
                                    ),
                                    href: show([
                                        organization,
                                        course.id,
                                        version.id,
                                    ]),
                                },
                            ]
                          : []),
                  ]
                : []),
        ],
    };
};

import { Head, Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { CourseHistoryCard } from '@/features/course-lifecycle/components/course-history-card';
import { CourseStatusBadge } from '@/features/course-lifecycle/components/course-status-badge';
import { CourseVersionsCard } from '@/features/course-lifecycle/components/course-versions-card';
import { LifecycleCard } from '@/features/course-lifecycle/components/lifecycle-card';
import type {
    CourseLifecycle,
    PublicationReportData,
} from '@/features/course-lifecycle/types';
import { OutlineCard } from '@/features/course-outline/components/outline-card';
import type { CourseOutline } from '@/features/course-outline/types';
import { CourseDescriptionCard } from '@/features/courses/components/course-description-card';
import { CourseDetailsCard } from '@/features/courses/components/course-details-card';
import { CourseLinksCard } from '@/features/courses/components/course-links-card';
import { CourseOutcomesCard } from '@/features/courses/components/course-outcomes-card';
import { DeleteCourseButton } from '@/features/courses/components/delete-course-button';
import { NoOwnerNotice } from '@/features/courses/components/no-owner-notice';
import type { CourseDetails } from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index, show } from '@/routes/organization/courses';
import { show as showProgram } from '@/routes/organization/programs';

/*
 * One course (openspec: programs-and-courses, CRS-01, CRS-02): its details,
 * outcomes, outline (openspec: course-outline, CRS-04), prerequisites, the
 * courses that require it and the programs it is part of, and where it
 * stands in its life (openspec: course-lifecycle, course-versions; CRS-08,
 * CRS-09, CRS-15): status, the steps this viewer may take, versions and
 * history. `can` and `lifecycle.moves` are already narrowed by the server
 * to this course and this viewer. `publication` is an optional prop: the
 * server sends it only when a publish or submit dialog asks for it.
 */

type Props = {
    course: CourseDetails;
    outline: CourseOutline;
    lifecycle: CourseLifecycle;
    publication?: PublicationReportData | null;
    can: { update: boolean; delete: boolean };
};

export default function CoursesShow({
    course,
    outline,
    lifecycle,
    publication,
    can,
}: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const courseHref = (item: { id: string }) => show([organization, item.id]);

    return (
        <>
            <Head title={`${course.code} ${course.title}`} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={
                        <span className="inline-flex flex-wrap items-center gap-2">
                            <span className="tabular font-medium text-muted-foreground">
                                {course.code}
                            </span>
                            {course.title}
                            <CourseStatusBadge
                                status={lifecycle.status}
                                inReview={lifecycle.review !== null}
                            />
                        </span>
                    }
                    actions={
                        can.update || can.delete ? (
                            <>
                                {can.update ? (
                                    <Button asChild>
                                        <Link
                                            href={edit([
                                                organization,
                                                course.id,
                                            ])}
                                            data-test="edit-course"
                                        >
                                            <Pencil aria-hidden="true" />
                                            {t('Edit')}
                                        </Link>
                                    </Button>
                                ) : null}
                                {can.delete ? (
                                    <DeleteCourseButton course={course} />
                                ) : null}
                            </>
                        ) : null
                    }
                />

                <div className="grid max-w-4xl gap-4">
                    {course.owner === null ? <NoOwnerNotice /> : null}

                    <LifecycleCard
                        course={course}
                        lifecycle={lifecycle}
                        publication={publication}
                    />

                    <CourseDetailsCard course={course} />
                    <CourseDescriptionCard description={course.description} />

                    <CourseOutcomesCard outcomes={course.outcomes} />

                    <OutlineCard
                        courseId={course.id}
                        outline={outline}
                        canEdit={can.update}
                    />

                    <div className="grid gap-4 md:grid-cols-2">
                        <CourseLinksCard
                            title={t('Prerequisites')}
                            description={t(
                                'Courses a learner should complete before this one.',
                            )}
                            items={course.prerequisites}
                            hrefFor={courseHref}
                            emptyText={t('This course has no prerequisites.')}
                            itemTestId="course-prerequisite"
                        />
                        <CourseLinksCard
                            title={t('Required by')}
                            description={t(
                                'Courses that name this one as a prerequisite.',
                            )}
                            items={course.requiredBy}
                            hrefFor={courseHref}
                            emptyText={t('No other course requires this one.')}
                            itemTestId="course-required-by"
                        />
                    </div>

                    <CourseLinksCard
                        title={t('Programs')}
                        description={t('Programs this course is part of.')}
                        items={course.programs}
                        hrefFor={(program) =>
                            showProgram([organization, program.id])
                        }
                        emptyText={t('This course is not in a program yet.')}
                        itemTestId="course-program"
                    />

                    <CourseVersionsCard
                        courseId={course.id}
                        versions={lifecycle.versions}
                    />
                    {lifecycle.history !== null ? (
                        <CourseHistoryCard history={lifecycle.history} />
                    ) : null}
                </div>
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CoursesShow.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    course?: { id: string; title: string };
}) => {
    const organization = props.currentOrganization?.slug;
    const course = props.course;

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
                          href: show([organization, course.id]),
                      },
                  ]
                : []),
        ],
    };
};

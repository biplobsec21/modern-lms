import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { VersionNotice } from '@/features/course-lifecycle/components/version-notice';
import type {
    CourseVersion,
    VersionCourse,
} from '@/features/course-lifecycle/types';
import { LessonBodyCard } from '@/features/course-outline/components/lesson-body-card';
import { LessonDetailsCard } from '@/features/course-outline/components/lesson-details-card';
import { LessonGuidanceCard } from '@/features/course-outline/components/lesson-guidance-card';
import { LessonNotice } from '@/features/course-outline/components/lesson-notice';
import { LessonObjectivesCard } from '@/features/course-outline/components/lesson-objectives-card';
import { LessonTypeBadge } from '@/features/course-outline/components/lesson-type-badge';
import type { LessonContent } from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show as showCourse } from '@/routes/organization/courses';
import { show as showVersion } from '@/routes/organization/courses/versions';
import { show } from '@/routes/organization/courses/versions/lessons';

/*
 * One lesson as a published version holds it (openspec: course-versions,
 * "Reading versions"; CRS-09): its details, objectives, rich-text body
 * (CRS-21) and the guidance for instructors, as they were at publication.
 * Read-only: no control to change anything, and no accessibility report
 * (`lesson.issues` is always null here). `lesson.id` is the id of the
 * version's copy of the lesson.
 */

type Props = {
    course: VersionCourse;
    version: CourseVersion;
    lesson: LessonContent;
};

export default function CourseVersionLessonsShow({
    course,
    version,
    lesson,
}: Props) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale).format(version.number);

    return (
        <>
            <Head
                title={`${lesson.title} - ${t('Version :number', { number })} - ${course.title}`}
            />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={
                        <span className="inline-flex flex-wrap items-center gap-2">
                            {lesson.title}
                            <LessonTypeBadge type={lesson.type} />
                        </span>
                    }
                    description={`${course.code} ${course.title}`}
                    actions={
                        <Button variant="outline" asChild>
                            <Link
                                href={showVersion([
                                    organization,
                                    course.id,
                                    version.id,
                                ])}
                                data-test="back-to-version"
                            >
                                <ArrowLeft
                                    aria-hidden="true"
                                    className="rtl:rotate-180"
                                />
                                {t('Back to version :number', { number })}
                            </Link>
                        </Button>
                    }
                />

                <div className="grid max-w-4xl gap-4">
                    <VersionNotice courseId={course.id} version={version} />

                    {lesson.notice !== null ? (
                        <LessonNotice>{lesson.notice}</LessonNotice>
                    ) : null}

                    <LessonDetailsCard lesson={lesson} />
                    <LessonObjectivesCard objectives={lesson.objectives} />
                    <LessonBodyCard body={lesson.body} images={lesson.images} />
                    <LessonGuidanceCard guidance={lesson.instructorGuidance} />
                </div>
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CourseVersionLessonsShow.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    course?: { id: string; title: string };
    version?: { id: string; number: number };
    lesson?: { id: string; title: string };
}) => {
    const organization = props.currentOrganization?.slug;
    const { course, version, lesson } = props;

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
                                    href: showVersion([
                                        organization,
                                        course.id,
                                        version.id,
                                    ]),
                                },
                                ...(lesson
                                    ? [
                                          {
                                              title: lesson.title,
                                              href: show([
                                                  organization,
                                                  course.id,
                                                  version.id,
                                                  lesson.id,
                                              ]),
                                          },
                                      ]
                                    : []),
                            ]
                          : []),
                  ]
                : []),
        ],
    };
};

import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { LessonBodyCard } from '@/features/course-outline/components/lesson-body-card';
import { LessonDetailsCard } from '@/features/course-outline/components/lesson-details-card';
import { LessonGuidanceCard } from '@/features/course-outline/components/lesson-guidance-card';
import { LessonNotice } from '@/features/course-outline/components/lesson-notice';
import { LessonObjectivesCard } from '@/features/course-outline/components/lesson-objectives-card';
import { LessonTypeBadge } from '@/features/course-outline/components/lesson-type-badge';
import { RestoreRevisionButton } from '@/features/course-outline/components/restore-revision-button';
import { RevisionNotice } from '@/features/course-outline/components/revision-notice';
import type {
    LessonDetails,
    LessonRevisionSummary,
    OutlineCourse,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show as showCourse } from '@/routes/organization/courses';
import { show as showLesson } from '@/routes/organization/courses/lessons';
import { show } from '@/routes/organization/courses/lessons/revisions';

/*
 * One saved state of a lesson (openspec: lesson-revisions, "Reading
 * revisions"; CRS-15): its details, objectives, rich-text body (CRS-21) and
 * the guidance for instructors, as that revision holds them. Read-only: no
 * control to edit or delete, and no accessibility report (`lesson.issues`
 * and `lesson.revisions` are always null here). `lesson.id` is the lesson's
 * own id and `lesson.lockVersion` the counter of the lesson as it is now,
 * which a restore sends back. `can.restore` is already narrowed by the
 * server: the viewer may edit the course, it is open for editing, and this
 * is not the lesson's current revision.
 */

type Props = {
    course: OutlineCourse;
    revision: LessonRevisionSummary;
    lesson: LessonDetails;
    can: { restore: boolean };
};

export default function LessonRevisionsShow({
    course,
    revision,
    lesson,
    can,
}: Props) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale).format(revision.number);

    return (
        <>
            <Head
                title={`${lesson.title} - ${t('Revision :number', { number })} - ${course.title}`}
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
                        <>
                            <Button variant="outline" asChild>
                                <Link
                                    href={showLesson([
                                        organization,
                                        course.id,
                                        lesson.id,
                                    ])}
                                    data-test="back-to-lesson"
                                >
                                    <ArrowLeft
                                        aria-hidden="true"
                                        className="rtl:rotate-180"
                                    />
                                    {t('Back to lesson')}
                                </Link>
                            </Button>
                            {can.restore ? (
                                <RestoreRevisionButton
                                    courseId={course.id}
                                    lessonId={lesson.id}
                                    revision={revision}
                                    lockVersion={lesson.lockVersion}
                                />
                            ) : null}
                        </>
                    }
                />

                <div className="grid max-w-4xl gap-4">
                    <RevisionNotice
                        courseId={course.id}
                        lessonId={lesson.id}
                        revision={revision}
                    />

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
LessonRevisionsShow.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    course?: { id: string; title: string };
    lesson?: { id: string; title: string };
    revision?: { id: string; number: number };
}) => {
    const organization = props.currentOrganization?.slug;
    const { course, lesson, revision } = props;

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
                      ...(lesson
                          ? [
                                {
                                    title: lesson.title,
                                    href: showLesson([
                                        organization,
                                        course.id,
                                        lesson.id,
                                    ]),
                                },
                                ...(revision
                                    ? [
                                          {
                                              title: translate(
                                                  props.translations,
                                                  'Revision :number',
                                                  { number: revision.number },
                                              ),
                                              href: show([
                                                  organization,
                                                  course.id,
                                                  lesson.id,
                                                  revision.id,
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

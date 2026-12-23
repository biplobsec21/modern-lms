import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Pencil } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { LessonAccessibilityCard } from '@/features/course-outline/components/lesson-accessibility-card';
import { LessonBodyCard } from '@/features/course-outline/components/lesson-body-card';
import { LessonDeleteButton } from '@/features/course-outline/components/lesson-delete-button';
import { LessonDetailsCard } from '@/features/course-outline/components/lesson-details-card';
import { LessonGuidanceCard } from '@/features/course-outline/components/lesson-guidance-card';
import { LessonNotice } from '@/features/course-outline/components/lesson-notice';
import { LessonObjectivesCard } from '@/features/course-outline/components/lesson-objectives-card';
import { LessonRevisionsCard } from '@/features/course-outline/components/lesson-revisions-card';
import { LessonTypeBadge } from '@/features/course-outline/components/lesson-type-badge';
import type {
    LessonDetails,
    OutlineCourse,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show as showCourse } from '@/routes/organization/courses';
import { edit, show } from '@/routes/organization/courses/lessons';

/*
 * One lesson as staff see it (openspec: course-outline, CRS-05, CRS-06): its
 * details, objectives, rich-text body (CRS-21) and the guidance for
 * instructors. `can.update` is already narrowed by the server to this
 * lesson's course. `lesson.issues` is the accessibility report (A11Y-09),
 * which the server sends only to people who may edit the lesson.
 * `lesson.revisions` are its saved states (CRS-15; openspec:
 * lesson-revisions), which the server sends only to people who write the
 * course.
 */

type Props = {
    course: OutlineCourse;
    lesson: LessonDetails;
    can: { update: boolean };
};

export default function LessonsShow({ course, lesson, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={`${lesson.title} - ${course.title}`} />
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
                            {can.update ? (
                                <>
                                    <Button asChild>
                                        <Link
                                            href={edit([
                                                organization,
                                                course.id,
                                                lesson.id,
                                            ])}
                                            data-test="edit-lesson"
                                        >
                                            <Pencil aria-hidden="true" />
                                            {t('Edit')}
                                        </Link>
                                    </Button>
                                    <LessonDeleteButton
                                        courseId={course.id}
                                        lesson={lesson}
                                    />
                                </>
                            ) : null}
                        </>
                    }
                />

                <div className="grid max-w-4xl gap-4">
                    {lesson.notice !== null ? (
                        <LessonNotice>{lesson.notice}</LessonNotice>
                    ) : null}

                    <LessonDetailsCard lesson={lesson} />
                    <LessonObjectivesCard objectives={lesson.objectives} />
                    <LessonBodyCard body={lesson.body} images={lesson.images} />
                    {lesson.issues !== null ? (
                        <LessonAccessibilityCard issues={lesson.issues} />
                    ) : null}
                    <LessonGuidanceCard guidance={lesson.instructorGuidance} />
                    {lesson.revisions !== null ? (
                        <LessonRevisionsCard
                            courseId={course.id}
                            lessonId={lesson.id}
                            revisions={lesson.revisions}
                        />
                    ) : null}
                </div>
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
LessonsShow.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    course?: { id: string; title: string };
    lesson?: { id: string; title: string };
}) => {
    const organization = props.currentOrganization?.slug;
    const { course, lesson } = props;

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
                                    href: show([
                                        organization,
                                        course.id,
                                        lesson.id,
                                    ]),
                                },
                            ]
                          : []),
                  ]
                : []),
        ],
    };
};

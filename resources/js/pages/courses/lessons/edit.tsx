import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { LessonDeleteButton } from '@/features/course-outline/components/lesson-delete-button';
import { LessonForm } from '@/features/course-outline/components/lesson-form';
import type {
    LessonDetails,
    LessonEditorOptions,
    LessonTypeOption,
    OutlineCourse,
    OutlineLimits,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show as showCourse } from '@/routes/organization/courses';
import { edit, show, update } from '@/routes/organization/courses/lessons';

/*
 * Edit a lesson (openspec: course-outline, CRS-05, CRS-06). Only someone who
 * may edit the course reaches this page, so it always offers to delete the
 * lesson; the server checks again.
 */

type Props = {
    course: OutlineCourse;
    lesson: LessonDetails;
    types: LessonTypeOption[];
    limits: OutlineLimits;
    /** Languages and image limits for the body's editor. */
    editor: LessonEditorOptions;
};

export default function LessonsEdit({
    course,
    lesson,
    types,
    limits,
    editor,
}: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Edit :name', { name: lesson.title })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Edit :name', { name: lesson.title })}
                    description={t('In :module', {
                        module: lesson.module.title,
                    })}
                    actions={
                        <LessonDeleteButton
                            courseId={course.id}
                            lesson={lesson}
                        />
                    }
                />

                <LessonForm
                    form={update.form([organization, course.id, lesson.id])}
                    courseId={course.id}
                    lesson={lesson}
                    types={types}
                    limits={limits}
                    editor={editor}
                    submitLabel={t('Save lesson')}
                    cancelHref={show([organization, course.id, lesson.id])}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
LessonsEdit.layout = (props: {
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
                                {
                                    title: translate(
                                        props.translations,
                                        'Edit',
                                    ),
                                    href: edit([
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

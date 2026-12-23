import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { LessonForm } from '@/features/course-outline/components/lesson-form';
import type {
    LessonEditorOptions,
    LessonTypeOption,
    OutlineCourse,
    OutlineLimits,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show } from '@/routes/organization/courses';
import { create, store } from '@/routes/organization/courses/lessons';
import { edit as editOutline } from '@/routes/organization/courses/outline';

/*
 * Add a lesson to a module of a course (openspec: course-outline, CRS-05,
 * CRS-06). The lesson goes to the end of the module; "Cancel" goes back to
 * the course's outline.
 */

type Props = {
    course: OutlineCourse;
    module: { id: string; title: string };
    types: LessonTypeOption[];
    limits: OutlineLimits;
    /** Languages and image limits for the body's editor. */
    editor: LessonEditorOptions;
};

export default function LessonsCreate({
    course,
    module,
    types,
    limits,
    editor,
}: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('New lesson')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('New lesson')}
                    description={t('In :module', { module: module.title })}
                />

                <LessonForm
                    form={store.form([organization, course.id, module.id])}
                    courseId={course.id}
                    types={types}
                    limits={limits}
                    editor={editor}
                    submitLabel={t('Create lesson')}
                    cancelHref={editOutline([organization, course.id])}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
LessonsCreate.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    course?: { id: string; title: string };
    module?: { id: string };
}) => {
    const organization = props.currentOrganization?.slug;
    const { course, module } = props;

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
                      ...(module
                          ? [
                                {
                                    title: translate(
                                        props.translations,
                                        'New lesson',
                                    ),
                                    href: create([
                                        organization,
                                        course.id,
                                        module.id,
                                    ]),
                                },
                            ]
                          : []),
                  ]
                : []),
        ],
    };
};

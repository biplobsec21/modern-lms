import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { CourseForm } from '@/features/courses/components/course-form';
import { DeleteCourseButton } from '@/features/courses/components/delete-course-button';
import { NoOwnerNotice } from '@/features/courses/components/no-owner-notice';
import type {
    CourseDetails,
    CourseFormAbilities,
    CourseFormOptions,
} from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index, show, update } from '@/routes/organization/courses';

/*
 * Edit a course (openspec: programs-and-courses, CRS-02). `can` says what
 * the signed-in user may change here: the owner, the instructors, and
 * whether the course may be deleted. The server checks each again.
 */

type Props = {
    course: CourseDetails;
    options: CourseFormOptions;
    can: CourseFormAbilities & { delete: boolean };
};

export default function CoursesEdit({ course, options, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Edit :name', { name: course.title })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Edit :name', { name: course.title })}
                    description={course.code}
                    actions={
                        can.delete ? (
                            <DeleteCourseButton course={course} />
                        ) : null
                    }
                />

                {course.owner === null ? (
                    <div className="max-w-3xl">
                        <NoOwnerNotice />
                    </div>
                ) : null}

                <CourseForm
                    form={update.form([organization, course.id])}
                    course={course}
                    options={options}
                    can={can}
                    submitLabel={t('Save course')}
                    cancelHref={show([organization, course.id])}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CoursesEdit.layout = (props: {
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
                      {
                          title: translate(props.translations, 'Edit'),
                          href: edit([organization, course.id]),
                      },
                  ]
                : []),
        ],
    };
};

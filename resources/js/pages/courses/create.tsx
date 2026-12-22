import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { CourseForm } from '@/features/courses/components/course-form';
import type {
    CourseFormAbilities,
    CourseFormOptions,
} from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index, store } from '@/routes/organization/courses';

/*
 * Create a course (openspec: programs-and-courses, CRS-02). The creator owns
 * it unless someone who can manage courses names another owner.
 */

type Props = {
    options: CourseFormOptions;
    can: CourseFormAbilities;
};

export default function CoursesCreate({ options, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('New course')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('New course')}
                    description={t('A new course starts as a draft.')}
                />

                <CourseForm
                    form={store.form(organization)}
                    options={options}
                    can={can}
                    submitLabel={t('Create course')}
                    cancelHref={index(organization)}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CoursesCreate.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Courses'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
        {
            title: translate(props.translations, 'New course'),
            href: props.currentOrganization
                ? create(props.currentOrganization.slug)
                : '/',
        },
    ],
});

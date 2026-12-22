import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { CategoriesSection } from '@/features/courses/components/categories-section';
import type { CourseCategory } from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index as categoriesIndex } from '@/routes/organization/course-categories';
import { index } from '@/routes/organization/courses';

/*
 * The organization's course categories (openspec: programs-and-courses,
 * CRS-02): a flat list kept by people who can manage courses.
 */

type Props = {
    /** By name. */
    categories: CourseCategory[];
};

export default function CourseCategories({ categories }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Course categories')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Course categories')}
                    description={t(
                        'Group courses so they are easier to find. A course has one category or none.',
                    )}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={index(organization)}>
                                <ArrowLeft
                                    aria-hidden="true"
                                    className="rtl:rotate-180"
                                />
                                {t('Back to courses')}
                            </Link>
                        </Button>
                    }
                />

                <CategoriesSection categories={categories} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CourseCategories.layout = (props: {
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
            title: translate(props.translations, 'Categories'),
            href: props.currentOrganization
                ? categoriesIndex(props.currentOrganization.slug)
                : '/',
        },
    ],
});

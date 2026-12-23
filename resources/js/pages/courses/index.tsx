import { Head, Link } from '@inertiajs/react';
import { FolderTree, Plus } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Pagination } from '@/components/data/pagination';
import { Button } from '@/components/ui/button';
import { CourseStatusBadge } from '@/features/course-lifecycle/components/course-status-badge';
import { CoursesFilters } from '@/features/courses/components/courses-filters';
import { CoursesTable } from '@/features/courses/components/courses-table';
import { coursesEmptyState } from '@/features/courses/lib/courses-empty-state';
import type {
    CourseCategoryOption,
    CourseFilters,
    CourseStatusOption,
    PaginatedCourses,
} from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index as categoriesIndex } from '@/routes/organization/course-categories';
import { create, index } from '@/routes/organization/courses';

/*
 * The organization's courses (openspec: programs-and-courses, CRS-01,
 * CRS-02): searchable by title or code, filtered by category, by status
 * (CRS-08; openspec: course-lifecycle) or to the courses the signed-in
 * user owns or instructs. Without a status filter the server leaves out
 * archived and retired courses.
 */

type Props = {
    courses: PaginatedCourses;
    filters: CourseFilters;
    categories: CourseCategoryOption[];
    statuses: CourseStatusOption[];
    can: { create: boolean; manageCategories: boolean };
};

export default function CoursesIndex({
    courses,
    filters,
    categories,
    statuses,
    can,
}: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const filtering =
        filters.search !== '' ||
        filters.category !== '' ||
        filters.status !== '' ||
        filters.mine;
    const empty = coursesEmptyState(t, filtering, can.create);

    return (
        <>
            <Head title={t('Courses')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Courses')}
                    description={t(
                        'What your organization teaches. Programs are built from these courses.',
                    )}
                    actions={
                        can.create || can.manageCategories ? (
                            <>
                                {can.manageCategories ? (
                                    <Button variant="outline" asChild>
                                        <Link
                                            href={categoriesIndex(organization)}
                                            data-test="course-categories-link"
                                        >
                                            <FolderTree aria-hidden="true" />
                                            {t('Categories')}
                                        </Link>
                                    </Button>
                                ) : null}
                                {can.create ? (
                                    <Button asChild>
                                        <Link
                                            href={create(organization)}
                                            data-test="new-course"
                                        >
                                            <Plus aria-hidden="true" />
                                            {t('New course')}
                                        </Link>
                                    </Button>
                                ) : null}
                            </>
                        ) : null
                    }
                />

                <CoursesTable
                    courses={courses.data}
                    emptyTitle={empty.title}
                    emptyDescription={empty.description}
                    renderStatus={(course) => (
                        <CourseStatusBadge
                            status={{
                                value: course.statusValue,
                                label: course.status,
                            }}
                            inReview={course.inReview}
                            variant="plain"
                        />
                    )}
                    toolbar={
                        <CoursesFilters
                            filters={filters}
                            categories={categories}
                            statuses={statuses}
                        />
                    }
                />

                <Pagination meta={courses.meta} emptyLabel={empty.title} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CoursesIndex.layout = (props: {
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
    ],
});

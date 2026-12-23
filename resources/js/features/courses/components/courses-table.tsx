import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import type { CourseSummary } from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/courses';

export type CoursesTableProps = {
    courses: CourseSummary[];
    emptyTitle: string;
    emptyDescription?: string;
    /** Search and filters shown in the table's toolbar. */
    toolbar?: ReactNode;
    /**
     * A course's status as the page wants it shown. The status badge
     * belongs to the course lifecycle feature, so the page passes it in.
     */
    renderStatus: (course: CourseSummary) => ReactNode;
};

/**
 * The organization's courses, each title linking to the course page. Codes,
 * titles, categories, levels and names are organization data and are
 * rendered as-is.
 */
export function CoursesTable({
    courses,
    emptyTitle,
    emptyDescription,
    toolbar,
    renderStatus,
}: CoursesTableProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    /** A dash for sighted users, the words for screen readers. */
    const missing = (text: string) => (
        <span className="text-muted-foreground">
            <span aria-hidden="true">—</span>
            <span className="sr-only">{text}</span>
        </span>
    );

    const columns: DataTableColumn<CourseSummary>[] = [
        {
            key: 'code',
            header: t('Code'),
            cell: (row) => <span className="tabular">{row.code}</span>,
        },
        {
            key: 'title',
            header: t('Title'),
            cell: (row) => (
                <Link
                    href={show([organization, row.id])}
                    data-test="course-link"
                    className="font-medium underline-offset-4 hover:underline"
                >
                    {row.title}
                </Link>
            ),
        },
        {
            key: 'category',
            header: t('Category'),
            cell: (row) => row.category ?? missing(t('No category')),
        },
        {
            key: 'level',
            header: t('Level'),
            cell: (row) => row.level ?? missing(t('Not provided')),
        },
        {
            key: 'language',
            header: t('Language'),
            cell: (row) => row.language,
        },
        {
            key: 'owner',
            header: t('Owner'),
            cell: (row) =>
                row.owner ?? (
                    <span className="text-muted-foreground">
                        {t('No current owner')}
                    </span>
                ),
        },
        {
            key: 'status',
            header: t('Status'),
            cell: renderStatus,
        },
    ];

    return (
        <DataTable
            title={t('All courses')}
            caption={t('Courses')}
            columns={columns}
            rows={courses}
            getRowKey={(row) => row.id}
            emptyTitle={emptyTitle}
            emptyDescription={emptyDescription}
            toolbar={toolbar}
        />
    );
}

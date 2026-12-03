import { PaginationLink } from '@/components/data/pagination-link';
import type { PaginationMeta } from '@/types/pagination';
import { useTranslation } from '@/hooks/use-translation';

export type PaginationProps = {
    meta: PaginationMeta;
    /** Announced instead of the range when there are no results. */
    emptyLabel: string;
};

/**
 * Result range and previous/next links. Filtering and paging do not move
 * focus or announce the page, so the result line is a live region.
 */
export function Pagination({ meta, emptyLabel }: PaginationProps) {
    const { t, locale } = useTranslation();
    const number = new Intl.NumberFormat(locale);

    const summary =
        meta.total > 0 && meta.from !== null && meta.to !== null
            ? t('Showing :from to :to of :total', {
                  from: number.format(meta.from),
                  to: number.format(meta.to),
                  total: number.format(meta.total),
              })
            : emptyLabel;

    return (
        <nav
            aria-label={t('Pagination')}
            className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2"
        >
            <p
                role="status"
                className={
                    meta.total > 0 ? 'text-xs text-muted-foreground' : 'sr-only'
                }
            >
                {summary}
            </p>
            {meta.last_page > 1 ? (
                <div className="flex items-center gap-2">
                    <PaginationLink
                        href={meta.prev_page_url}
                        label={t('Previous')}
                        direction="previous"
                    />
                    <PaginationLink
                        href={meta.next_page_url}
                        label={t('Next')}
                        direction="next"
                    />
                </div>
            ) : null}
        </nav>
    );
}

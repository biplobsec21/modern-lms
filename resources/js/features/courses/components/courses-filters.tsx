import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { NativeSelect } from '@/components/form/native-select';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type {
    CourseCategoryOption,
    CourseFilters,
    CourseStatusOption,
} from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { index } from '@/routes/organization/courses';

const SEARCH_DELAY_MS = 350;

export type CoursesFiltersProps = {
    /** The filters the server applied. */
    filters: CourseFilters;
    categories: CourseCategoryOption[];
    /** Every status a course can have, with its translated label. */
    statuses: CourseStatusOption[];
};

/**
 * Search box, category select, status select and "My courses" for the
 * course list. A change reloads only the list (typing is debounced) and
 * always starts on the first page; the result line under the table
 * announces the outcome. Without a status the server lists the open
 * courses: everything except archived and retired.
 */
export function CoursesFilters({
    filters: applied,
    categories,
    statuses,
}: CoursesFiltersProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [filters, setFilters] = useState(applied);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    const cancelPendingSearch = () => {
        if (timer.current !== null) {
            clearTimeout(timer.current);
            timer.current = null;
        }
    };

    useEffect(() => cancelPendingSearch, []);

    const run = (next: CourseFilters) => {
        cancelPendingSearch();

        const search = next.search.trim();

        if (
            search === applied.search &&
            next.category === applied.category &&
            next.status === applied.status &&
            next.mine === applied.mine
        ) {
            return;
        }

        router.get(
            index.url(organization),
            {
                ...(search === '' ? {} : { search }),
                ...(next.category === '' ? {} : { category: next.category }),
                ...(next.status === '' ? {} : { status: next.status }),
                ...(next.mine ? { mine: 1 } : {}),
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['courses', 'filters'],
            },
        );
    };

    /** Select and checkbox apply at once; typing waits for a pause. */
    const change = (next: CourseFilters, debounce = false) => {
        setFilters(next);
        cancelPendingSearch();

        if (debounce) {
            timer.current = setTimeout(() => run(next), SEARCH_DELAY_MS);
        } else {
            run(next);
        }
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        run(filters);
    };

    return (
        <form
            role="search"
            onSubmit={submit}
            className="flex flex-wrap items-center gap-x-3 gap-y-2"
        >
            <Label htmlFor="course-search" className="sr-only">
                {t('Search courses')}
            </Label>
            <div className="relative">
                <Search
                    aria-hidden="true"
                    className="pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    id="course-search"
                    type="search"
                    name="search"
                    value={filters.search}
                    onChange={(event) =>
                        change({ ...filters, search: event.target.value }, true)
                    }
                    placeholder={t('Search by title or code')}
                    autoComplete="off"
                    className="w-56 max-w-full ps-8 pe-8 [&::-webkit-search-cancel-button]:hidden"
                />
                {filters.search !== '' ? (
                    <button
                        type="button"
                        onClick={() => change({ ...filters, search: '' })}
                        aria-label={t('Clear search')}
                        className="absolute end-1 top-1/2 flex size-6 -translate-y-1/2 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground"
                    >
                        <X aria-hidden="true" className="size-4" />
                    </button>
                ) : null}
            </div>

            <Label htmlFor="course-category" className="sr-only">
                {t('Filter by category')}
            </Label>
            <NativeSelect
                id="course-category"
                name="category"
                value={filters.category}
                onChange={(event) =>
                    change({ ...filters, category: event.target.value })
                }
                className="w-44 max-w-full"
            >
                <option value="">{t('All categories')}</option>
                {categories.map((category) => (
                    <option key={category.id} value={category.id}>
                        {category.name}
                    </option>
                ))}
            </NativeSelect>

            <Label htmlFor="course-status" className="sr-only">
                {t('Filter by status')}
            </Label>
            <NativeSelect
                id="course-status"
                name="status"
                value={filters.status}
                onChange={(event) =>
                    change({ ...filters, status: event.target.value })
                }
                className="w-40 max-w-full"
                data-test="courses-status-filter"
            >
                <option value="">{t('Open courses')}</option>
                {statuses.map((status) => (
                    <option key={status.value} value={status.value}>
                        {status.label}
                    </option>
                ))}
            </NativeSelect>

            <div className="flex items-center gap-2">
                <Checkbox
                    id="course-mine"
                    checked={filters.mine}
                    onCheckedChange={(checked) =>
                        change({ ...filters, mine: checked === true })
                    }
                />
                <Label htmlFor="course-mine" className="font-normal">
                    {t('My courses')}
                </Label>
            </div>
        </form>
    );
}

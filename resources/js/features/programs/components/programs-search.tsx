import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { index } from '@/routes/organization/programs';

const SEARCH_DELAY_MS = 350;

export type ProgramsSearchProps = {
    /** The search the server applied (`filters.search`). */
    search: string;
};

/**
 * Search box for the programs list (title or code). Typing reloads only the
 * list (debounced); a new search always starts on the first page.
 */
export function ProgramsSearch({ search: appliedSearch }: ProgramsSearchProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [search, setSearch] = useState(appliedSearch);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

    const cancelPendingSearch = () => {
        if (timer.current !== null) {
            clearTimeout(timer.current);
            timer.current = null;
        }
    };

    useEffect(() => cancelPendingSearch, []);

    const runSearch = (value: string) => {
        cancelPendingSearch();

        const term = value.trim();

        if (term === appliedSearch) {
            return;
        }

        router.get(
            index.url(organization),
            term === '' ? {} : { search: term },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['programs', 'filters'],
            },
        );
    };

    const changeSearch = (value: string) => {
        setSearch(value);
        cancelPendingSearch();
        timer.current = setTimeout(() => runSearch(value), SEARCH_DELAY_MS);
    };

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        runSearch(search);
    };

    const clearSearch = () => {
        setSearch('');
        runSearch('');
    };

    return (
        <form
            role="search"
            onSubmit={submitSearch}
            className="flex items-center gap-2"
        >
            <Label htmlFor="program-search" className="sr-only">
                {t('Search programs')}
            </Label>
            <div className="relative">
                <Search
                    aria-hidden="true"
                    className="pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    id="program-search"
                    type="search"
                    name="search"
                    value={search}
                    onChange={(event) => changeSearch(event.target.value)}
                    placeholder={t('Search by title or code')}
                    autoComplete="off"
                    className="w-64 max-w-full ps-8 pe-8 [&::-webkit-search-cancel-button]:hidden"
                />
                {search !== '' ? (
                    <button
                        type="button"
                        onClick={clearSearch}
                        aria-label={t('Clear search')}
                        className="absolute end-1 top-1/2 flex size-6 -translate-y-1/2 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground"
                    >
                        <X aria-hidden="true" className="size-4" />
                    </button>
                ) : null}
            </div>
        </form>
    );
}

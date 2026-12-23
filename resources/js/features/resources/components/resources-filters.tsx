import { Search, X } from 'lucide-react';
import type { FormEvent, RefObject } from 'react';
import { NativeSelect } from '@/components/form/native-select';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ResourceFiltersControl } from '@/features/resources/hooks/use-resource-filters';
import type {
    ResourceFilterOptions,
    ResourceOption,
} from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';

export type ResourcesFiltersProps = {
    /** From `useResourceFilters`. */
    control: ResourceFiltersControl;
    options: ResourceFilterOptions;
    /** The search box, so focus can be sent there after clearing. */
    searchRef?: RefObject<HTMLInputElement | null>;
};

/** A value the address carries but the list does not offer stays visible. */
const withCurrent = (
    options: ResourceOption[],
    current: string,
): ResourceOption[] =>
    current === '' || options.some((option) => option.value === current)
        ? options
        : [{ value: current, label: current }, ...options];

/**
 * Search box and selects for the library (RES-04): type, language, tag and
 * availability, and "Added by me". The result line under the table
 * announces the outcome. Without an availability the server lists every
 * resource except the archived ones, which the first choice says.
 */
export function ResourcesFilters({
    control,
    options,
    searchRef,
}: ResourcesFiltersProps) {
    const { t } = useTranslation();
    const { filters, change, apply } = control;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        apply();
    };

    const tags = withCurrent(
        options.tags.map((tag) => ({ value: tag, label: tag })),
        filters.tag,
    );

    return (
        <form
            role="search"
            onSubmit={submit}
            className="flex flex-wrap items-center gap-x-3 gap-y-2"
        >
            <Label htmlFor="resource-search" className="sr-only">
                {t('Search resources')}
            </Label>
            <div className="relative max-w-full">
                <Search
                    aria-hidden="true"
                    className="pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    ref={searchRef}
                    id="resource-search"
                    type="search"
                    name="search"
                    value={filters.search}
                    onChange={(event) =>
                        change({ ...filters, search: event.target.value }, true)
                    }
                    placeholder={t('Search by title, author or ISBN')}
                    autoComplete="off"
                    className="w-64 max-w-full ps-8 pe-8 [&::-webkit-search-cancel-button]:hidden"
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

            <Label htmlFor="resource-type" className="sr-only">
                {t('Filter by type')}
            </Label>
            <NativeSelect
                id="resource-type"
                name="type"
                value={filters.type}
                onChange={(event) =>
                    change({ ...filters, type: event.target.value })
                }
                className="w-40 max-w-full"
                data-test="resources-type-filter"
            >
                <option value="">{t('All types')}</option>
                {withCurrent(options.types, filters.type).map((type) => (
                    <option key={type.value} value={type.value}>
                        {type.label}
                    </option>
                ))}
            </NativeSelect>

            <Label htmlFor="resource-language" className="sr-only">
                {t('Filter by language')}
            </Label>
            <NativeSelect
                id="resource-language"
                name="language"
                value={filters.language}
                onChange={(event) =>
                    change({ ...filters, language: event.target.value })
                }
                className="w-36 max-w-full"
                data-test="resources-language-filter"
            >
                <option value="">{t('All languages')}</option>
                {withCurrent(options.languages, filters.language).map(
                    (language) => (
                        <option
                            key={language.value}
                            value={language.value}
                            lang={language.value}
                        >
                            {language.label}
                        </option>
                    ),
                )}
            </NativeSelect>

            <Label htmlFor="resource-tag" className="sr-only">
                {t('Filter by tag')}
            </Label>
            <NativeSelect
                id="resource-tag"
                name="tag"
                value={filters.tag}
                onChange={(event) =>
                    change({ ...filters, tag: event.target.value })
                }
                className="w-36 max-w-full"
                data-test="resources-tag-filter"
            >
                <option value="">{t('All tags')}</option>
                {tags.map((tag) => (
                    <option key={tag.value} value={tag.value}>
                        {tag.label}
                    </option>
                ))}
            </NativeSelect>

            <Label htmlFor="resource-availability" className="sr-only">
                {t('Filter by availability')}
            </Label>
            <NativeSelect
                id="resource-availability"
                name="availability"
                value={filters.availability}
                onChange={(event) =>
                    change({ ...filters, availability: event.target.value })
                }
                className="w-44 max-w-full"
                data-test="resources-availability-filter"
            >
                <option value="">{t('All except archived')}</option>
                {withCurrent(options.availabilities, filters.availability).map(
                    (availability) => (
                        <option
                            key={availability.value}
                            value={availability.value}
                        >
                            {availability.label}
                        </option>
                    ),
                )}
            </NativeSelect>

            <div className="flex items-center gap-2">
                <Checkbox
                    id="resource-mine"
                    checked={filters.mine}
                    onCheckedChange={(checked) =>
                        change({ ...filters, mine: checked === true })
                    }
                    data-test="resources-mine-filter"
                />
                <Label htmlFor="resource-mine" className="font-normal">
                    {t('Added by me')}
                </Label>
            </div>
        </form>
    );
}

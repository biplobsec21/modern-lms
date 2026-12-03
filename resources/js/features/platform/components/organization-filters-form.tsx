import { Form, Link } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type {
    PlatformOrganizationFilters,
    PlatformStatusOption,
} from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import { index } from '@/routes/platform/organizations';

export type OrganizationFiltersFormProps = {
    filters: PlatformOrganizationFilters;
    statuses: PlatformStatusOption[];
};

/**
 * Search by name and filter by status. Applying reloads the list from its
 * first page; empty filters are left out of the address.
 */
export function OrganizationFiltersForm({
    filters,
    statuses,
}: OrganizationFiltersFormProps) {
    const { t } = useTranslation();
    const filtered = filters.search !== '' || filters.status !== null;

    return (
        <Form
            key={JSON.stringify(filters)}
            {...index.form()}
            transform={(data) =>
                Object.fromEntries(
                    Object.entries(data).filter(
                        ([, value]) =>
                            typeof value === 'string' && value.trim() !== '',
                    ),
                )
            }
            options={{ preserveScroll: true, replace: true }}
            className="flex flex-wrap items-end gap-2"
            role="search"
            aria-label={t('Filter organizations')}
        >
            {({ errors, processing }) => (
                <>
                    <Field
                        name="search"
                        label={t('Search')}
                        error={errors.search}
                        className="w-56 max-w-full"
                    >
                        <Input
                            type="search"
                            defaultValue={filters.search}
                            placeholder={t('Name or address')}
                            autoComplete="off"
                        />
                    </Field>
                    <Field
                        name="status"
                        label={t('Status')}
                        error={errors.status}
                        className="w-40"
                    >
                        <NativeSelect defaultValue={filters.status ?? ''}>
                            <option value="">{t('All statuses')}</option>
                            {statuses.map((status) => (
                                <option key={status.value} value={status.value}>
                                    {status.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <SubmitButton variant="outline" processing={processing}>
                        {t('Apply filters')}
                    </SubmitButton>
                    {filtered ? (
                        <Button variant="ghost" asChild>
                            <Link href={index()} preserveScroll>
                                {t('Clear')}
                            </Link>
                        </Button>
                    ) : null}
                </>
            )}
        </Form>
    );
}

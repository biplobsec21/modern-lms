import { Form, Link } from '@inertiajs/react';
import { NativeSelect } from '@/components/form/native-select';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { activeAuditFilters } from '@/features/audit/lib/format-audit-value';
import type { AuditFilterOptions, AuditFilters } from '@/features/audit/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { index } from '@/routes/organization/audit';

export type AuditFiltersFormProps = {
    filters: AuditFilters;
    options: AuditFilterOptions;
};

/**
 * Date range, actor, action group, action and subject filters. Applying them
 * reloads the history from its first page; empty filters are left out of the
 * address.
 */
export function AuditFiltersForm({ filters, options }: AuditFiltersFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <Form
            key={JSON.stringify(filters)}
            {...index.form(organization)}
            transform={(data) =>
                activeAuditFilters(data as Record<string, string | null>)
            }
            options={{ preserveScroll: true, replace: true }}
            className="grid gap-3 rounded-lg border bg-card p-3 sm:grid-cols-2 lg:grid-cols-6"
            aria-label={t('Filter the audit log')}
        >
            {({ errors, processing }) => (
                <>
                    <Field name="from" label={t('From')} error={errors.from}>
                        <Input type="date" defaultValue={filters.from ?? ''} />
                    </Field>
                    <Field name="to" label={t('To')} error={errors.to}>
                        <Input type="date" defaultValue={filters.to ?? ''} />
                    </Field>
                    <Field name="actor" label={t('Actor')} error={errors.actor}>
                        <NativeSelect defaultValue={filters.actor ?? ''}>
                            <option value="">{t('Anyone')}</option>
                            {options.actors.map((actor) => (
                                <option key={actor.id} value={actor.id}>
                                    {actor.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field name="group" label={t('Area')} error={errors.group}>
                        <NativeSelect defaultValue={filters.group ?? ''}>
                            <option value="">{t('All areas')}</option>
                            {options.groups.map((group) => (
                                <option key={group.value} value={group.value}>
                                    {group.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field
                        name="action"
                        label={t('Action')}
                        error={errors.action}
                    >
                        <NativeSelect defaultValue={filters.action ?? ''}>
                            <option value="">{t('All actions')}</option>
                            {options.actions.map((action) => (
                                <option key={action.value} value={action.value}>
                                    {action.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field
                        name="subject"
                        label={t('Record ID')}
                        error={errors.subject}
                    >
                        <Input
                            defaultValue={filters.subject ?? ''}
                            placeholder={t('Public ID')}
                            autoComplete="off"
                            spellCheck={false}
                        />
                    </Field>
                    <div className="flex items-center gap-2 sm:col-span-2 lg:col-span-6">
                        <SubmitButton processing={processing}>
                            {t('Apply filters')}
                        </SubmitButton>
                        <Button variant="ghost" asChild>
                            <Link href={index(organization)} preserveScroll>
                                {t('Clear')}
                            </Link>
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

import { Form } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { Combobox } from '@/components/form/combobox';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { PendingUpload } from '@/types/files';
import { LanguageSelect } from '@/features/organizations/components/language-select';
import { OrganizationLogoField } from '@/features/organizations/components/organization-logo-field';
import { OrganizationStatusBadge } from '@/features/organizations/components/organization-status-badge';
import type {
    LocaleOption,
    OrganizationProfile,
} from '@/features/organizations/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { update } from '@/routes/organization/settings';
import type { OrganizationSummary } from '@/types';

type OrganizationProfileFormProps = {
    organization: OrganizationSummary;
    profile: OrganizationProfile;
    /** IANA time zone identifiers. */
    timezones: string[];
    locales: LocaleOption[];
    /** The newest logo upload not in use yet. */
    logoUpload: PendingUpload | null;
    canUpdate: boolean;
};

/**
 * "Organization profile" section (ORG-02): logo (ORG-09, its own upload
 * form), name, contact details, time zone and interface language. The slug in the address stays the same; the
 * status is set by platform operators and only shown here.
 */
export function OrganizationProfileForm({
    organization,
    profile,
    timezones,
    locales,
    logoUpload,
    canUpdate,
}: OrganizationProfileFormProps) {
    const { t } = useTranslation();
    const timezoneOptions = timezones.map((zone) => ({
        value: zone,
        label: zone.replaceAll('_', ' '),
    }));

    return (
        <section className="space-y-6">
            <div className="flex items-start justify-between gap-3">
                <Heading
                    variant="small"
                    title={t('Organization profile')}
                    description={t(
                        'Name, contact details, time zone and language of your organization',
                    )}
                />
                <OrganizationStatusBadge status={profile.status} />
            </div>

            <OrganizationLogoField
                organization={organization}
                logo={profile.logo}
                logoUpload={logoUpload}
                canUpdate={canUpdate}
            />

            <Form
                {...update.form(organization.slug)}
                options={{ preserveScroll: true }}
                className="space-y-6"
                onError={focusFirstError}
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                name="name"
                                label={t('Organization name')}
                                error={errors.name}
                                className="sm:col-span-2"
                            >
                                <Input
                                    data-test="organization-name-input"
                                    defaultValue={profile.name}
                                    maxLength={255}
                                    required
                                />
                            </Field>

                            <Field
                                name="contact_email"
                                label={t('Contact email')}
                                error={errors.contact_email}
                            >
                                <Input
                                    type="email"
                                    autoComplete="email"
                                    dir="ltr"
                                    defaultValue={profile.contactEmail ?? ''}
                                    maxLength={255}
                                />
                            </Field>

                            <Field
                                name="contact_phone"
                                label={t('Contact phone')}
                                error={errors.contact_phone}
                            >
                                <Input
                                    type="tel"
                                    inputMode="tel"
                                    autoComplete="tel"
                                    dir="ltr"
                                    className="tabular-nums"
                                    defaultValue={profile.contactPhone ?? ''}
                                    maxLength={30}
                                />
                            </Field>

                            <Field
                                name="contact_address"
                                label={t('Contact address')}
                                error={errors.contact_address}
                                hint={t('Up to 500 characters.')}
                                className="sm:col-span-2"
                            >
                                <Textarea
                                    autoComplete="street-address"
                                    rows={3}
                                    defaultValue={profile.contactAddress ?? ''}
                                    maxLength={500}
                                />
                            </Field>

                            <Field
                                name="timezone"
                                label={t('Time zone')}
                                error={errors.timezone}
                                hint={t(
                                    'Dates and times are shown in this time zone.',
                                )}
                            >
                                <Combobox
                                    options={timezoneOptions}
                                    defaultValue={profile.timezone}
                                    listLabel={t('Time zones')}
                                    emptyText={t('No time zone matches.')}
                                    placeholder={t('Search time zones')}
                                    dataTest="organization-timezone"
                                    required
                                />
                            </Field>

                            <Field
                                name="locale"
                                label={t('Language')}
                                error={errors.locale}
                                hint={t(
                                    'Menus, buttons and messages are shown in this language.',
                                )}
                            >
                                <LanguageSelect
                                    locales={locales}
                                    defaultValue={profile.locale}
                                />
                            </Field>
                        </div>

                        <div className="flex items-center gap-4">
                            <SubmitButton
                                data-test="organization-save-button"
                                processing={processing}
                            >
                                {t('Save')}
                            </SubmitButton>
                        </div>
                    </>
                )}
            </Form>
        </section>
    );
}

import { Form } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { update } from '@/routes/organization/settings';
import type { OrganizationSummary } from '@/types';

type OrganizationNameFormProps = {
    organization: OrganizationSummary;
};

/**
 * "Organization settings" section: renames the organization. The slug in
 * the address stays the same.
 */
export function OrganizationNameForm({
    organization,
}: OrganizationNameFormProps) {
    const { t } = useTranslation();

    return (
        <section className="space-y-6">
            <Heading
                variant="small"
                title={t('Organization settings')}
                description={t('Update the name of your organization')}
            />

            <Form
                {...update.form(organization.slug)}
                className="space-y-6"
                onError={focusFirstError}
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            name="name"
                            label={t('Organization name')}
                            error={errors.name}
                        >
                            <Input
                                data-test="organization-name-input"
                                defaultValue={organization.name}
                                required
                            />
                        </Field>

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

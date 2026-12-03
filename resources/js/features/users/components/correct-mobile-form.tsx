import { Form } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { MobileInput } from '@/components/form/mobile-input';
import { SubmitButton } from '@/components/form/submit-button';
import { SectionCard } from '@/components/data/section-card';
import type { ManagedUser } from '@/features/users/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { update as updateMobile } from '@/routes/users/mobile';

export type CorrectMobileFormProps = {
    user: ManagedUser;
};

/** Correct a mobile number before the user's first sign-in. */
export function CorrectMobileForm({ user }: CorrectMobileFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <SectionCard
            title={t('Correct mobile number')}
            description={t(
                "A mobile number can only be corrected here before the user's first sign-in. After that, the user changes it themselves.",
            )}
        >
            <Form
                {...updateMobile.form([organization, user.publicId])}
                options={{ preserveScroll: true }}
                className="grid gap-3 sm:max-w-64"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            name="mobile"
                            label={t('Mobile number')}
                            error={errors.mobile}
                        >
                            <MobileInput
                                // Re-mount after a saved change so the
                                // field shows the stored number.
                                key={user.mobile}
                                required
                                maxLength={30}
                                autoComplete="off"
                                defaultValue={user.mobile}
                            />
                        </Field>
                        <SubmitButton
                            processing={processing}
                            className="justify-self-start"
                        >
                            {t('Save mobile number')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </SectionCard>
    );
}

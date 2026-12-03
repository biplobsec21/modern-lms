import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { TemporaryPasswordField } from '@/features/users/components/temporary-password-field';
import { SectionCard } from '@/components/data/section-card';
import type { ManagedUser } from '@/features/users/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { update as updatePassword } from '@/routes/users/password';

export type ResetPasswordFormProps = {
    user: ManagedUser;
};

/**
 * Set a temporary password for a user who forgot theirs (openspec:
 * "Administrator-assisted recovery"). The field is cleared after a save.
 */
export function ResetPasswordForm({ user }: ResetPasswordFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [password, setPassword] = useState('');

    return (
        <SectionCard
            title={t('Set a temporary password')}
            description={t(
                'Use this when the user has forgotten their password. They are signed out everywhere and must choose a new password at next sign-in.',
            )}
        >
            <Form
                {...updatePassword.form([organization, user.publicId])}
                options={{ preserveScroll: true }}
                onSuccess={() => setPassword('')}
                className="grid max-w-2xl gap-3"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            id="temporary-password"
                            name="password"
                            label={t('Temporary password')}
                            error={errors.password}
                            hint={t(
                                'The user must choose a new password at next sign-in.',
                            )}
                        >
                            <TemporaryPasswordField
                                value={password}
                                onChange={setPassword}
                            />
                        </Field>
                        <SubmitButton
                            processing={processing}
                            className="justify-self-start"
                        >
                            {t('Set password')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </SectionCard>
    );
}

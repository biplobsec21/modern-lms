import { Form } from '@inertiajs/react';
import { useRef } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import { Heading } from '@/components/common/heading';
import { Field } from '@/components/form/field';
import { PasswordInput } from '@/components/form/password-input';
import { SubmitButton } from '@/components/form/submit-button';
import { useTranslation } from '@/hooks/use-translation';

type UpdatePasswordFormProps = {
    /** Password manager hint (`passwordrules` attribute) from the server. */
    passwordRules: string;
};

/** Change the signed-in user's password; the current one is required. */
export function UpdatePasswordForm({ passwordRules }: UpdatePasswordFormProps) {
    const { t } = useTranslation();
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={t('Update password')}
                description={t(
                    'Ensure your account is using a long, random password to stay secure',
                )}
            />

            <Form
                {...SecurityController.update.form()}
                options={{ preserveScroll: true }}
                resetOnError={[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]}
                resetOnSuccess
                onError={(errors) => {
                    if (errors.password) {
                        passwordInput.current?.focus();
                    }

                    if (errors.current_password) {
                        currentPasswordInput.current?.focus();
                    }
                }}
                className="grid gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            name="current_password"
                            label={t('Current password')}
                            error={errors.current_password}
                        >
                            <PasswordInput
                                ref={currentPasswordInput}
                                autoComplete="current-password"
                            />
                        </Field>

                        <Field
                            name="password"
                            label={t('New password')}
                            error={errors.password}
                        >
                            <PasswordInput
                                ref={passwordInput}
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                            />
                        </Field>

                        <Field
                            name="password_confirmation"
                            label={t('Confirm password')}
                            error={errors.password_confirmation}
                        >
                            <PasswordInput
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                            />
                        </Field>

                        <div>
                            <SubmitButton
                                processing={processing}
                                data-test="update-password-button"
                            >
                                {t('Save')}
                            </SubmitButton>
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}

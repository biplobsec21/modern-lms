import { Form, Head } from '@inertiajs/react';
import { TextLink } from '@/components/common/text-link';
import { Field } from '@/components/form/field';
import { PasswordInput } from '@/components/form/password-input';
import { SubmitButton } from '@/components/form/submit-button';
import { PasswordRequirements } from '@/features/auth/components/password-requirements';
import { focusFirstError } from '@/lib/focus-first-error';
import { PasscodeField } from '@/features/otp/components/passcode-field';
import { ResendCodeButton } from '@/features/otp/components/resend-code-button';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { request, resend, update } from '@/routes/password';

type Props = {
    /** The number the code was sent to, masked by the server. */
    mobile: string;
    codeLength: number;
    /** Seconds until another code may be requested; 0 means now. */
    resendAvailableIn: number;
    /** Password rules in the HTML `passwordrules` syntax. */
    passwordRules: string;
};

/** Step 2 of a password reset: the passcode and the new password. */
export default function ResetPassword({
    mobile,
    codeLength,
    resendAvailableIn,
    passwordRules,
}: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Reset password')} />

            <Form
                {...update.form()}
                resetOnError={['password', 'password_confirmation']}
                onError={focusFirstError}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <PasscodeField
                            length={codeLength}
                            mobile={mobile}
                            error={errors.code}
                            autoFocus
                        />

                        <div className="grid gap-2">
                            <Field
                                name="password"
                                label={t('New password')}
                                error={errors.password}
                                describedBy="password-requirements"
                            >
                                <PasswordInput
                                    required
                                    autoComplete="new-password"
                                    passwordrules={passwordRules}
                                />
                            </Field>
                            <PasswordRequirements
                                id="password-requirements"
                                rules={passwordRules}
                            />
                        </div>

                        <Field
                            name="password_confirmation"
                            label={t('Confirm password')}
                            error={errors.password_confirmation}
                        >
                            <PasswordInput
                                required
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                            />
                        </Field>

                        <SubmitButton
                            processing={processing}
                            className="w-full"
                            data-test="reset-password-button"
                        >
                            {t('Reset password')}
                        </SubmitButton>
                    </>
                )}
            </Form>

            <ResendCodeButton
                action={resend()}
                availableIn={resendAvailableIn}
                className="mt-3"
            />

            <p className="mt-5 text-center text-sm text-muted-foreground">
                <TextLink href={request()}>
                    {t('Use a different number')}
                </TextLink>
            </p>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
ResetPassword.layout = (props: { translations?: Translations }) => ({
    title: translate(props.translations, 'Reset password'),
    description: translate(
        props.translations,
        'Enter the code we sent you and choose a new password.',
    ),
});

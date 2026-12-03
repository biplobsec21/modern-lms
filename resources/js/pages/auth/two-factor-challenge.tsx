import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { OTP_MAX_LENGTH } from '@/features/account/hooks/use-two-factor-auth';
import { focusFirstError } from '@/lib/focus-first-error';
import { PasscodeInput } from '@/features/otp/components/passcode-input';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/two-factor/login';

/**
 * Second sign-in step: a code from the authenticator app, or one of the
 * emergency recovery codes.
 */
export default function TwoFactorChallenge() {
    const { t } = useTranslation();
    const [useRecoveryCode, setUseRecoveryCode] = useState(false);

    setLayoutProps(
        useRecoveryCode
            ? {
                  title: t('Recovery code'),
                  description: t(
                      'Please confirm access to your account by entering one of your emergency recovery codes.',
                  ),
              }
            : {
                  title: t('Authentication code'),
                  description: t(
                      'Enter the authentication code provided by your authenticator application.',
                  ),
              },
    );

    return (
        <>
            <Head title={t('Two-factor authentication')} />

            <Form
                {...store.form()}
                resetOnError
                resetOnSuccess={!useRecoveryCode}
                onError={focusFirstError}
                className="grid gap-5"
            >
                {({ errors, processing, clearErrors }) => (
                    <>
                        {useRecoveryCode ? (
                            <Field
                                name="recovery_code"
                                label={t('Recovery code')}
                                error={errors.recovery_code}
                            >
                                <Input
                                    type="text"
                                    required
                                    autoFocus
                                    autoComplete="off"
                                    autoCapitalize="off"
                                    spellCheck={false}
                                />
                            </Field>
                        ) : (
                            <Field
                                name="code"
                                label={t('Authentication code')}
                                error={errors.code}
                            >
                                <PasscodeInput
                                    length={OTP_MAX_LENGTH}
                                    required
                                    autoFocus
                                />
                            </Field>
                        )}

                        <SubmitButton
                            processing={processing}
                            className="w-full"
                        >
                            {t('Continue')}
                        </SubmitButton>

                        <Button
                            type="button"
                            variant="link"
                            className="justify-self-center"
                            onClick={() => {
                                setUseRecoveryCode((value) => !value);
                                clearErrors();
                            }}
                        >
                            {useRecoveryCode
                                ? t('Use an authentication code instead')
                                : t('Use a recovery code instead')}
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

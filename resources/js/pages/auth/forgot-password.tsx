import { Form, Head } from '@inertiajs/react';
import { TextLink } from '@/components/common/text-link';
import { Field } from '@/components/form/field';
import { MobileInput } from '@/components/form/mobile-input';
import { SubmitButton } from '@/components/form/submit-button';
import { StatusMessage } from '@/features/auth/components/status-message';
import { focusFirstError } from '@/lib/focus-first-error';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { login } from '@/routes';
import { email } from '@/routes/password';

type Props = {
    status: string | null;
};

/**
 * Step 1 of a password reset: ask for the mobile number. The response never
 * depends on whether the number has an account, and neither does this page.
 */
export default function ForgotPassword({ status }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Forgot password')} />

            <StatusMessage message={status} />

            <Form
                {...email.form()}
                onError={focusFirstError}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <Field
                            name="mobile"
                            label={t('Mobile number')}
                            error={errors.mobile}
                            hint={t(
                                'We will send a verification code to this number if it has an account.',
                            )}
                        >
                            <MobileInput required autoFocus />
                        </Field>

                        <SubmitButton
                            processing={processing}
                            className="w-full"
                            data-test="send-code-button"
                        >
                            {t('Send code')}
                        </SubmitButton>
                    </>
                )}
            </Form>

            <p className="mt-5 text-center text-sm text-muted-foreground">
                <TextLink href={login()}>{t('Back to log in')}</TextLink>
            </p>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
ForgotPassword.layout = (props: { translations?: Translations }) => ({
    title: translate(props.translations, 'Forgot password'),
    description: translate(
        props.translations,
        'Enter your mobile number to receive a verification code.',
    ),
});

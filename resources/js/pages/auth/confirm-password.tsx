import { Form, Head } from '@inertiajs/react';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import { Field } from '@/components/form/field';
import { PasswordInput } from '@/components/form/password-input';
import { SubmitButton } from '@/components/form/submit-button';
import { PasskeyVerify } from '@/features/auth/components/passkey-verify';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { store } from '@/routes/password/confirm';

/** Re-confirm the password (or a passkey) before a sensitive action. */
export default function ConfirmPassword() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Confirm password')} />

            <PasskeyVerify
                routes={{
                    options: confirmOptions(),
                    submit: confirmStore(),
                }}
                label={t('Confirm with passkey')}
                loadingLabel={t('Confirming...')}
                separator={t('Or confirm with password')}
            />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <Field
                            name="password"
                            label={t('Password')}
                            error={errors.password}
                        >
                            <PasswordInput
                                required
                                autoFocus
                                autoComplete="current-password"
                            />
                        </Field>

                        <SubmitButton
                            processing={processing}
                            className="w-full"
                            data-test="confirm-password-button"
                        >
                            {t('Confirm password')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
ConfirmPassword.layout = (props: { translations?: Translations }) => ({
    title: translate(props.translations, 'Confirm password'),
    description: translate(
        props.translations,
        'This is a secure area of the application. Please confirm your password before continuing.',
    ),
});

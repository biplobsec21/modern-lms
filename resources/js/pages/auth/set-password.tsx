import { Form, Head, Link, router } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { PasswordInput } from '@/components/form/password-input';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { PasswordRequirements } from '@/features/auth/components/password-requirements';
import { focusFirstError } from '@/lib/focus-first-error';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { logout } from '@/routes';
import { update } from '@/routes/password/set';

type Props = {
    /**
     * Password rules in the HTML `passwordrules` syntax, for example
     * `minlength: 12; required: lower; required: upper; required: digit;`.
     */
    passwordRules: string;
};

/**
 * First sign-in: the user replaces the temporary password an administrator
 * set. The server keeps them on this page until they do, so the only other
 * action offered is logging out.
 */
export default function SetPassword({ passwordRules }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Set a new password')} />

            <Form
                {...update.form()}
                resetOnError={['password', 'password_confirmation']}
                onError={focusFirstError}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Field
                                name="password"
                                label={t('New password')}
                                error={errors.password}
                                describedBy="password-requirements"
                            >
                                <PasswordInput
                                    required
                                    autoFocus
                                    autoComplete="new-password"
                                    passwordrules={passwordRules}
                                />
                            </Field>
                            <PasswordRequirements
                                id="password-requirements"
                                rules={passwordRules}
                                additional={[
                                    t('Different from your temporary password'),
                                ]}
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
                            data-test="set-password-button"
                        >
                            {t('Save password')}
                        </SubmitButton>
                    </>
                )}
            </Form>

            <div className="mt-4 text-center">
                <Button variant="ghost" size="sm" asChild>
                    <Link
                        href={logout()}
                        as="button"
                        onClick={() => router.flushAll()}
                        data-test="logout-button"
                    >
                        {t('Log out')}
                    </Link>
                </Button>
            </div>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
SetPassword.layout = (props: { translations?: Translations }) => ({
    title: translate(props.translations, 'Set a new password'),
    description: translate(
        props.translations,
        'Set a new password before you continue.',
    ),
});

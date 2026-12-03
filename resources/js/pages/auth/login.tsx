import { Form, Head } from '@inertiajs/react';
import { TextLink } from '@/components/common/text-link';
import { Field } from '@/components/form/field';
import { MobileInput } from '@/components/form/mobile-input';
import { PasswordInput } from '@/components/form/password-input';
import { SubmitButton } from '@/components/form/submit-button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { PasskeyVerify } from '@/features/auth/components/passkey-verify';
import { StatusMessage } from '@/features/auth/components/status-message';
import { TeamInvitationAlert } from '@/features/teams/components/team-invitation-alert';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import type { TeamInvitationContext } from '@/types';

type Props = {
    status?: string;
    canResetPassword: boolean;
    teamInvitation?: TeamInvitationContext | null;
};

export default function Login({
    status,
    canResetPassword,
    teamInvitation,
}: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Log in')} />

            {teamInvitation && (
                <TeamInvitationAlert
                    invitation={teamInvitation}
                    action="Log in"
                />
            )}

            <StatusMessage message={status} />

            <PasskeyVerify separator={t('Or continue with mobile number')} />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <Field
                            name="mobile"
                            label={t('Mobile number')}
                            error={errors.mobile}
                        >
                            <MobileInput required autoFocus />
                        </Field>

                        <Field
                            name="password"
                            label={t('Password')}
                            error={errors.password}
                            labelAction={
                                canResetPassword ? (
                                    <TextLink
                                        href={request()}
                                        className="text-xs"
                                    >
                                        {t('Forgot password?')}
                                    </TextLink>
                                ) : undefined
                            }
                        >
                            <PasswordInput
                                required
                                autoComplete="current-password"
                            />
                        </Field>

                        <div className="flex items-center gap-3">
                            <Checkbox id="remember" name="remember" />
                            <Label htmlFor="remember">{t('Remember me')}</Label>
                        </div>

                        <SubmitButton
                            processing={processing}
                            className="mt-2 w-full"
                            data-test="login-button"
                        >
                            {t('Log in')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
Login.layout = (props: { translations?: Translations }) => ({
    title: translate(props.translations, 'Log in to your account'),
    description: translate(
        props.translations,
        'Enter your mobile number and password to log in',
    ),
});

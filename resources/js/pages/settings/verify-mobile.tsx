import { Form, Head, Link } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { focusFirstError } from '@/lib/focus-first-error';
import { PasscodeField } from '@/features/otp/components/passcode-field';
import { ResendCodeButton } from '@/features/otp/components/resend-code-button';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { destroy, resend, update, verify } from '@/routes/mobile/change';
import { edit } from '@/routes/profile';

type Props = {
    /** The new number (E.164) the code was sent to. */
    mobile: string;
    codeLength: number;
    /** Seconds until another code may be requested; 0 means now. */
    resendAvailableIn: number;
};

/**
 * Changing the mobile number, step 2: the passcode sent to the new number.
 * The account keeps its current number until this succeeds; "Cancel" drops
 * the pending change.
 */
export default function VerifyMobile({
    mobile,
    codeLength,
    resendAvailableIn,
}: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Verify your new mobile number')} />

            <h1 className="sr-only">{t('Verify your new mobile number')}</h1>

            <div className="max-w-md space-y-5">
                <Heading
                    variant="small"
                    title={t('Verify your new mobile number')}
                    description={t(
                        'Your current number stays in use until you enter the code.',
                    )}
                />

                <Form
                    {...update.form()}
                    options={{ preserveScroll: true }}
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

                            <SubmitButton
                                processing={processing}
                                data-test="verify-mobile-button"
                            >
                                {t('Verify and change number')}
                            </SubmitButton>
                        </>
                    )}
                </Form>

                <div className="grid gap-3 sm:flex sm:items-center">
                    <ResendCodeButton
                        action={resend()}
                        availableIn={resendAvailableIn}
                    />

                    <Button variant="ghost" asChild>
                        <Link
                            href={destroy()}
                            as="button"
                            data-test="cancel-mobile-change-button"
                        >
                            {t('Cancel')}
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
VerifyMobile.layout = (props: { translations?: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Profile settings'),
            href: edit(),
        },
        {
            title: translate(
                props.translations,
                'Verify your new mobile number',
            ),
            href: verify(),
        },
    ],
});

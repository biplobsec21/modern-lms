import { Form } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { Field } from '@/components/form/field';
import { MobileInput } from '@/components/form/mobile-input';
import { PasswordInput } from '@/components/form/password-input';
import { SubmitButton } from '@/components/form/submit-button';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/mobile/change';

type ChangeMobileFormProps = {
    /** The number the user signs in with now. */
    currentMobile: string;
};

/**
 * Starts a mobile number change: the user confirms their password and the
 * server sends a code to the new number, then redirects to the verify page.
 * The account keeps its number until that code is entered.
 */
export function ChangeMobileForm({ currentMobile }: ChangeMobileFormProps) {
    const { t } = useTranslation();

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={t('Mobile number')}
                description={t('You sign in with this number.')}
            />

            <Form
                {...store.form()}
                options={{ preserveScroll: true }}
                resetOnError={['current_password']}
                className="grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        {/* Display only: no `name`, so it is never submitted. */}
                        <Field
                            id="current_mobile"
                            label={t('Current mobile number')}
                        >
                            <MobileInput
                                value={currentMobile}
                                readOnly
                                autoComplete="off"
                                placeholder=""
                            />
                        </Field>

                        <Field
                            name="mobile"
                            label={t('New mobile number')}
                            error={errors.mobile}
                            hint={t(
                                'Your number changes only after you enter the code we send to the new number.',
                            )}
                        >
                            <MobileInput required />
                        </Field>

                        <Field
                            name="current_password"
                            label={t('Current password')}
                            error={errors.current_password}
                        >
                            <PasswordInput
                                required
                                autoComplete="current-password"
                            />
                        </Field>

                        <div>
                            <SubmitButton
                                processing={processing}
                                data-test="change-mobile-button"
                            >
                                {t('Send verification code')}
                            </SubmitButton>
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}

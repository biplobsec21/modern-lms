import { Form } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useEffect, useRef, useState } from 'react';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/features/account/hooks/use-two-factor-auth';
import { useTranslation } from '@/hooks/use-translation';
import { confirm } from '@/routes/two-factor';

type TwoFactorVerificationStepProps = {
    onClose: () => void;
    onBack: () => void;
};

/** Confirms two-factor setup with a code from the authenticator app. */
export function TwoFactorVerificationStep({
    onClose,
    onBack,
}: TwoFactorVerificationStepProps) {
    const { t } = useTranslation();
    const [code, setCode] = useState<string>('');
    const pinInputContainerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        setTimeout(() => {
            pinInputContainerRef.current?.querySelector('input')?.focus();
        }, 0);
    }, []);

    return (
        <Form
            {...confirm.form()}
            onSuccess={() => onClose()}
            resetOnError
            resetOnSuccess
        >
            {({
                processing,
                errors,
            }: {
                processing: boolean;
                errors?: { confirmTwoFactorAuthentication?: { code?: string } };
            }) => (
                <div
                    ref={pinInputContainerRef}
                    className="relative w-full space-y-3"
                >
                    <Field
                        name="code"
                        label={t('Authentication code')}
                        error={errors?.confirmTwoFactorAuthentication?.code}
                        className="justify-items-center py-2"
                    >
                        <InputOTP
                            maxLength={OTP_MAX_LENGTH}
                            onChange={setCode}
                            disabled={processing}
                            pattern={REGEXP_ONLY_DIGITS}
                            autoFocus
                        >
                            <InputOTPGroup>
                                {Array.from(
                                    { length: OTP_MAX_LENGTH },
                                    (_, index) => (
                                        <InputOTPSlot
                                            key={index}
                                            index={index}
                                        />
                                    ),
                                )}
                            </InputOTPGroup>
                        </InputOTP>
                    </Field>

                    <div className="flex w-full space-x-5">
                        <Button
                            type="button"
                            variant="outline"
                            className="flex-1"
                            onClick={onBack}
                            disabled={processing}
                        >
                            {t('Back')}
                        </Button>
                        <SubmitButton
                            className="flex-1"
                            processing={processing}
                            disabled={code.length < OTP_MAX_LENGTH}
                        >
                            {t('Confirm')}
                        </SubmitButton>
                    </div>
                </div>
            )}
        </Form>
    );
}

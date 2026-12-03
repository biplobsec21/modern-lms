import { Field } from '@/components/form/field';
import { useTranslation } from '@/hooks/use-translation';
import { PasscodeInput } from '@/features/otp/components/passcode-input';

type PasscodeFieldProps = {
    /** Number of digits in the code. */
    length: number;
    /** Where the code was sent, as the server shows it (masked or in full). */
    mobile: string;
    error?: string;
    name?: string;
    autoFocus?: boolean;
};

/** "Verification code" field with a hint that says where the code went. */
export function PasscodeField({
    length,
    mobile,
    error,
    name = 'code',
    autoFocus = false,
}: PasscodeFieldProps) {
    const { t } = useTranslation();

    return (
        <Field
            name={name}
            label={t('Verification code')}
            error={error}
            hint={t('Enter the :count-digit code sent to :mobile', {
                count: length,
                // Isolated left-to-right so the number reads correctly in any
                // page direction.
                mobile: `⁦${mobile}⁩`,
            })}
        >
            <PasscodeInput length={length} required autoFocus={autoFocus} />
        </Field>
    );
}

import { useTranslation } from '@/hooks/use-translation';
import { describePasswordRules } from '@/features/auth/lib/describe-password-rules';

type PasswordRequirementsProps = {
    /** Referenced from the password field's `describedBy`. */
    id: string;
    /** Rules in the HTML `passwordrules` syntax, sent by the server. */
    rules: string;
    /** Requirements the rules string cannot express, already translated. */
    additional?: string[];
};

/**
 * The password rules as a readable list. Reference its `id` from the password
 * field (`<Field describedBy>`) so the list is read with the field.
 */
export function PasswordRequirements({
    id,
    rules,
    additional = [],
}: PasswordRequirementsProps) {
    const { t } = useTranslation();
    const requirements = [...describePasswordRules(rules, t), ...additional];

    return (
        <div id={id} className="text-xs text-muted-foreground">
            <p>{t('Password requirements')}</p>
            <ul className="mt-1 list-disc space-y-0.5 ps-4">
                {requirements.map((requirement) => (
                    <li key={requirement}>{requirement}</li>
                ))}
            </ul>
        </div>
    );
}

import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { LocaleOption } from '@/features/organizations/types';

export type LanguageSelectProps = {
    /** Set by `<Field>`; goes on the trigger so the label points at it. */
    id?: string;
    /** Set by `<Field>`; defaults to `locale`. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    /** Supported languages, labelled in their own language. */
    locales: LocaleOption[];
    defaultValue?: string;
};

/**
 * Interface language picker for use inside `<Field>`. Labels are in their
 * own language ("বাংলা"), so they are not translated.
 */
export function LanguageSelect({
    id,
    name = 'locale',
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    locales,
    defaultValue,
}: LanguageSelectProps) {
    return (
        <Select name={name} defaultValue={defaultValue} required>
            <SelectTrigger
                id={id}
                data-test="organization-locale"
                className="w-full"
                aria-invalid={ariaInvalid}
                aria-describedby={ariaDescribedBy}
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {locales.map((locale) => (
                    <SelectItem
                        key={locale.value}
                        value={locale.value}
                        lang={locale.value}
                    >
                        {locale.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

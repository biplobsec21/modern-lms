import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useTranslation } from '@/hooks/use-translation';
import type { RoleOption } from '@/types/roles';

export type RoleSelectProps = {
    /** Set by `<Field>`; goes on the trigger so the label points at it. */
    id?: string;
    /** Set by `<Field>`; defaults to `role`. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    /** The roles the server says may be chosen. The value is a role id. */
    roles: RoleOption[];
    defaultValue?: string;
    /** Called with the chosen role id. The select stays uncontrolled. */
    onValueChange?: (value: string) => void;
    required?: boolean;
    /** `data-test` hook on the trigger. */
    dataTest?: string;
};

/**
 * Role picker for use inside `<Field>`: the id and aria attributes go on the
 * trigger, the name on the select's hidden native input, which submits the
 * role's public id. Role names come translated from the server (templates)
 * or as entered (custom roles).
 */
export function RoleSelect({
    id,
    name = 'role',
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    roles,
    defaultValue,
    onValueChange,
    required = true,
    dataTest,
}: RoleSelectProps) {
    const { t } = useTranslation();

    return (
        <Select
            name={name}
            defaultValue={defaultValue}
            onValueChange={onValueChange}
            required={required}
        >
            <SelectTrigger
                id={id}
                data-test={dataTest}
                className="w-full"
                aria-invalid={ariaInvalid}
                aria-describedby={ariaDescribedBy}
            >
                <SelectValue placeholder={t('Choose a role')} />
            </SelectTrigger>
            <SelectContent>
                {roles.map((role) => (
                    <SelectItem key={role.id} value={role.id}>
                        {role.name}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { roleLabel } from '@/lib/role-label';
import type { AssignableRole } from '@/features/users/types';
import { useTranslation } from '@/hooks/use-translation';

export type RoleSelectProps = {
    /** Set by `<Field>`; goes on the trigger so the label points at it. */
    id?: string;
    /** Set by `<Field>`; defaults to `role`. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    roles: AssignableRole[];
    defaultValue?: string;
};

/**
 * Role picker limited to the roles the server says may be assigned. Use it
 * inside `<Field>`: the id and aria attributes go on the trigger, the name on
 * the select's hidden native input.
 */
export function RoleSelect({
    id,
    name = 'role',
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    roles,
    defaultValue,
}: RoleSelectProps) {
    const { t } = useTranslation();

    return (
        <Select name={name} defaultValue={defaultValue} required>
            <SelectTrigger
                id={id}
                className="w-full"
                aria-invalid={ariaInvalid}
                aria-describedby={ariaDescribedBy}
            >
                <SelectValue placeholder={t('Choose a role')} />
            </SelectTrigger>
            <SelectContent>
                {roles.map((role) => (
                    <SelectItem key={role.value} value={role.value}>
                        {roleLabel(t, role.value, role.label)}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

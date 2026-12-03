import { useId } from 'react';
import { Badge } from '@/components/ui/badge';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { PermissionGroupData } from '@/features/access/types';
import { useTranslation } from '@/hooks/use-translation';

export type PermissionChecklistProps = {
    /** Set by `<Field>`; goes on the group. */
    id?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    catalogue: PermissionGroupData[];
    /** Checked permission keys. */
    value: string[];
    onChange: (value: string[]) => void;
};

/**
 * The permission catalogue as grouped checkboxes (ROL-01). A permission the
 * signed-in user does not hold is disabled and keeps its current value: it
 * cannot be granted (ROL-06) and is not taken away by accident. Separate
 * permissions (ROL-07) are marked. Use it inside `<Field>`; the form submits
 * `value` itself, so the checkboxes have no names.
 */
export function PermissionChecklist({
    id,
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    catalogue,
    value,
    onChange,
}: PermissionChecklistProps) {
    const { t } = useTranslation();
    const generatedId = useId();
    const baseId = id ?? generatedId;

    const toggle = (key: string, checked: boolean) => {
        onChange(
            checked
                ? [...value.filter((item) => item !== key), key]
                : value.filter((item) => item !== key),
        );
    };

    return (
        <div
            id={baseId}
            role="group"
            aria-label={t('Permissions')}
            aria-invalid={ariaInvalid}
            aria-describedby={ariaDescribedBy}
            className="grid gap-3 md:grid-cols-2"
        >
            {catalogue.map((group) => (
                <fieldset
                    key={group.key}
                    data-test="permission-group"
                    className="min-w-0 rounded-lg border p-3"
                >
                    <legend className="px-1 text-xs font-semibold text-muted-foreground">
                        {group.label}
                    </legend>

                    <ul className="grid gap-2">
                        {group.permissions.map((permission) => {
                            const checkboxId = `${baseId}-${permission.key}`;

                            return (
                                <li
                                    key={permission.key}
                                    className="flex items-center gap-2"
                                >
                                    <Checkbox
                                        id={checkboxId}
                                        data-test="permission-checkbox"
                                        checked={value.includes(permission.key)}
                                        disabled={!permission.held}
                                        onCheckedChange={(checked) =>
                                            toggle(
                                                permission.key,
                                                checked === true,
                                            )
                                        }
                                    />
                                    <Label
                                        htmlFor={checkboxId}
                                        className="font-normal"
                                    >
                                        {permission.label}
                                    </Label>
                                    {permission.separate ? (
                                        <Badge variant="outline">
                                            {t('Separate')}
                                        </Badge>
                                    ) : null}
                                </li>
                            );
                        })}
                    </ul>
                </fieldset>
            ))}
        </div>
    );
}

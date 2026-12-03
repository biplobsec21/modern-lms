import { Check } from 'lucide-react';
import { Fragment, useId } from 'react';
import { Badge } from '@/components/ui/badge';
import type { PermissionGroupData } from '@/features/access/types';
import { useTranslation } from '@/hooks/use-translation';
import type { RoleOption } from '@/types/roles';

export type PermissionMatrixProps = {
    catalogue: PermissionGroupData[];
    roles: RoleOption[];
};

/**
 * Every role against every permission (ROL-12): permissions as rows grouped
 * by catalogue group, roles as columns. The permission column stays in view
 * while the grid scrolls sideways.
 */
export function PermissionMatrix({ catalogue, roles }: PermissionMatrixProps) {
    const { t } = useTranslation();
    const captionId = useId();
    const granted = new Map(
        roles.map((role) => [role.id, new Set(role.permissions)]),
    );

    return (
        <div
            data-slot="permission-matrix"
            className="flex min-w-0 flex-col overflow-hidden rounded-xl border bg-card text-card-foreground"
        >
            {/* Scrolls sideways inside the card; focusable so keyboard users
                can scroll it. */}
            <div
                role="region"
                aria-labelledby={captionId}
                tabIndex={0}
                className="overflow-x-auto"
            >
                <table className="w-full border-separate border-spacing-0 text-sm">
                    <caption id={captionId} className="sr-only">
                        {t('Permission matrix')}
                    </caption>
                    <thead>
                        <tr className="h-9 bg-muted/60">
                            <th
                                scope="col"
                                className="sticky start-0 z-10 border-e border-b bg-muted px-card text-start text-xs font-medium whitespace-nowrap text-muted-foreground"
                            >
                                {t('Permission')}
                            </th>
                            {roles.map((role) => (
                                <th
                                    key={role.id}
                                    scope="col"
                                    className="border-b px-2.5 py-1.5 text-center align-bottom text-xs font-medium text-foreground"
                                >
                                    <span className="flex flex-col items-center gap-1">
                                        <span className="whitespace-nowrap">
                                            {role.name}
                                        </span>
                                        {role.system ? null : (
                                            <Badge variant="outline">
                                                {t('Custom')}
                                            </Badge>
                                        )}
                                    </span>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {catalogue.map((group) => (
                            <Fragment key={group.key}>
                                <tr>
                                    <th
                                        scope="colgroup"
                                        colSpan={roles.length + 1}
                                        className="border-b bg-muted/30 px-card py-1.5 text-start text-xs font-semibold text-muted-foreground"
                                    >
                                        {group.label}
                                    </th>
                                </tr>
                                {group.permissions.map((permission) => (
                                    <tr
                                        key={permission.key}
                                        className="h-row hover:bg-muted/50"
                                    >
                                        <th
                                            scope="row"
                                            className="sticky start-0 z-10 border-e border-b bg-card px-card text-start font-normal whitespace-nowrap"
                                        >
                                            {permission.label}
                                            {permission.separate ? (
                                                <Badge
                                                    variant="outline"
                                                    className="ms-2"
                                                >
                                                    {t('Separate')}
                                                </Badge>
                                            ) : null}
                                        </th>
                                        {roles.map((role) =>
                                            granted
                                                .get(role.id)
                                                ?.has(permission.key) ? (
                                                <td
                                                    key={role.id}
                                                    className="border-b px-2.5 text-center"
                                                >
                                                    <Check
                                                        aria-hidden="true"
                                                        className="inline size-4 text-accent-strong"
                                                    />
                                                    <span className="sr-only">
                                                        {t('Granted')}
                                                    </span>
                                                </td>
                                            ) : (
                                                <td
                                                    key={role.id}
                                                    className="border-b px-2.5 text-center text-muted-foreground"
                                                >
                                                    <span aria-hidden="true">
                                                        —
                                                    </span>
                                                    <span className="sr-only">
                                                        {t('Not granted')}
                                                    </span>
                                                </td>
                                            ),
                                        )}
                                    </tr>
                                ))}
                            </Fragment>
                        ))}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

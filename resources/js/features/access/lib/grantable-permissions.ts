import type { PermissionGroupData } from '@/features/access/types';

/** The keys in `permissions` that the signed-in user holds and so may grant. */
export function grantablePermissions(
    catalogue: PermissionGroupData[],
    permissions: string[],
): string[] {
    const held = new Set(
        catalogue.flatMap((group) =>
            group.permissions
                .filter((permission) => permission.held)
                .map((permission) => permission.key),
        ),
    );

    return permissions.filter((key) => held.has(key));
}

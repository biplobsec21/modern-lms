import { usePage } from '@inertiajs/react';
import type { PermissionKey } from '@/types/roles';

/**
 * Permission keys the signed-in user holds in the current organization (the
 * shared `permissions` prop). For showing navigation and controls only: the
 * server authorizes every action again.
 */
export function usePermissions(): PermissionKey[] {
    return usePage().props.permissions;
}

/** Whether the signed-in user holds `key` in the current organization. */
export function usePermission(key: PermissionKey): boolean {
    return usePermissions().includes(key);
}

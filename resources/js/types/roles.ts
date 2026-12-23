/*
 * Roles and permissions as every page sees them (openspec:
 * roles-and-permissions). Shared because the users, organization and access
 * features all show or pick roles.
 */

/** Permission keys (`App\Enums\Permission`). */
export type PermissionKey =
    | 'organization:update'
    | 'period:manage'
    | 'feature:manage'
    | 'member:manage'
    | 'invitation:create'
    | 'invitation:cancel'
    | 'user:view'
    | 'user:create'
    | 'user:reset-password'
    | 'user:update-mobile'
    | 'role-assignment:manage'
    | 'role:manage'
    | 'access:view-matrix'
    | 'audit:view'
    | 'audit:export'
    | 'course:view'
    | 'course:author'
    | 'course:manage'
    | 'program:manage'
    | 'resource:view'
    | 'resource:author'
    | 'resource:manage';

/**
 * A role as `App\Data\RoleOption` sends it. Template names are already
 * translated; custom names are organization content and shown as entered.
 * `permissions` is empty when the page sends roles without permissions.
 */
export type RoleOption = {
    /** Public id of the role. */
    id: string;
    name: string;
    system: boolean;
    permissions: string[];
};

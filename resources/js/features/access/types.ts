import type { RoleOption } from '@/types/roles';

/** Types for the role pages (openspec: roles-and-permissions, ROL-01, ROL-12). */

/** One permission in the catalogue, as `App\Data\PermissionCatalogue` sends it. */
export type PermissionItem = {
    key: string;
    /** Translated. */
    label: string;
    /** Never bundled into a broader permission; chosen on its own (ROL-07). */
    separate: boolean;
    /** The signed-in user holds it, so may grant it. */
    held: boolean;
};

export type PermissionGroupData = {
    key: string;
    /** Translated. */
    label: string;
    permissions: PermissionItem[];
};

/** A row of the roles list. */
export type RoleListItem = RoleOption & {
    /** Number of people holding the role in this organization. */
    holders: number;
    /** Custom role the signed-in user may edit and delete. */
    canEdit: boolean;
};

/** The role on its edit page. */
export type EditableRole = RoleOption & {
    holders: number;
};

export type RolesAbilities = {
    create: boolean;
    viewMatrix: boolean;
};

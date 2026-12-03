import type { MembershipStatus } from '@/types/organizations';
import type { PaginationMeta } from '@/types/pagination';
import type { RoleOption } from '@/types/roles';

/** Types for the user administration pages (openspec: mobile-login-demo-users). */

/** One user of the organization, as `UserController::present()` sends it. */
export type ManagedUser = {
    publicId: string;
    name: string;
    /** E.164, e.g. "+8801712345678". */
    mobile: string;
    email: string | null;
    /** The roles held in this organization, without permissions. */
    roles: RoleOption[];
    /** Membership status in this organization. */
    status: MembershipStatus;
    must_change_password: boolean;
    /** ISO 8601, or null when the user has never signed in. */
    first_signed_in_at: string | null;
    /** ISO 8601. */
    created_at: string | null;
    is_self: boolean;
};

/** What the signed-in user may do. Per-user on the edit page. */
export type UserAbilities = {
    view: boolean;
    create: boolean;
    manageRoles: boolean;
    resetPassword: boolean;
    updateMobile: boolean;
};

export type PaginatedUsers = {
    data: ManagedUser[];
    meta: PaginationMeta;
};

export type UserFilters = {
    search: string;
};

/** Flashed by the create-user route when the number already has an account that may be invited instead. */
export type ExistingAccountFlash = {
    /** E.164. */
    mobile: string;
};

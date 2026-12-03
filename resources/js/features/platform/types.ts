import type { PaginationMeta } from '@/types/pagination';

/** Types for the platform console's organization pages (ORG-01, PRV-16). */

/** An organization's lifecycle status (`App\Enums\OrganizationStatus`). */
export type PlatformOrganizationStatus = 'active' | 'suspended' | 'archived';

/**
 * One organization as `Platform\OrganizationController::present()` sends it:
 * counts only, never member names or data inside the organization.
 */
export type PlatformOrganization = {
    publicId: string;
    name: string;
    slug: string;
    status: PlatformOrganizationStatus;
    /** Translated by the server. */
    statusLabel: string;
    /** ISO 8601, or null when the status never changed. */
    statusChangedAt: string | null;
    activeOwners: number;
    activeMembers: number;
    /** ISO 8601. */
    createdAt: string | null;
};

export type PaginatedPlatformOrganizations = {
    data: PlatformOrganization[];
    meta: PaginationMeta;
};

export type PlatformOrganizationFilters = {
    search: string;
    status: PlatformOrganizationStatus | null;
};

/** A status the list can be filtered by, labelled by the server. */
export type PlatformStatusOption = {
    value: PlatformOrganizationStatus;
    label: string;
};

/** What the signed-in staff member may do in the console. */
export type PlatformOrganizationAbilities = {
    create: boolean;
    changeStatus: boolean;
};

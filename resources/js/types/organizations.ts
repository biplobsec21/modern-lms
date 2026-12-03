import type { RoleOption } from '@/types/roles';

/** A role the signed-in user holds in an organization. */
export type HeldOrganizationRole = {
    name: string;
    label: string;
    system: boolean;
};

/**
 * An organization as the shared `currentOrganization` and `organizations`
 * props send it (`App\Data\UserOrganization`). Public identifiers only.
 */
export type UserOrganization = {
    publicId: string;
    name: string;
    slug: string;
    /** The roles the user holds there (none when not an active member). */
    roles: HeldOrganizationRole[];
    isCurrent?: boolean | null;
};

/** The organization on its settings page. */
export type OrganizationSummary = {
    publicId: string;
    name: string;
    slug: string;
};

export type OrganizationMember = {
    publicId: string;
    name: string;
    email: string | null;
    /** Sent without permissions. */
    roles: RoleOption[];
    /** The signed-in user may remove this member. */
    canRemove: boolean;
};

export type OrganizationInvitation = {
    code: string;
    email: string;
    /** The role offered (without permissions), or null when it is gone. */
    role: RoleOption | null;
    created_at: string | null;
};

/** The invitation a signed-out visitor follows to the login page. */
export type OrganizationInvitationContext = {
    code: string;
    organizationName: string;
};

export type DashboardInvitation = {
    code: string;
    inviterName: string;
    organization: {
        name: string;
        slug: string;
    };
};

/** What the signed-in user may do on the organization settings page. */
export type OrganizationAbilities = {
    update: boolean;
    inviteMember: boolean;
    cancelInvitation: boolean;
    removeMember: boolean;
};

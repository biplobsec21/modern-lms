export type OrganizationRole = 'owner' | 'admin' | 'member';

/**
 * An organization as the shared `currentOrganization` and `organizations`
 * props send it (`App\Data\UserOrganization`). Public identifiers only.
 */
export type UserOrganization = {
    publicId: string;
    name: string;
    slug: string;
    role: OrganizationRole | null;
    roleLabel: string | null;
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
    role: OrganizationRole;
    role_label: string;
};

export type OrganizationInvitation = {
    code: string;
    email: string;
    role: OrganizationRole;
    role_label: string;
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

export type OrganizationPermissions = {
    canUpdateOrganization: boolean;
    canUpdateMember: boolean;
    canRemoveMember: boolean;
    canCreateInvitation: boolean;
    canCancelInvitation: boolean;
};

export type RoleOption = {
    value: OrganizationRole;
    label: string;
};

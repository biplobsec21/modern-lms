import type { ComponentType, ReactNode } from 'react';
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
    /** IANA time zone, e.g. "Asia/Dhaka". Dates on screen are shown in it. */
    timezone: string;
    /** Interface language code, e.g. "bn". */
    locale: string;
    isCurrent?: boolean | null;
    /** A signed, short-lived link to the logo, or null when it has none. */
    logoUrl: string | null;
};

export type OrganizationMarkProps = {
    organization: Pick<UserOrganization, 'name' | 'logoUrl'>;
    /** Size and shape of the mark, e.g. "size-8 rounded-lg". */
    className?: string;
    /** Shown instead of the initials when there is no logo. */
    fallback?: ReactNode;
    /** Alternative text of the logo. Decorative (empty) by default. */
    alt?: string;
};

/**
 * Renders an organization's logo or initials. The app shell receives it as a
 * prop from the layouts, because `components/` does not import `features/`.
 */
export type OrganizationMarkComponent = ComponentType<OrganizationMarkProps>;

/** The organization on its settings page. */
export type OrganizationSummary = {
    publicId: string;
    name: string;
    slug: string;
};

/** A person's membership status in one organization. */
export type MembershipStatus = 'active' | 'suspended';

export type OrganizationMember = {
    publicId: string;
    name: string;
    email: string | null;
    /** Sent without permissions. */
    roles: RoleOption[];
    /** Suspended members are listed too. */
    status: MembershipStatus;
    /** The signed-in user may remove this member. */
    canRemove: boolean;
    /** The signed-in user may suspend this (active) member. */
    canSuspend: boolean;
    /** The signed-in user may reinstate this (suspended) member. */
    canReinstate: boolean;
};

/**
 * A pending invitation as the organization sees it. It is addressed to an
 * existing account by mobile number; the secret code never reaches
 * organization pages, so it is named by its public id.
 */
export type OrganizationInvitation = {
    publicId: string;
    /** E.164, e.g. "+8801712345678". */
    mobile: string;
    /** The role offered (without permissions), or null when it is gone. */
    role: RoleOption | null;
    /** ISO 8601. */
    createdAt: string | null;
    /** ISO 8601. */
    expiresAt: string | null;
    expired: boolean;
};

/** The invitation a signed-out visitor follows to the login page. */
export type OrganizationInvitationContext = {
    code: string;
    organizationName: string;
};

/**
 * An invitation waiting for the signed-in user (`App\Data\PendingInvitation`),
 * sent on the dashboard and no-organization pages. Only the invitee receives
 * the code.
 */
export type PendingInvitation = {
    code: string;
    inviterName: string;
    organization: {
        name: string;
        slug: string;
    };
    /** Name of the role offered, or null when it is gone. */
    role: string | null;
    /** ISO 8601. */
    expiresAt: string | null;
};

/** What the signed-in user may do on the organization settings page. */
export type OrganizationAbilities = {
    update: boolean;
    inviteMember: boolean;
    cancelInvitation: boolean;
    removeMember: boolean;
    suspendMember: boolean;
};

/** Types for the support access pages (PRV-16). */

/** A support grant read against the clock (`App\Enums\SupportGrantState`). */
export type SupportGrantState =
    | 'pending'
    | 'lapsed'
    | 'active'
    | 'expired'
    | 'denied'
    | 'cancelled'
    | 'ended';

/**
 * One of the signed-in staff member's own grants, as
 * `Platform\SupportGrantController::present()` sends it.
 */
export type StaffSupportGrant = {
    publicId: string;
    organization: {
        name: string;
        slug: string;
        /** IANA time zone; the grant's times are shown in it. */
        timezone: string;
    };
    reason: string;
    hours: number;
    state: SupportGrantState;
    /** Translated by the server. */
    stateLabel: string;
    /** ISO 8601. */
    requestedAt: string;
    startsAt: string | null;
    endsAt: string | null;
    endedAt: string | null;
    /** The owner's note when they denied the request. */
    decisionNote: string | null;
    /** Active: the organization's pages can be opened. */
    canOpen: boolean;
    /** Pending or active: it can be cancelled or given up. */
    canCancel: boolean;
};

/**
 * A grant on the organization's Support access page, as
 * `Organizations\SupportAccessController::present()` sends it. People are
 * named only.
 */
export type OrganizationSupportGrant = {
    publicId: string;
    requester: string;
    reason: string;
    hours: number;
    state: SupportGrantState;
    /** Translated by the server. */
    stateLabel: string;
    /** ISO 8601. */
    requestedAt: string;
    decidedBy: string | null;
    decidedAt: string | null;
    decisionNote: string | null;
    startsAt: string | null;
    endsAt: string | null;
    endedAt: string | null;
    endedBy: string | null;
    /** Translated by the server. */
    endReason: string | null;
    can: {
        approve: boolean;
        deny: boolean;
        end: boolean;
    };
};

/** What the signed-in member may do on the Support access page. */
export type SupportAccessAbilities = {
    decide: boolean;
};

/**
 * The shared `supportVisit` prop: set while platform staff look at an
 * organization read-only under an approved support grant (PRV-16).
 */
export type SupportVisit = {
    /** Public id of the grant. */
    grant: string;
    organizationName: string;
    /** IANA time zone of the visited organization. */
    timezone: string;
    /** ISO 8601 end of the grant, or null when it has none. */
    endsAt: string | null;
    /** Name of the staff member who requested the grant. */
    requester: string;
};

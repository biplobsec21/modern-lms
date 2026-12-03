/** An organization's lifecycle status, set by platform operators. */
export type OrganizationStatus = 'active' | 'suspended' | 'archived';

/** The organization's profile on its settings page (ORG-02). */
export type OrganizationProfile = {
    name: string;
    contactEmail: string | null;
    /** E.164, e.g. "+8801712345678". */
    contactPhone: string | null;
    contactAddress: string | null;
    /** IANA time zone, e.g. "Asia/Dhaka". */
    timezone: string;
    /** Interface language code, one of the `locales` values. */
    locale: string;
    /** Read-only here. */
    status: OrganizationStatus;
    /** The logo in use, or null when the initials are shown (ORG-09). */
    logo: OrganizationLogo | null;
};

/** The organization's logo in use. */
export type OrganizationLogo = {
    /** A signed, short-lived link to the image. */
    url: string;
    /** The file name as it was uploaded. */
    name: string;
};

/** A supported interface language, labelled in its own language. */
export type LocaleOption = {
    value: string;
    label: string;
};

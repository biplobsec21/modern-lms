import type { FeatureKey } from '@/types/features';

/*
 * Types for the feature flag pages (ORG-11; openspec: feature-flags). Labels
 * and summaries are translated by the server.
 */

export type { FeatureKey };

/**
 * An optional module as `platform/features/index` sends it
 * (`App\Data\PlatformFeatureRow`).
 */
export type PlatformFeatureRow = {
    key: FeatureKey;
    label: string;
    summary: string;
    /** Requirement ids from the specification, e.g. "ORG-11". */
    requirements: string[];
    catalogueDefault: boolean;
    /** The platform default in force: what the platform set, else the catalogue default. */
    enabled: boolean;
    locked: boolean;
    /** False while the module is not built. */
    available: boolean;
    /** Never offered to organizations. */
    platformOnly: boolean;
};

/** Where an organization's state of a module comes from. */
export type OrganizationFeatureSource =
    | 'platform-lock'
    | 'organization-choice'
    | 'platform-default'
    | 'catalogue-default';

/**
 * An optional module as `organizations/features` sends it
 * (`App\Data\OrganizationFeatureRow`).
 */
export type OrganizationFeatureRow = {
    key: FeatureKey;
    label: string;
    summary: string;
    enabled: boolean;
    source: OrganizationFeatureSource;
    /** The platform manages it; the organization cannot change it. */
    locked: boolean;
};

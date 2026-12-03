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

/** A queue the workers take jobs from, in priority order. */
export type PlatformQueueName =
    | 'assessments'
    | 'notifications'
    | 'default'
    | 'bulk';

/** One queue as `Platform\QueueController` sends it. */
export type PlatformQueue = {
    name: PlatformQueueName;
    /** Jobs waiting to run. */
    pending: number;
    /** Estimated wait in seconds, or null when not measured yet. */
    waitSeconds: number | null;
};

/** Whether workers run and how full each queue is. */
export type PlatformQueueStatus = {
    workersRunning: boolean;
    queues: PlatformQueue[];
};

/**
 * One failed job: names and times only, never its payload or exception
 * message.
 */
export type PlatformFailedJob = {
    uuid: string;
    /** Short class name, e.g. "SendOtpSms". */
    job: string;
    queue: string;
    /** Organization slug, or null when the job belongs to none. */
    organization: string | null;
    /** ISO 8601. */
    failedAt: string;
    /** Short exception class, or null when unknown. */
    exception: string | null;
};

/** Newest first, 25 per page. */
export type PaginatedPlatformFailedJobs = {
    data: PlatformFailedJob[];
    meta: PaginationMeta;
};

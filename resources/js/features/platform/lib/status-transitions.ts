import type { PlatformOrganizationStatus } from '@/features/platform/types';

/**
 * Status changes a platform administrator may make, mirroring
 * `OrganizationStatus::canMoveTo()`. Only offers choices; the server checks
 * the change again.
 */
const transitions: Record<
    PlatformOrganizationStatus,
    PlatformOrganizationStatus[]
> = {
    active: ['suspended', 'archived'],
    suspended: ['active', 'archived'],
    archived: ['active'],
};

export function allowedStatusTargets(
    status: PlatformOrganizationStatus,
): PlatformOrganizationStatus[] {
    return transitions[status];
}

/** Suspending and archiving must say why; reactivating need not. */
export function statusNeedsReason(target: PlatformOrganizationStatus): boolean {
    return target !== 'active';
}

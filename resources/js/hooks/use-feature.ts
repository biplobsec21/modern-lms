import { usePage } from '@inertiajs/react';
import type { FeatureKey } from '@/types/features';

/**
 * Keys of the optional modules that are on in the current organization (the
 * shared `features` prop; empty outside an organization). For showing
 * navigation and controls only: a module's routes refuse on their own while
 * it is off.
 */
export function useFeatures(): FeatureKey[] {
    return usePage().props.features;
}

/** Whether the optional module `key` is on in the current organization. */
export function useFeature(key: FeatureKey): boolean {
    return useFeatures().includes(key);
}

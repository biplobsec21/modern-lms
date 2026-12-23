import type { ResourceVersion } from '@/features/resources/types';

/**
 * The version a resource offers now. The server marks exactly one; the
 * newest stands in should that ever be missing.
 */
export function currentVersion(
    versions: ResourceVersion[],
): ResourceVersion | null {
    return versions.find((version) => version.current) ?? versions[0] ?? null;
}

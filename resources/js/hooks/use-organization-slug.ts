import { usePage } from '@inertiajs/react';

/**
 * Slug of the current organization for `/{organization}/...` links. The
 * pages that use it are only reachable inside an organization; the slug is
 * used for building URLs only, the server decides the tenant from the route.
 */
export function useOrganizationSlug(): string {
    return usePage().props.currentOrganization?.slug ?? '';
}

import { usePage } from '@inertiajs/react';

/**
 * Slug of the current organization for `/{current_team}/users/...` links.
 * The users pages are only reachable with a current team; the slug is used
 * for building URLs only, the server decides the tenant from the route.
 */
export function useTeamSlug(): string {
    return usePage().props.currentTeam?.slug ?? '';
}

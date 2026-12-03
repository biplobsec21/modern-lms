import { router, usePage } from '@inertiajs/react';
import { switchMethod } from '@/routes/teams';
import type { Team } from '@/types';

/**
 * Switches the current team, then stays on the same page for the new team
 * when the URL contains the old team's slug, or reloads otherwise.
 */
export function useSwitchTeam(): (team: Team) => void {
    const currentTeam = usePage().props.currentTeam;

    return (team: Team) => {
        const previousTeamSlug = currentTeam?.slug;

        router.visit(switchMethod(team.slug), {
            onFinish: () => {
                if (!previousTeamSlug || typeof window === 'undefined') {
                    router.reload();

                    return;
                }

                const currentUrl = `${window.location.pathname}${window.location.search}${window.location.hash}`;
                const segment = `/${previousTeamSlug}`;

                if (currentUrl.includes(segment)) {
                    router.visit(currentUrl.replace(segment, `/${team.slug}`), {
                        replace: true,
                    });

                    return;
                }

                router.reload();
            },
        });
    };
}

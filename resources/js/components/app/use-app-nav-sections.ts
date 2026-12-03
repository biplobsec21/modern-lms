import { usePage } from '@inertiajs/react';
import {
    LayoutGrid,
    Palette,
    Settings,
    ShieldCheck,
    UserRound,
    Users,
    UsersRound,
} from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { index as teamsIndex } from '@/routes/teams';
import { index as usersIndex } from '@/routes/users';
import type { NavSection } from '@/types';

/** The sidebar's sections and entries for the signed-in user. */
export function useAppNavSections(): NavSection[] {
    const { currentTeam } = usePage().props;
    const { t } = useTranslation();
    const dashboardUrl = currentTeam ? dashboard(currentTeam.slug) : '/';
    // Only owners and administrators manage users. This hides the link; the
    // server enforces access (`ViewUsers` permission).
    const canManageUsers =
        currentTeam?.role === 'owner' || currentTeam?.role === 'admin';

    return [
        {
            label: t('Menu'),
            items: [
                {
                    title: t('Dashboard'),
                    href: dashboardUrl,
                    icon: LayoutGrid,
                },
                ...(currentTeam && canManageUsers
                    ? [
                          {
                              title: t('Users'),
                              href: usersIndex(currentTeam.slug),
                              icon: UsersRound,
                          },
                      ]
                    : []),
            ],
        },
        {
            label: t('General'),
            items: [
                {
                    title: t('Settings'),
                    href: editProfile(),
                    icon: Settings,
                    items: [
                        {
                            title: t('Profile'),
                            href: editProfile(),
                            icon: UserRound,
                        },
                        {
                            title: t('Security'),
                            href: editSecurity(),
                            icon: ShieldCheck,
                        },
                        {
                            title: t('Teams'),
                            href: teamsIndex(),
                            icon: Users,
                        },
                        {
                            title: t('Appearance'),
                            href: editAppearance(),
                            icon: Palette,
                        },
                    ],
                },
            ],
        },
    ];
}

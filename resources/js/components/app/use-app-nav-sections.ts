import { usePage } from '@inertiajs/react';
import {
    Building2,
    LayoutGrid,
    Palette,
    ScrollText,
    Settings,
    ShieldCheck,
    UserRound,
    UsersRound,
} from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { index as auditIndex } from '@/routes/organization/audit';
import { edit as editOrganization } from '@/routes/organization/settings';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { index as usersIndex } from '@/routes/users';
import type { NavSection } from '@/types';

/** The sidebar's sections and entries for the signed-in user. */
export function useAppNavSections(): NavSection[] {
    const { currentOrganization } = usePage().props;
    const { t } = useTranslation();
    const dashboardUrl = currentOrganization
        ? dashboard(currentOrganization.slug)
        : '/';
    // Only owners and administrators manage users and read the audit log.
    // This hides the links; the server enforces access (`ViewUsers`,
    // `ViewAudit` permissions).
    const canManageUsers =
        currentOrganization?.role === 'owner' ||
        currentOrganization?.role === 'admin';

    return [
        {
            label: t('Menu'),
            items: [
                {
                    title: t('Dashboard'),
                    href: dashboardUrl,
                    icon: LayoutGrid,
                },
                ...(currentOrganization && canManageUsers
                    ? [
                          {
                              title: t('Users'),
                              href: usersIndex(currentOrganization.slug),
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
                        ...(currentOrganization
                            ? [
                                  {
                                      title: t('Organization'),
                                      href: editOrganization(
                                          currentOrganization.slug,
                                      ),
                                      icon: Building2,
                                  },
                              ]
                            : []),
                        ...(currentOrganization && canManageUsers
                            ? [
                                  {
                                      title: t('Audit log'),
                                      href: auditIndex(
                                          currentOrganization.slug,
                                      ),
                                      icon: ScrollText,
                                  },
                              ]
                            : []),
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

import { usePage } from '@inertiajs/react';
import {
    Building2,
    CalendarRange,
    KeyRound,
    LayoutGrid,
    Palette,
    ScrollText,
    Settings,
    ShieldCheck,
    UserRound,
    UsersRound,
} from 'lucide-react';
import { usePermissions } from '@/hooks/use-permission';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { index as auditIndex } from '@/routes/organization/audit';
import { index as periodsIndex } from '@/routes/organization/periods';
import { index as rolesIndex } from '@/routes/organization/roles';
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
    // Entries follow the permissions held in the current organization. This
    // only hides links; the server authorizes every page again.
    const permissions = usePermissions();
    const canViewUsers = permissions.includes('user:view');
    const canViewRoles =
        permissions.includes('role:manage') ||
        permissions.includes('access:view-matrix');
    const canViewAudit = permissions.includes('audit:view');
    const canManagePeriods = permissions.includes('period:manage');

    return [
        {
            label: t('Menu'),
            items: [
                {
                    title: t('Dashboard'),
                    href: dashboardUrl,
                    icon: LayoutGrid,
                },
                ...(currentOrganization && canViewUsers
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
                        ...(currentOrganization && canManagePeriods
                            ? [
                                  {
                                      title: t('Periods'),
                                      href: periodsIndex(
                                          currentOrganization.slug,
                                      ),
                                      icon: CalendarRange,
                                  },
                              ]
                            : []),
                        ...(currentOrganization && canViewRoles
                            ? [
                                  {
                                      title: t('Roles'),
                                      href: rolesIndex(
                                          currentOrganization.slug,
                                      ),
                                      icon: KeyRound,
                                  },
                              ]
                            : []),
                        ...(currentOrganization && canViewAudit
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

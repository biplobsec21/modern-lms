import { usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    Building,
    CalendarRange,
    GraduationCap,
    Headset,
    KeyRound,
    LayoutGrid,
    Library,
    ListOrdered,
    Palette,
    ScrollText,
    Settings,
    ShieldCheck,
    ToggleRight,
    UserRound,
    UsersRound,
} from 'lucide-react';
import { useCanViewSupportAccess } from '@/hooks/use-can-view-support-access';
import { usePermissions } from '@/hooks/use-permission';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { index as auditIndex } from '@/routes/organization/audit';
import { index as coursesIndex } from '@/routes/organization/courses';
import { index as featuresIndex } from '@/routes/organization/features';
import { index as periodsIndex } from '@/routes/organization/periods';
import { index as programsIndex } from '@/routes/organization/programs';
import { index as resourcesIndex } from '@/routes/organization/resources';
import { index as rolesIndex } from '@/routes/organization/roles';
import { edit as editOrganization } from '@/routes/organization/settings';
import { index as supportAccessIndex } from '@/routes/organization/support-access';
import { index as platformFeaturesIndex } from '@/routes/platform/features';
import { index as platformOrganizationsIndex } from '@/routes/platform/organizations';
import { index as platformQueuesIndex } from '@/routes/platform/queues';
import { index as platformSupportIndex } from '@/routes/platform/support';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { index as usersIndex } from '@/routes/users';
import type { NavSection } from '@/types';

/** The sidebar's sections and entries for the signed-in user. */
export function useAppNavSections(): NavSection[] {
    const { currentOrganization, auth, supportVisit } = usePage().props;
    const { t } = useTranslation();
    const dashboardUrl = currentOrganization
        ? dashboard(currentOrganization.slug)
        : '/';
    // Entries follow the permissions held in the current organization. This
    // only hides links; the server authorizes every page again.
    const permissions = usePermissions();
    const canViewUsers = permissions.includes('user:view');
    const canViewCourses = permissions.includes('course:view');
    const canViewResources = permissions.includes('resource:view');
    const canViewRoles =
        permissions.includes('role:manage') ||
        permissions.includes('access:view-matrix');
    const canViewAudit = permissions.includes('audit:view');
    const canManagePeriods = permissions.includes('period:manage');
    const canManageFeatures = permissions.includes('feature:manage');
    const canViewSupportAccess = useCanViewSupportAccess();
    // The platform console (outside every organization) for platform staff.
    const isPlatformStaff = Boolean(auth.user?.platformRole);
    // Queues and features are for platform administrators only, not platform
    // support.
    const isPlatformAdministrator = auth.user?.platformRole === 'administrator';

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
        // Courses, the programs built from them (CRS-01, CRS-03) and the
        // resource library (RES-04), each for those who may view it.
        ...(currentOrganization && (canViewCourses || canViewResources)
            ? [
                  {
                      label: t('Learning'),
                      items: [
                          ...(canViewCourses
                              ? [
                                    {
                                        title: t('Courses'),
                                        href: coursesIndex(
                                            currentOrganization.slug,
                                        ),
                                        icon: BookOpen,
                                    },
                                    {
                                        title: t('Programs'),
                                        href: programsIndex(
                                            currentOrganization.slug,
                                        ),
                                        icon: GraduationCap,
                                    },
                                ]
                              : []),
                          ...(canViewResources
                              ? [
                                    {
                                        title: t('Resources'),
                                        href: resourcesIndex(
                                            currentOrganization.slug,
                                        ),
                                        icon: Library,
                                    },
                                ]
                              : []),
                      ],
                  },
              ]
            : []),
        ...(isPlatformStaff
            ? [
                  {
                      label: t('Platform'),
                      items: [
                          {
                              title: t('Organizations'),
                              href: platformOrganizationsIndex(),
                              icon: Building,
                          },
                          {
                              title: t('Support access'),
                              href: platformSupportIndex(),
                              icon: Headset,
                          },
                          ...(isPlatformAdministrator
                              ? [
                                    {
                                        title: t('Queues'),
                                        href: platformQueuesIndex(),
                                        icon: ListOrdered,
                                    },
                                    {
                                        title: t('Features'),
                                        href: platformFeaturesIndex(),
                                        icon: ToggleRight,
                                    },
                                ]
                              : []),
                      ],
                  },
              ]
            : []),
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
                        // A support visit sees no organization settings.
                        ...(currentOrganization && !supportVisit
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
                        ...(currentOrganization && canManageFeatures
                            ? [
                                  {
                                      title: t('Features'),
                                      href: featuresIndex(
                                          currentOrganization.slug,
                                      ),
                                      icon: ToggleRight,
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
                        ...(currentOrganization && canViewSupportAccess
                            ? [
                                  {
                                      title: t('Support access'),
                                      href: supportAccessIndex(
                                          currentOrganization.slug,
                                      ),
                                      icon: Headset,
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

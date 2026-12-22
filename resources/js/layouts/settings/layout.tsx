import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { Heading } from '@/components/common/heading';
import { useCanViewSupportAccess } from '@/hooks/use-can-view-support-access';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { usePermission } from '@/hooks/use-permission';
import { useTranslation } from '@/hooks/use-translation';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { index as featuresIndex } from '@/routes/organization/features';
import { index as periodsIndex } from '@/routes/organization/periods';
import { edit as editOrganization } from '@/routes/organization/settings';
import { index as supportAccessIndex } from '@/routes/organization/support-access';
import { verify as verifyMobile } from '@/routes/mobile/change';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { t } = useTranslation();
    const { currentOrganization, supportVisit } = usePage().props;
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    // Hides the link only; the server authorizes the page again.
    const canManagePeriods = usePermission('period:manage');
    const canManageFeatures = usePermission('feature:manage');
    const canViewSupportAccess = useCanViewSupportAccess();

    // `alsoFor`: sub-pages that belong to an item (verifying a new mobile
    // number is part of the profile settings). The organization, periods and
    // features entries need an organization to point at; a support visit sees
    // no organization settings.
    const sidebarNavItems: (NavItem & { alsoFor?: NavItem['href'][] })[] = [
        { title: t('Profile'), href: edit(), alsoFor: [verifyMobile()] },
        { title: t('Security'), href: editSecurity() },
        ...(currentOrganization && !supportVisit
            ? [
                  {
                      title: t('Organization'),
                      href: editOrganization(currentOrganization.slug),
                  },
              ]
            : []),
        ...(currentOrganization && canManagePeriods
            ? [
                  {
                      title: t('Periods'),
                      href: periodsIndex(currentOrganization.slug),
                  },
              ]
            : []),
        ...(currentOrganization && canManageFeatures
            ? [
                  {
                      title: t('Features'),
                      href: featuresIndex(currentOrganization.slug),
                  },
              ]
            : []),
        ...(currentOrganization && canViewSupportAccess
            ? [
                  {
                      title: t('Support access'),
                      href: supportAccessIndex(currentOrganization.slug),
                  },
              ]
            : []),
        { title: t('Appearance'), href: editAppearance() },
    ];

    return (
        <div className="w-full">
            <Heading
                title={t('Settings')}
                description={t('Manage your profile and account settings')}
            />

            <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:gap-6">
                <aside className="lg:w-44 lg:shrink-0">
                    <nav
                        className="flex flex-row flex-wrap gap-1 lg:flex-col"
                        aria-label={t('Settings')}
                    >
                        {sidebarNavItems.map((item) => {
                            const isCurrent =
                                isCurrentOrParentUrl(item.href) ||
                                (item.alsoFor ?? []).some((href) =>
                                    isCurrentUrl(href),
                                );

                            return (
                                <Link
                                    key={toUrl(item.href)}
                                    href={item.href}
                                    aria-current={
                                        isCurrentUrl(item.href)
                                            ? 'page'
                                            : isCurrent
                                              ? 'true'
                                              : undefined
                                    }
                                    className={cn(
                                        'flex h-control items-center rounded-lg border px-2.5 text-sm transition-colors',
                                        isCurrent
                                            ? 'border-border bg-card font-semibold text-foreground'
                                            : 'border-transparent font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground',
                                    )}
                                >
                                    {item.title}
                                </Link>
                            );
                        })}
                    </nav>
                </aside>

                <div className="min-w-0 flex-1 rounded-xl border border-border bg-card p-card sm:p-6 lg:max-w-2xl">
                    <section className="max-w-xl space-y-10">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}

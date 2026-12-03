import { NavGroup } from '@/components/app/nav-group';
import { NavLink } from '@/components/app/nav-link';
import { currentStateFor, filterNavItems } from '@/components/app/nav-utils';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { NavSection } from '@/types';

type NavMainProps = {
    sections: NavSection[];
    /** Filters items by title; empty shows everything. */
    query?: string;
};

/**
 * The sidebar navigation: labelled sections of links and expandable groups,
 * optionally filtered by `query` (matched against item titles).
 */
export function NavMain({ sections, query = '' }: NavMainProps) {
    const { t } = useTranslation();
    const { currentUrl } = useCurrentUrl();
    const getCurrentState = currentStateFor(currentUrl);

    const needle = query.trim().toLocaleLowerCase();
    const isFiltering = needle !== '';
    const visibleSections = isFiltering
        ? sections
              .map((section) => ({
                  ...section,
                  items: filterNavItems(section.items, needle),
              }))
              .filter((section) => section.items.length > 0)
        : sections;

    return (
        <nav
            aria-label={t('Main navigation')}
            className="flex flex-1 flex-col gap-1 py-1"
        >
            {visibleSections.map((section, index) => (
                <SidebarGroup
                    key={section.label}
                    className={cn(
                        // Like the reference: the last section sits at the
                        // bottom of the sidebar.
                        !isFiltering &&
                            index > 0 &&
                            index === visibleSections.length - 1 &&
                            'mt-auto',
                    )}
                >
                    <SidebarGroupLabel>{section.label}</SidebarGroupLabel>
                    <SidebarMenu>
                        {section.items.map((item) =>
                            item.items && item.items.length > 0 ? (
                                <NavGroup
                                    key={item.title}
                                    item={item}
                                    forceOpen={isFiltering}
                                    getCurrentState={getCurrentState}
                                />
                            ) : (
                                <NavLink
                                    key={item.title}
                                    item={item}
                                    getCurrentState={getCurrentState}
                                />
                            ),
                        )}
                    </SidebarMenu>
                </SidebarGroup>
            ))}
            <div role="status" className="px-3">
                {isFiltering && visibleSections.length === 0 && (
                    <p className="px-2.5 py-2 text-sm text-muted-foreground group-data-[collapsible=icon]:hidden">
                        {t('No matching pages')}
                    </p>
                )}
            </div>
        </nav>
    );
}

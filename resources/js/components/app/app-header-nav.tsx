import { Link } from '@inertiajs/react';
import {
    NavigationMenu,
    NavigationMenuItem,
    NavigationMenuList,
    navigationMenuTriggerStyle,
} from '@/components/ui/navigation-menu';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { NavItem } from '@/types';

type AppHeaderNavProps = {
    items: NavItem[];
};

/** Header layout on large screens: the main links inline in the top bar. */
export function AppHeaderNav({ items }: AppHeaderNavProps) {
    const { t } = useTranslation();
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <NavigationMenu
            aria-label={t('Main navigation')}
            className="ms-4 hidden lg:flex"
        >
            <NavigationMenuList className="gap-1">
                {items.map((item) => {
                    const isCurrent = isCurrentUrl(item.href);

                    return (
                        <NavigationMenuItem key={item.title}>
                            <Link
                                href={item.href}
                                aria-current={isCurrent ? 'page' : undefined}
                                className={cn(
                                    navigationMenuTriggerStyle(),
                                    'cursor-pointer gap-2',
                                    isCurrent &&
                                        'bg-accent font-semibold text-accent-foreground',
                                )}
                            >
                                {item.icon && (
                                    <item.icon
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                )}
                                {item.title}
                            </Link>
                        </NavigationMenuItem>
                    );
                })}
            </NavigationMenuList>
        </NavigationMenu>
    );
}

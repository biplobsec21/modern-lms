import { Link } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { NavItem } from '@/types';

type AppHeaderMobileMenuProps = {
    items: NavItem[];
};

/** Header layout on small screens: a menu button opening a navigation drawer. */
export function AppHeaderMobileMenu({ items }: AppHeaderMobileMenuProps) {
    const { t } = useTranslation();
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <div className="lg:hidden">
            <Sheet>
                <SheetTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        className="-ms-1.5 size-control text-muted-foreground"
                    >
                        <Menu aria-hidden="true" />
                        <span className="sr-only">{t('Open menu')}</span>
                    </Button>
                </SheetTrigger>
                <SheetContent
                    side="left"
                    className="w-64 max-w-[calc(100vw-2.5rem)] gap-0 border-sidebar-border bg-sidebar text-sidebar-foreground"
                >
                    <SheetHeader className="sr-only">
                        <SheetTitle>{t('Navigation menu')}</SheetTitle>
                        <SheetDescription>
                            {t('Links to the main sections of the application')}
                        </SheetDescription>
                    </SheetHeader>
                    <nav
                        aria-label={t('Main navigation')}
                        className="flex flex-col gap-0.5 p-3 pt-12"
                    >
                        {items.map((item) => {
                            const isCurrent = isCurrentUrl(item.href);

                            return (
                                <Link
                                    key={item.title}
                                    href={item.href}
                                    aria-current={
                                        isCurrent ? 'page' : undefined
                                    }
                                    className={cn(
                                        'flex h-control items-center gap-2.5 rounded-lg px-2.5 text-sm font-medium hover:bg-sidebar-accent hover:text-sidebar-accent-foreground',
                                        isCurrent &&
                                            'bg-sidebar-accent font-semibold text-sidebar-accent-foreground',
                                    )}
                                >
                                    {item.icon && (
                                        <item.icon
                                            aria-hidden="true"
                                            className="size-4 text-muted-foreground"
                                        />
                                    )}
                                    <span>{item.title}</span>
                                </Link>
                            );
                        })}
                    </nav>
                </SheetContent>
            </Sheet>
        </div>
    );
}

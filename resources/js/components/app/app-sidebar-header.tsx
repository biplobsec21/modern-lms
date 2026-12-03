import type { ReactNode } from 'react';
import { Breadcrumbs } from '@/components/app/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

/**
 * Slim top bar: sidebar toggle (the menu button on small screens), the
 * breadcrumb trail whose last entry names the page, and an optional slot for
 * page actions. The page's <h1> lives in the page itself, not here.
 */
export function AppSidebarHeader({
    breadcrumbs = [],
    actions,
}: {
    breadcrumbs?: BreadcrumbItemType[];
    actions?: ReactNode;
}) {
    return (
        <header className="flex min-h-12 shrink-0 flex-wrap items-center gap-x-3 gap-y-1 border-b border-border bg-background px-4 py-2 sm:px-gutter">
            <div className="flex min-w-0 flex-1 items-center gap-2">
                <SidebarTrigger className="-ms-1.5" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            {actions ? (
                <div className="ms-auto flex max-w-full flex-wrap items-center justify-end gap-2">
                    {actions}
                </div>
            ) : null}
        </header>
    );
}

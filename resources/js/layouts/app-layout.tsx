import type { ReactNode } from 'react';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem } from '@/types';

type AppLayoutProps = {
    breadcrumbs?: BreadcrumbItem[];
    /** Page-level actions for the end of the top bar. */
    actions?: ReactNode;
    children: ReactNode;
};

/** Layout for signed-in pages; pages set its props via `Page.layout`. */
export default function AppLayout({
    breadcrumbs = [],
    actions,
    children,
}: AppLayoutProps) {
    return (
        <AppLayoutTemplate breadcrumbs={breadcrumbs} actions={actions}>
            {children}
        </AppLayoutTemplate>
    );
}

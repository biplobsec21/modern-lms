import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /**
     * Child links. An item with children renders as an expand/collapse
     * button in the sidebar; its own `href` is then not used as a link.
     */
    items?: NavItem[];
};

/** A labelled group of sidebar items, e.g. "Menu" or "General". */
export type NavSection = {
    label: string;
    items: NavItem[];
};

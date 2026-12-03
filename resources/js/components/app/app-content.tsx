import * as React from 'react';
import { MainContent } from '@/components/a11y/main-content';
import { cn } from '@/lib/utils';
import type { AppVariant } from '@/types';

type Props = React.ComponentProps<'main'> & {
    variant?: AppVariant;
};

/**
 * The page region of the app layouts: the one <main> landmark, skip-link
 * target and post-navigation focus target. Site chrome (sidebar, header,
 * breadcrumbs) must be rendered outside of it. It sits on the pale canvas
 * (`bg-background`) and owns the page gutter, so pages do not add their own
 * outer padding.
 */
export function AppContent({
    variant = 'sidebar',
    className,
    children,
    ...props
}: Props) {
    return (
        <MainContent
            className={cn(
                variant === 'sidebar'
                    ? 'flex min-w-0 flex-1 flex-col p-4 sm:p-gutter'
                    : 'mx-auto flex h-full w-full max-w-7xl min-w-0 flex-1 flex-col gap-4 p-4 sm:p-gutter',
                className,
            )}
            {...props}
        >
            {children}
        </MainContent>
    );
}

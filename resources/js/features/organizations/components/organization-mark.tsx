import { useState } from 'react';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import type { OrganizationMarkProps } from '@/types';

/**
 * An organization's logo, or its initials when it has none (ORG-09). The
 * caller sets size and shape with `className`; a `fallback` replaces the
 * initials where something else is shown today (the app mark, an icon).
 * A logo link that no longer loads (they expire) falls back the same way.
 */
export function OrganizationMark({
    organization,
    className,
    fallback,
    alt = '',
}: OrganizationMarkProps) {
    const getInitials = useInitials();
    const [failedUrl, setFailedUrl] = useState<string | null>(null);
    const logoUrl =
        organization.logoUrl !== failedUrl ? organization.logoUrl : null;

    if (logoUrl) {
        return (
            <span
                data-slot="organization-mark"
                className={cn(
                    'flex aspect-square shrink-0 items-center justify-center overflow-hidden rounded-lg bg-card',
                    className,
                )}
            >
                <img
                    src={logoUrl}
                    alt={alt}
                    className="size-full object-contain"
                    onError={() => setFailedUrl(logoUrl)}
                />
            </span>
        );
    }

    if (fallback !== undefined) {
        return fallback;
    }

    return (
        <span
            data-slot="organization-mark"
            aria-hidden="true"
            className={cn(
                'flex aspect-square shrink-0 items-center justify-center rounded-lg bg-primary text-xs font-semibold text-primary-foreground',
                className,
            )}
        >
            {getInitials(organization.name)}
        </span>
    );
}

import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

export type PaginationLinkProps = {
    /** Page URL from the paginator, or null when there is no such page. */
    href: string | null;
    /** Translated text, e.g. "Previous". */
    label: string;
    direction: 'previous' | 'next';
};

/** Previous/next page button; disabled when there is no page to go to. */
export function PaginationLink({
    href,
    label,
    direction,
}: PaginationLinkProps) {
    const content = (
        <>
            {direction === 'previous' ? (
                <ChevronLeft aria-hidden="true" className="rtl:rotate-180" />
            ) : null}
            {label}
            {direction === 'next' ? (
                <ChevronRight aria-hidden="true" className="rtl:rotate-180" />
            ) : null}
        </>
    );

    if (href === null) {
        return (
            <Button variant="outline" size="sm" disabled>
                {content}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="sm" asChild>
            <Link href={href} preserveState preserveScroll>
                {content}
            </Link>
        </Button>
    );
}

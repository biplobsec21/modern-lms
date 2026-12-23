import type { ReactNode } from 'react';
import { LINK_CLASS } from '@/components/rich-text/view/classes';
import { useTranslation } from '@/hooks/use-translation';

export type LinkViewProps = {
    /** `attrs.href` of the link mark, as sent. */
    href: unknown;
    children: ReactNode;
};

/**
 * A link inside a document (CRS-21). A web address opens in a new tab, cut
 * off from this page, and says so to screen readers; an email link opens as
 * usual. Any other address is not a link: only its text is shown.
 */
export function LinkView({ href, children }: LinkViewProps) {
    const { t } = useTranslation();

    if (typeof href === 'string' && /^https?:\/\//i.test(href)) {
        return (
            <a
                href={href}
                target="_blank"
                rel="noopener noreferrer"
                className={LINK_CLASS}
            >
                {children}
                <span className="sr-only"> {t('(opens in a new tab)')}</span>
            </a>
        );
    }

    if (typeof href === 'string' && /^mailto:/i.test(href)) {
        return (
            <a href={href} className={LINK_CLASS}>
                {children}
            </a>
        );
    }

    return <>{children}</>;
}

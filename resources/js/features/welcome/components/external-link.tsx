import type { ComponentProps } from 'react';
import { useTranslation } from '@/hooks/use-translation';

type ExternalLinkProps = Omit<ComponentProps<'a'>, 'target' | 'rel'> & {
    href: string;
};

/**
 * A link to another site, opened in a new tab. Screen readers hear that it
 * opens a new tab.
 */
export function ExternalLink({ children, ...props }: ExternalLinkProps) {
    const { t } = useTranslation();

    return (
        <a target="_blank" rel="noreferrer" {...props}>
            {children}
            <span className="sr-only"> {t('(opens in a new tab)')}</span>
        </a>
    );
}

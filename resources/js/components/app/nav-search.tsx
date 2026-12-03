import { Search } from 'lucide-react';
import { useEffect, useId, useRef, useSyncExternalStore } from 'react';
import { flushSync } from 'react-dom';
import { Input } from '@/components/ui/input';
import { useSidebar } from '@/components/ui/sidebar';
import { useTranslation } from '@/hooks/use-translation';

const subscribeToNothing = () => () => {};
const isApplePlatform = () => /Mac|iPhone|iPad/.test(navigator.platform);

/**
 * Filters the sidebar navigation by title. Hidden while the sidebar is
 * collapsed to icons. Ctrl+K / ⌘K expands the sidebar and focuses the field.
 */
export function NavSearch({
    value,
    onChange,
}: {
    value: string;
    onChange: (value: string) => void;
}) {
    const { t } = useTranslation();
    const { state, isMobile, setOpen } = useSidebar();
    const id = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const isApple = useSyncExternalStore(
        subscribeToNothing,
        isApplePlatform,
        () => false,
    );

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                event.key.toLowerCase() !== 'k' ||
                !(event.metaKey || event.ctrlKey) ||
                event.altKey ||
                event.shiftKey
            ) {
                return;
            }

            event.preventDefault();

            if (!isMobile && state === 'collapsed') {
                // The field is display:none until the sidebar is expanded.
                flushSync(() => setOpen(true));
            }

            inputRef.current?.focus();
            inputRef.current?.select();
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [isMobile, state, setOpen]);

    return (
        <div className="relative group-data-[collapsible=icon]:hidden">
            <label htmlFor={id} className="sr-only">
                {t('Search navigation')}
            </label>
            <Search
                aria-hidden="true"
                className="pointer-events-none absolute start-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                ref={inputRef}
                id={id}
                type="search"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder={t('Search')}
                autoComplete="off"
                aria-keyshortcuts="Control+K Meta+K"
                className="h-control bg-background ps-8 pe-14 shadow-none [&::-webkit-search-cancel-button]:appearance-none"
            />
            {!isMobile && (
                <kbd
                    aria-hidden="true"
                    className="pointer-events-none absolute end-1.5 top-1/2 -translate-y-1/2 rounded-sm border border-border bg-card px-1.5 font-sans text-xs font-medium text-muted-foreground"
                >
                    {isApple ? '⌘K' : 'Ctrl K'}
                </kbd>
            )}
        </div>
    );
}

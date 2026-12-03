import { ExternalLink } from '@/features/welcome/components/external-link';
import { cn } from '@/lib/utils';

type WelcomeResourceItemProps = {
    href: string;
    /** Already translated. */
    label: string;
    /** Where the timeline line runs: below the dot (first) or above it (last). */
    position: 'first' | 'last';
};

/** One step of the "get started" timeline: a dot and an external link. */
export function WelcomeResourceItem({
    href,
    label,
    position,
}: WelcomeResourceItemProps) {
    return (
        <li
            className={cn(
                'relative flex items-center gap-4 py-2 before:absolute before:left-[0.4rem] before:border-l before:border-[#e3e3e0] dark:before:border-[#3E3E3A]',
                position === 'first'
                    ? 'before:top-1/2 before:bottom-0'
                    : 'before:top-0 before:bottom-1/2',
            )}
        >
            <span className="relative bg-white py-1 dark:bg-[#161615]">
                <span className="flex h-3.5 w-3.5 items-center justify-center rounded-full border border-[#e3e3e0] bg-[#FDFDFC] shadow-[0px_0px_1px_0px_rgba(0,0,0,0.03),0px_1px_2px_0px_rgba(0,0,0,0.06)] dark:border-[#3E3E3A] dark:bg-[#161615]">
                    <span className="h-1.5 w-1.5 rounded-full bg-[#dbdbd7] dark:bg-[#3E3E3A]" />
                </span>
            </span>
            <ExternalLink
                href={href}
                className="inline-flex items-center space-x-1 font-medium text-[#f53003] underline underline-offset-4 dark:text-[#FF4433]"
            >
                <span>{label}</span>
                <svg
                    aria-hidden="true"
                    focusable="false"
                    width={10}
                    height={11}
                    viewBox="0 0 10 11"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    className="h-2.5 w-2.5"
                >
                    <path
                        d="M7.70833 6.95834V2.79167H3.54167M2.5 8L7.5 3.00001"
                        stroke="currentColor"
                        strokeLinecap="square"
                    />
                </svg>
            </ExternalLink>
        </li>
    );
}

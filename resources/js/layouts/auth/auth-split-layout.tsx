import { Link, usePage } from '@inertiajs/react';
import { MainContent } from '@/components/a11y/main-content';
import { AppLogoIcon } from '@/components/app/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-2">
            <div className="hidden flex-col bg-primary p-10 text-primary-foreground lg:flex">
                <Link
                    href={home()}
                    className="flex items-center gap-2 self-start text-lg font-semibold"
                >
                    <AppLogoIcon
                        aria-hidden="true"
                        className="size-8 fill-current"
                    />
                    {name}
                </Link>
            </div>
            <MainContent className="flex w-full flex-col items-center justify-center p-4 sm:p-gutter">
                <div className="flex w-full max-w-sm flex-col gap-5">
                    <Link
                        href={home()}
                        className="flex size-9 items-center justify-center self-center rounded-lg bg-primary text-primary-foreground lg:hidden"
                    >
                        <AppLogoIcon
                            aria-hidden="true"
                            className="size-5 fill-current"
                        />
                        <span className="sr-only">{name}</span>
                    </Link>
                    <div className="rounded-xl border border-border bg-card p-5 text-card-foreground sm:p-6">
                        <div className="mb-5 space-y-1 text-center">
                            <h1 className="text-lg font-semibold">{title}</h1>
                            <p className="text-sm text-balance text-muted-foreground">
                                {description}
                            </p>
                        </div>
                        {children}
                    </div>
                </div>
            </MainContent>
        </div>
    );
}

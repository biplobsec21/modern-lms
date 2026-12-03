import { Link, usePage } from '@inertiajs/react';
import { MainContent } from '@/components/a11y/main-content';
import { AppLogoIcon } from '@/components/app/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-background p-4 sm:p-gutter">
            <MainContent className="flex w-full max-w-sm flex-col gap-5">
                <Link
                    href={home()}
                    className="flex size-9 items-center justify-center self-center rounded-lg bg-primary text-primary-foreground"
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
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>
            </MainContent>
        </div>
    );
}

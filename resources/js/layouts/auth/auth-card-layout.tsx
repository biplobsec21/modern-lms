import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { MainContent } from '@/components/a11y/main-content';
import { AppLogoIcon } from '@/components/app/app-logo-icon';
import { home } from '@/routes';

export default function AuthCardLayout({
    children,
    title,
    description,
}: PropsWithChildren<{
    name?: string;
    title?: string;
    description?: string;
}>) {
    const { name } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-background p-4 sm:p-gutter">
            <MainContent className="flex w-full max-w-md flex-col gap-5">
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

                <div className="rounded-xl border border-border bg-card text-card-foreground">
                    <div className="space-y-1 border-b border-border px-5 py-4 text-center sm:px-6">
                        <h1 className="text-lg font-semibold">{title}</h1>
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    <div className="p-5 sm:p-6">{children}</div>
                </div>
            </MainContent>
        </div>
    );
}

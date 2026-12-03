import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { KeyRound } from 'lucide-react';
import { InputError } from '@/components/form/input-error';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { home } from '@/routes';

type PasskeyVerifyProps = {
    /** Passkey endpoints; the package's sign-in routes when omitted. */
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    /** Button text, already translated. */
    label?: string;
    /** Button text while waiting for the browser, already translated. */
    loadingLabel?: string;
    /** Divider text above the password form, already translated. */
    separator?: string;
};

/**
 * "Sign in with a passkey" button followed by a divider. Renders nothing when
 * the browser does not support passkeys.
 */
export function PasskeyVerify({
    routes,
    label,
    loadingLabel,
    separator,
}: PasskeyVerifyProps) {
    const { t } = useTranslation();
    const { verify, isLoading, error, isSupported } = usePasskeyVerify({
        ...(routes && {
            routes: {
                options: routes.options.url,
                submit: routes.submit.url,
            },
        }),
        onSuccess: (response) => {
            router.visit(response.redirect ?? home().url);
        },
    });

    if (!isSupported) {
        return null;
    }

    return (
        <>
            <div className="grid gap-2">
                <Button
                    type="button"
                    variant="outline"
                    className="w-full"
                    onClick={verify}
                    disabled={isLoading}
                    aria-busy={isLoading || undefined}
                >
                    {isLoading ? (
                        <Spinner />
                    ) : (
                        <KeyRound aria-hidden="true" className="size-4" />
                    )}
                    {isLoading
                        ? (loadingLabel ?? t('Authenticating...'))
                        : (label ?? t('Sign in with a passkey'))}
                </Button>
                <InputError
                    message={error ?? undefined}
                    className="text-center"
                />
            </div>

            <div className="relative my-5">
                <div className="absolute inset-0 flex items-center">
                    <Separator className="w-full" />
                </div>
                <div className="relative flex justify-center text-xs">
                    <span className="bg-card px-2 text-muted-foreground">
                        {separator ?? t('Or continue with mobile number')}
                    </span>
                </div>
            </div>
        </>
    );
}

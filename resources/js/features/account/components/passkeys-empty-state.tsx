import { KeyRound } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';

/** Shown in the passkey list when the user has not registered one yet. */
export function PasskeysEmptyState() {
    const { t } = useTranslation();

    return (
        <div className="p-8 text-center">
            <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-muted">
                <KeyRound
                    className="h-7 w-7 text-muted-foreground"
                    aria-hidden="true"
                />
            </div>
            <p className="font-medium">{t('No passkeys yet')}</p>
            <p className="mt-1 text-sm text-muted-foreground">
                {t('Add a passkey to sign in without a password')}
            </p>
        </div>
    );
}

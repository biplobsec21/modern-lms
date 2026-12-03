import { router } from '@inertiajs/react';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import { Heading } from '@/components/common/heading';
import { PasskeyItem } from '@/features/account/components/passkey-item';
import { PasskeyRegistration } from '@/features/account/components/passkey-register';
import { PasskeysEmptyState } from '@/features/account/components/passkeys-empty-state';
import type { PasskeySettings } from '@/features/account/types';
import { useTranslation } from '@/hooks/use-translation';

/** The user's passkeys: list, remove and register. */
export function ManagePasskeys({
    canManagePasskeys = false,
    passkeys = [],
}: PasskeySettings) {
    const { t } = useTranslation();

    const handleDelete = (id: number, onError: () => void) => {
        router.delete(destroy.url(id), {
            preserveScroll: true,
            onError,
        });
    };

    const handleRegisterSuccess = () => {
        router.reload();
    };

    if (!canManagePasskeys) {
        return null;
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={t('Passkeys')}
                description={t('Manage your passkeys for passwordless sign-in')}
            />

            <div className="overflow-hidden rounded-lg border border-border">
                {passkeys.length > 0 ? (
                    passkeys.map((passkey) => (
                        <PasskeyItem
                            key={passkey.id}
                            passkey={passkey}
                            onDelete={handleDelete}
                        />
                    ))
                ) : (
                    <PasskeysEmptyState />
                )}
            </div>

            <PasskeyRegistration onSuccess={handleRegisterSuccess} />
        </div>
    );
}

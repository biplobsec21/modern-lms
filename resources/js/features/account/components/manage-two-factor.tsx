import { Form } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Heading } from '@/components/common/heading';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { TwoFactorRecoveryCodes } from '@/features/account/components/two-factor-recovery-codes';
import { TwoFactorSetupModal } from '@/features/account/components/two-factor-setup-modal';
import { useTwoFactorAuth } from '@/features/account/hooks/use-two-factor-auth';
import type { TwoFactorSettings } from '@/features/account/types';
import { useTranslation } from '@/hooks/use-translation';
import { disable, enable } from '@/routes/two-factor';

/** Enable, set up and disable TOTP two-factor authentication. */
export function ManageTwoFactor({
    canManageTwoFactor = false,
    requiresConfirmation = false,
    twoFactorEnabled = false,
}: TwoFactorSettings) {
    const { t } = useTranslation();
    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);
    const prevTwoFactorEnabled = useRef(twoFactorEnabled);

    useEffect(() => {
        if (prevTwoFactorEnabled.current && !twoFactorEnabled) {
            clearTwoFactorAuthData();
        }

        prevTwoFactorEnabled.current = twoFactorEnabled;
    }, [twoFactorEnabled, clearTwoFactorAuthData]);

    if (!canManageTwoFactor) {
        return null;
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={t('Two-factor authentication')}
                description={t(
                    'Manage your two-factor authentication settings',
                )}
            />
            {twoFactorEnabled ? (
                <div className="flex flex-col items-start justify-start space-y-4">
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.',
                        )}
                    </p>

                    <Form {...disable.form()}>
                        {({ processing }) => (
                            <SubmitButton
                                variant="destructive"
                                processing={processing}
                            >
                                {t('Disable 2FA')}
                            </SubmitButton>
                        )}
                    </Form>

                    <TwoFactorRecoveryCodes
                        recoveryCodesList={recoveryCodesList}
                        fetchRecoveryCodes={fetchRecoveryCodes}
                        errors={errors}
                    />
                </div>
            ) : (
                <div className="flex flex-col items-start justify-start space-y-4">
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.',
                        )}
                    </p>

                    <div>
                        {hasSetupData ? (
                            <Button onClick={() => setShowSetupModal(true)}>
                                <ShieldCheck aria-hidden="true" />
                                {t('Continue setup')}
                            </Button>
                        ) : (
                            <Form
                                {...enable.form()}
                                onSuccess={() => setShowSetupModal(true)}
                            >
                                {({ processing }) => (
                                    <SubmitButton processing={processing}>
                                        {t('Enable 2FA')}
                                    </SubmitButton>
                                )}
                            </Form>
                        )}
                    </div>
                </div>
            )}

            <TwoFactorSetupModal
                isOpen={showSetupModal}
                onClose={() => setShowSetupModal(false)}
                requiresConfirmation={requiresConfirmation}
                twoFactorEnabled={twoFactorEnabled}
                qrCodeSvg={qrCodeSvg}
                manualSetupKey={manualSetupKey}
                clearSetupData={clearSetupData}
                fetchSetupData={fetchSetupData}
                errors={errors}
            />
        </div>
    );
}

import type { Passkey } from '@/types/auth';

/** Two-factor props sent by `SecurityController::edit`. */
export type TwoFactorSettings = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

/** Passkey props sent by `SecurityController::edit`. */
export type PasskeySettings = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

/** Props of the security settings page. */
export type SecurityPageProps = {
    passwordRules: string;
} & TwoFactorSettings &
    PasskeySettings;

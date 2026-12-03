import type { ExistingAccountFlash } from '@/features/users/types';

/**
 * Reads the `existingAccount` flash the create-user route sends when the
 * mobile number already belongs to an account that may be invited instead
 * (memberships-and-invitations, design decision 9).
 */
export function existingAccountFrom(
    flash: Record<string, unknown>,
): ExistingAccountFlash | null {
    const value = flash.existingAccount;

    if (
        typeof value === 'object' &&
        value !== null &&
        'mobile' in value &&
        typeof value.mobile === 'string'
    ) {
        return { mobile: value.mobile };
    }

    return null;
}

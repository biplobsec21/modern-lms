/** A platform staff role (`App\Enums\PlatformRole`). */
export type PlatformRole = 'administrator' | 'support';

/**
 * The signed-in user exactly as `HandleInertiaRequests::authUser()` shares
 * it. The mobile number is the sign-in identifier; email is optional.
 */
export type User = {
    publicId: string;
    name: string;
    mobile: string;
    email: string | null;
    avatar?: string;
    email_verified_at: string | null;
    mobile_verified_at: string | null;
    must_change_password: boolean;
    two_factor_enabled: boolean;
    /** Platform staff role (console and support access), or null for everyone else. */
    platformRole: PlatformRole | null;
    created_at: string | null;
    updated_at: string | null;
};

export type Auth = {
    user: User;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

import type { TextDirection, Translations } from '@/lib/i18n';
import type { Auth } from '@/types/auth';
import type { FeatureKey } from '@/types/features';
import type { UserOrganization } from '@/types/organizations';
import type { PermissionKey } from '@/types/roles';
import type { SupportVisit } from '@/types/support-visit';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentOrganization: UserOrganization | null;
            organizations: UserOrganization[];
            /** Permission keys held in the current organization. */
            permissions: PermissionKey[];
            /** Optional modules that are on in the current organization. */
            features: FeatureKey[];
            /** Set while platform staff look in under a support grant (PRV-16). */
            supportVisit: SupportVisit | null;
            locale: string;
            direction: TextDirection;
            translations: Translations;
            [key: string]: unknown;
        };
    }
}

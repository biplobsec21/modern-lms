import type { TextDirection, Translations } from '@/lib/i18n';
import type { Auth } from '@/types/auth';
import type { UserOrganization } from '@/types/organizations';
import type { PermissionKey } from '@/types/roles';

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
            locale: string;
            direction: TextDirection;
            translations: Translations;
            [key: string]: unknown;
        };
    }
}

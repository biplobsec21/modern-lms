import type { TextDirection, Translations } from '@/lib/i18n';
import type { Auth } from '@/types/auth';
import type { UserOrganization } from '@/types/organizations';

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
            locale: string;
            direction: TextDirection;
            translations: Translations;
            [key: string]: unknown;
        };
    }
}

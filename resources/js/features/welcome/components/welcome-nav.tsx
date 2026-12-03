import { Link, usePage } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard, login } from '@/routes';

/**
 * Top-right link: the dashboard when signed in, otherwise "Log in". There is
 * no register link: accounts are created by an administrator.
 */
export function WelcomeNav() {
    const { auth, currentOrganization } = usePage().props;
    const { t } = useTranslation();
    const dashboardUrl = currentOrganization
        ? dashboard(currentOrganization.slug)
        : '/';

    return (
        <header className="mb-6 w-full max-w-[335px] text-sm lg:max-w-4xl">
            <nav className="flex items-center justify-end gap-4">
                {auth.user ? (
                    <Link
                        href={dashboardUrl}
                        className="inline-block rounded-sm border border-[#19140035] px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#1915014a] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b]"
                    >
                        {t('Dashboard')}
                    </Link>
                ) : (
                    <Link
                        href={login()}
                        className="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                    >
                        {t('Log in')}
                    </Link>
                )}
            </nav>
        </header>
    );
}

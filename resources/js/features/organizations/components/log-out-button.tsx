import { Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { logout } from '@/routes';

/** Signs out from a page that has no app shell and so no user menu. */
export function LogOutButton() {
    const { t } = useTranslation();

    return (
        <Button variant="outline" className="w-full" asChild>
            <Link
                href={logout()}
                as="button"
                onClick={() => router.flushAll()}
                data-test="logout-button"
            >
                {t('Log out')}
            </Link>
        </Button>
    );
}

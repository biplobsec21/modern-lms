import { Head, Link } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { StaffSupportGrantsList } from '@/features/support/components/staff-support-grants-list';
import type { StaffSupportGrant } from '@/features/support/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index as organizationsIndex } from '@/routes/platform/organizations';
import { index } from '@/routes/platform/support';

/*
 * Platform console: the signed-in staff member's own support access
 * requests and grants (PRV-16).
 */

type Props = {
    /** Newest first. */
    grants: StaffSupportGrant[];
    /** The longest grant in hours. */
    maxHours: number;
};

export default function PlatformSupportIndex({ grants, maxHours }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Support access')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Support access')}
                    description={t(
                        "An organization's owners approve read-only access for up to :hours hours. Every page you open is recorded in its audit history.",
                        { hours: maxHours },
                    )}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={organizationsIndex()}>
                                {t('Organizations')}
                            </Link>
                        </Button>
                    }
                />

                <StaffSupportGrantsList grants={grants} />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
PlatformSupportIndex.layout = (props: { translations?: Translations }) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Support access'),
            href: index(),
        },
    ],
});

import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { PageHeader } from '@/components/data/page-header';
import { StatusBadge } from '@/components/data/status-badge';
import { DashboardStats } from '@/features/dashboard/components/dashboard-stats';
import { RecentEnrollmentsTable } from '@/features/dashboard/components/recent-enrollments-table';
import { UpcomingSessionsCard } from '@/features/dashboard/components/upcoming-sessions-card';
import {
    sampleEnrollments,
    sampleSessions,
    sampleStats,
} from '@/features/dashboard/lib/sample-data';
import { PendingInvitationsModal } from '@/features/organizations/components/pending-invitations-modal';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { DashboardInvitation } from '@/types';

/*
 * Reference implementation of the compact theme (openspec: compact-theme):
 * the page reads its props, sets <Head> and composes feature blocks. The
 * figures, enrollments and sessions are SAMPLE DATA from
 * `features/dashboard/lib/sample-data.ts` until the real queries arrive.
 */

type Props = {
    pendingInvitations?: DashboardInvitation[];
};

export default function Dashboard({ pendingInvitations = [] }: Props) {
    const { t } = useTranslation();
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );

    return (
        <>
            <Head title={t('Dashboard')} />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Dashboard')}
                    description={t(
                        'An overview of courses, learners and sessions.',
                    )}
                    actions={
                        <StatusBadge tone="info">
                            {t('Sample data')}
                        </StatusBadge>
                    }
                />

                <DashboardStats stats={sampleStats} />

                <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_19rem]">
                    <RecentEnrollmentsTable enrollments={sampleEnrollments} />
                    <UpcomingSessionsCard sessions={sampleSessions} />
                </div>
            </div>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
Dashboard.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Dashboard'),
            href: props.currentOrganization
                ? dashboard(props.currentOrganization.slug)
                : '/',
        },
    ],
});

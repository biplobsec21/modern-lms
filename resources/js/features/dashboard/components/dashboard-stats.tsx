import { Award, BookOpen, CalendarDays, Users } from 'lucide-react';
import { StatCard } from '@/components/data/stat-card';
import { StatusBadge } from '@/components/data/status-badge';
import type { DashboardFigures } from '@/features/dashboard/types';
import { useTranslation } from '@/hooks/use-translation';

export type DashboardStatsProps = {
    stats: DashboardFigures;
};

/** The row of headline figures at the top of the dashboard. */
export function DashboardStats({ stats }: DashboardStatsProps) {
    const { t, locale } = useTranslation();
    const number = new Intl.NumberFormat(locale);

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label={t('Active courses')}
                value={number.format(stats.activeCourses)}
                hint={t(':count in draft', {
                    count: number.format(stats.draftCourses),
                })}
                icon={<BookOpen className="size-4" />}
                status={
                    <StatusBadge tone="success">{t('Published')}</StatusBadge>
                }
            />
            <StatCard
                label={t('Enrolled learners')}
                value={number.format(stats.enrolledLearners)}
                hint={t(':count joined this month', {
                    count: number.format(stats.joinedThisMonth),
                })}
                icon={<Users className="size-4" />}
                status={<StatusBadge tone="success">{t('Active')}</StatusBadge>}
            />
            <StatCard
                label={t('Sessions this week')}
                value={number.format(stats.sessionsThisWeek)}
                hint={t(':count need attendance', {
                    count: number.format(stats.sessionsNeedingAttendance),
                })}
                icon={<CalendarDays className="size-4" />}
                status={
                    <StatusBadge tone="warning">
                        {t('Action needed')}
                    </StatusBadge>
                }
            />
            <StatCard
                label={t('Certificates issued')}
                value={number.format(stats.certificatesIssued)}
                hint={t(':count awaiting approval', {
                    count: number.format(stats.certificatesAwaitingApproval),
                })}
                icon={<Award className="size-4" />}
                status={<StatusBadge tone="info">{t('This year')}</StatusBadge>}
            />
        </div>
    );
}

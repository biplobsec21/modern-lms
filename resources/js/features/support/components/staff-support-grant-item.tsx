import { Link } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import { DetailItem } from '@/components/data/detail-item';
import { Button } from '@/components/ui/button';
import { SupportGrantStateBadge } from '@/features/support/components/support-grant-state-badge';
import { formatHours } from '@/features/support/lib/format-hours';
import type { StaffSupportGrant } from '@/features/support/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';
import { dashboard } from '@/routes';

export type StaffSupportGrantItemProps = {
    grant: StaffSupportGrant;
    onCancel: (grant: StaffSupportGrant) => void;
};

/**
 * One of the staff member's support grants. Times are shown in the
 * organization's time zone, the one its owners see.
 */
export function StaffSupportGrantItem({
    grant,
    onCancel,
}: StaffSupportGrantItemProps) {
    const { t } = useTranslation();
    const { dateTimeIn } = useDateFormat();
    const zone = grant.organization.timezone;
    const when = (value: string) => dateTimeIn(value, zone);

    return (
        <li
            className="flex flex-col gap-3 p-card"
            data-test="staff-support-grant"
        >
            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <div className="flex min-w-0 flex-col gap-1">
                    <h3 className="text-base font-semibold">
                        {grant.organization.name}
                    </h3>
                    <SupportGrantStateBadge grant={grant} />
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {grant.canOpen ? (
                        <Button size="sm" asChild>
                            <Link href={dashboard(grant.organization.slug)}>
                                <Eye aria-hidden="true" />
                                {t('Open')}
                                <span className="sr-only">
                                    {grant.organization.name}
                                </span>
                            </Link>
                        </Button>
                    ) : null}
                    {grant.canCancel ? (
                        <Button
                            size="sm"
                            variant="outline"
                            data-test="cancel-support-grant"
                            onClick={() => onCancel(grant)}
                        >
                            {grant.state === 'active'
                                ? t('Give up access')
                                : t('Cancel')}
                        </Button>
                    ) : null}
                </div>
            </div>

            <p className="text-sm break-words">{grant.reason}</p>

            <dl className="grid gap-3 sm:grid-cols-4">
                <DetailItem label={t('Requested')}>
                    {when(grant.requestedAt)}
                </DetailItem>
                <DetailItem label={t('Length')}>
                    {formatHours(t, grant.hours)}
                </DetailItem>
                {grant.startsAt ? (
                    <DetailItem label={t('Starts')}>
                        {when(grant.startsAt)}
                    </DetailItem>
                ) : null}
                {grant.endedAt ? (
                    <DetailItem label={t('Ended')}>
                        {when(grant.endedAt)}
                    </DetailItem>
                ) : grant.endsAt ? (
                    <DetailItem label={t('Ends')}>
                        {when(grant.endsAt)}
                    </DetailItem>
                ) : null}
            </dl>

            {grant.decisionNote ? (
                <p className="rounded-md bg-muted px-3 py-2 text-sm">
                    <span className="font-medium">{t("Owner's note:")}</span>{' '}
                    {grant.decisionNote}
                </p>
            ) : null}

            <p className="text-xs text-muted-foreground">
                {t('Times in :zone', { zone })}
            </p>
        </li>
    );
}

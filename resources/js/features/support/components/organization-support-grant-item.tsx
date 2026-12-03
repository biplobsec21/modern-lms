import { DetailItem } from '@/components/data/detail-item';
import { Button } from '@/components/ui/button';
import { SupportGrantStateBadge } from '@/features/support/components/support-grant-state-badge';
import { formatHours } from '@/features/support/lib/format-hours';
import type { OrganizationSupportGrant } from '@/features/support/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type OrganizationSupportGrantAction = 'approve' | 'deny' | 'end';

export type OrganizationSupportGrantItemProps = {
    grant: OrganizationSupportGrant;
    onAction: (
        action: OrganizationSupportGrantAction,
        grant: OrganizationSupportGrant,
    ) => void;
};

/**
 * One support grant as the organization sees it: who asked, why, for how
 * long, who decided and how it ended, with the owner's actions.
 */
export function OrganizationSupportGrantItem({
    grant,
    onAction,
}: OrganizationSupportGrantItemProps) {
    const { t } = useTranslation();
    const { dateTime } = useDateFormat();
    const hasActions = grant.can.approve || grant.can.deny || grant.can.end;

    return (
        <li
            className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0"
            data-test="organization-support-grant"
        >
            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <div className="flex min-w-0 flex-col gap-1">
                    <h3 className="text-sm font-semibold">
                        {t(':requester from platform support', {
                            requester: grant.requester,
                        })}
                    </h3>
                    <SupportGrantStateBadge grant={grant} />
                </div>
                {hasActions ? (
                    <div className="flex flex-wrap items-center gap-2">
                        {grant.can.approve ? (
                            <Button
                                size="sm"
                                data-test="approve-support-grant"
                                onClick={() => onAction('approve', grant)}
                            >
                                {t('Approve')}
                            </Button>
                        ) : null}
                        {grant.can.deny ? (
                            <Button
                                size="sm"
                                variant="outline"
                                data-test="deny-support-grant"
                                onClick={() => onAction('deny', grant)}
                            >
                                {t('Deny')}
                            </Button>
                        ) : null}
                        {grant.can.end ? (
                            <Button
                                size="sm"
                                variant="destructive"
                                data-test="end-support-grant"
                                onClick={() => onAction('end', grant)}
                            >
                                {t('End access')}
                            </Button>
                        ) : null}
                    </div>
                ) : null}
            </div>

            <p className="text-sm break-words">{grant.reason}</p>

            <dl className="grid gap-3 sm:grid-cols-3">
                <DetailItem label={t('Requested')}>
                    {dateTime(grant.requestedAt)}
                </DetailItem>
                <DetailItem label={t('Length')}>
                    {formatHours(t, grant.hours)}
                </DetailItem>
                {grant.decidedAt ? (
                    <DetailItem label={t('Decided')}>
                        {grant.decidedBy
                            ? t(':date by :name', {
                                  date: dateTime(grant.decidedAt),
                                  name: grant.decidedBy,
                              })
                            : dateTime(grant.decidedAt)}
                    </DetailItem>
                ) : null}
                {grant.startsAt ? (
                    <DetailItem label={t('Starts')}>
                        {dateTime(grant.startsAt)}
                    </DetailItem>
                ) : null}
                {grant.endedAt ? (
                    <DetailItem label={t('Ended')}>
                        {grant.endedBy
                            ? t(':date by :name', {
                                  date: dateTime(grant.endedAt),
                                  name: grant.endedBy,
                              })
                            : dateTime(grant.endedAt)}
                    </DetailItem>
                ) : grant.endsAt ? (
                    <DetailItem label={t('Ends')}>
                        {dateTime(grant.endsAt)}
                    </DetailItem>
                ) : null}
                {grant.endReason ? (
                    <DetailItem label={t('Why it ended')}>
                        {grant.endReason}
                    </DetailItem>
                ) : null}
            </dl>

            {grant.decisionNote ? (
                <p className="rounded-md bg-muted px-3 py-2 text-sm">
                    <span className="font-medium">{t("Owner's note:")}</span>{' '}
                    {grant.decisionNote}
                </p>
            ) : null}
        </li>
    );
}

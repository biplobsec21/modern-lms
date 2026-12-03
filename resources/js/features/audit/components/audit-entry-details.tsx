import { DetailItem } from '@/components/data/detail-item';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { formatAuditValue } from '@/features/audit/lib/format-audit-value';
import type { AuditEntry } from '@/features/audit/types';
import { useTranslation } from '@/hooks/use-translation';

export type AuditEntryDetailsProps = {
    entry: AuditEntry | null;
    /** Formatted time of the entry, in the organization's time zone. */
    time: string;
    actorName: string;
    onClose: () => void;
};

/**
 * Everything one entry holds: changed fields with their previous and new
 * values, the reason, other details and where the request came from.
 */
export function AuditEntryDetails({
    entry,
    time,
    actorName,
    onClose,
}: AuditEntryDetailsProps) {
    const { t } = useTranslation();
    const changes = Object.entries(entry?.changes ?? {});
    const metadata = Object.entries(entry?.metadata ?? {});

    return (
        <Sheet
            open={entry !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
                {entry ? (
                    <>
                        <SheetHeader>
                            <SheetTitle>{entry.actionLabel}</SheetTitle>
                            <SheetDescription>{time}</SheetDescription>
                        </SheetHeader>

                        <div className="grid gap-5 px-4 pb-6">
                            <dl className="grid grid-cols-2 gap-3">
                                <DetailItem label={t('Actor')}>
                                    {actorName}
                                </DetailItem>
                                <DetailItem label={t('Record')}>
                                    {entry.subject?.label ?? '—'}
                                </DetailItem>
                                {entry.subject?.id ? (
                                    <DetailItem label={t('Record ID')}>
                                        <span
                                            dir="ltr"
                                            className="font-mono text-xs"
                                        >
                                            {entry.subject.id}
                                        </span>
                                    </DetailItem>
                                ) : null}
                                <DetailItem label={t('Action')}>
                                    <span
                                        dir="ltr"
                                        className="font-mono text-xs"
                                    >
                                        {entry.action}
                                    </span>
                                </DetailItem>
                            </dl>

                            {changes.length > 0 ? (
                                <section className="grid gap-2">
                                    <h3 className="text-sm font-medium">
                                        {t('Changes')}
                                    </h3>
                                    <table className="w-full text-sm">
                                        <caption className="sr-only">
                                            {t('Changes')}
                                        </caption>
                                        <thead className="text-xs text-muted-foreground">
                                            <tr>
                                                <th
                                                    scope="col"
                                                    className="py-1 text-start font-normal"
                                                >
                                                    {t('Field')}
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="py-1 text-start font-normal"
                                                >
                                                    {t('Before')}
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="py-1 text-start font-normal"
                                                >
                                                    {t('After')}
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {changes.map(([field, change]) => (
                                                <tr
                                                    key={field}
                                                    className="border-t align-top"
                                                >
                                                    <th
                                                        scope="row"
                                                        className="py-1.5 pe-2 text-start font-medium"
                                                    >
                                                        {field}
                                                    </th>
                                                    <td className="py-1.5 pe-2 break-all text-muted-foreground">
                                                        {formatAuditValue(
                                                            change.from,
                                                        )}
                                                    </td>
                                                    <td className="py-1.5 break-all">
                                                        {formatAuditValue(
                                                            change.to,
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </section>
                            ) : null}

                            {entry.supportGrant ? (
                                <section className="grid gap-2">
                                    <h3 className="text-sm font-medium">
                                        {t('Under support grant')}
                                    </h3>
                                    <dl className="grid gap-2">
                                        <DetailItem label={t('Grant ID')}>
                                            <span
                                                dir="ltr"
                                                className="font-mono text-xs"
                                            >
                                                {entry.supportGrant.id}
                                            </span>
                                        </DetailItem>
                                        <DetailItem label={t('Grant reason')}>
                                            {entry.supportGrant.reason}
                                        </DetailItem>
                                    </dl>
                                </section>
                            ) : null}

                            {entry.reason ? (
                                <section className="grid gap-1">
                                    <h3 className="text-sm font-medium">
                                        {t('Reason')}
                                    </h3>
                                    <p className="text-sm whitespace-pre-wrap">
                                        {entry.reason}
                                    </p>
                                </section>
                            ) : null}

                            {metadata.length > 0 ? (
                                <section className="grid gap-2">
                                    <h3 className="text-sm font-medium">
                                        {t('Details')}
                                    </h3>
                                    <dl className="grid gap-2">
                                        {metadata.map(([key, value]) => (
                                            <DetailItem key={key} label={key}>
                                                {formatAuditValue(value)}
                                            </DetailItem>
                                        ))}
                                    </dl>
                                </section>
                            ) : null}

                            <section className="grid gap-2">
                                <h3 className="text-sm font-medium">
                                    {t('Request')}
                                </h3>
                                <dl className="grid gap-2">
                                    <DetailItem label={t('IP address')}>
                                        <span dir="ltr">
                                            {entry.ipAddress ?? '—'}
                                        </span>
                                    </DetailItem>
                                    <DetailItem label={t('Device')}>
                                        {entry.userAgent ?? '—'}
                                    </DetailItem>
                                    <DetailItem label={t('Request ID')}>
                                        <span
                                            dir="ltr"
                                            className="font-mono text-xs"
                                        >
                                            {entry.requestId ?? '—'}
                                        </span>
                                    </DetailItem>
                                    <DetailItem label={t('Entry ID')}>
                                        <span
                                            dir="ltr"
                                            className="font-mono text-xs"
                                        >
                                            {entry.id}
                                        </span>
                                    </DetailItem>
                                </dl>
                            </section>
                        </div>
                    </>
                ) : null}
            </SheetContent>
        </Sheet>
    );
}

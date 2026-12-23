import { CircleCheck, CircleX, TriangleAlert } from 'lucide-react';
import { Spinner } from '@/components/ui/spinner';
import type { PublicationReportData } from '@/features/course-lifecycle/types';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/** Id of the heading over the blockers, for whatever they switch off. */
export const PUBLICATION_BLOCKERS_ID = 'publication-blockers';

export type PublicationReportProps = {
    /**
     * The report as the server sent it. Undefined until it has answered;
     * null when this viewer gets no report.
     */
    report: PublicationReportData | null | undefined;
    loading: boolean;
};

/**
 * What stands between a course and publication (CRS-08), inside the publish
 * and submit dialogs: what must be fixed first, and what is worth a look
 * but does not block. It is one polite live region, so the outcome of the
 * check is announced when it arrives. The messages come translated from
 * the server.
 */
export function PublicationReport({ report, loading }: PublicationReportProps) {
    const { t } = useTranslation();
    const shown = loading ? null : (report ?? null);
    const blocked = shown !== null && shown.blockers.length > 0;

    return (
        <div
            role="status"
            aria-busy={loading || undefined}
            data-test="publication-report"
            data-state={
                loading
                    ? 'loading'
                    : shown === null
                      ? 'none'
                      : shown.ready
                        ? 'ready'
                        : 'blocked'
            }
            className={cn(
                'grid gap-3 text-sm',
                !loading && shown === null && 'hidden',
            )}
        >
            {loading ? (
                <p className="flex items-center gap-2 text-muted-foreground">
                    <Spinner className="shrink-0" />
                    {t('Checking whether the course is ready…')}
                </p>
            ) : null}

            {blocked ? (
                <div className="grid gap-1.5">
                    <h3
                        id={PUBLICATION_BLOCKERS_ID}
                        className="flex items-center gap-1.5 font-semibold text-danger"
                    >
                        <CircleX aria-hidden="true" className="size-4" />
                        {t('Fix these before publishing')}
                    </h3>
                    <ul className="grid list-disc gap-1 ps-5">
                        {shown.blockers.map((blocker, index) => (
                            <li
                                key={`${blocker.code}-${index}`}
                                data-test="publication-blocker"
                                data-code={blocker.code}
                                className="break-words"
                            >
                                {blocker.message}
                            </li>
                        ))}
                    </ul>
                </div>
            ) : null}

            {shown !== null && shown.warnings.length > 0 ? (
                <div className="grid gap-1.5">
                    <h3 className="flex items-center gap-1.5 font-semibold text-warning">
                        <TriangleAlert aria-hidden="true" className="size-4" />
                        {blocked
                            ? t('Also check these')
                            : t('You can still publish, but check these')}
                    </h3>
                    <ul className="grid list-disc gap-1 ps-5">
                        {shown.warnings.map((warning, index) => (
                            <li
                                key={`${warning.code}-${index}`}
                                data-test="publication-warning"
                                data-code={warning.code}
                                className="break-words"
                            >
                                {warning.message}
                            </li>
                        ))}
                    </ul>
                </div>
            ) : null}

            {shown !== null &&
            shown.blockers.length === 0 &&
            shown.warnings.length === 0 ? (
                <p className="flex items-center gap-1.5 text-success">
                    <CircleCheck
                        aria-hidden="true"
                        className="size-4 shrink-0"
                    />
                    {t('Ready to publish.')}
                </p>
            ) : null}
        </div>
    );
}

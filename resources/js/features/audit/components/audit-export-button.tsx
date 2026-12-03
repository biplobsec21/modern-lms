import { Download } from 'lucide-react';
import { useState } from 'react';
import { InputError } from '@/components/form/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { activeAuditFilters } from '@/features/audit/lib/format-audit-value';
import type { AuditFilters } from '@/features/audit/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { exportMethod } from '@/routes/organization/audit';

export type AuditExportButtonProps = {
    /** The filters applied to the list; the file holds the same entries. */
    filters: AuditFilters;
};

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function filenameFrom(disposition: string | null): string {
    const match = disposition?.match(/filename="?([^";]+)"?/);

    return match ? match[1] : 'audit-log.csv';
}

/**
 * Downloads the entries matching the current filters as CSV. The server
 * records the export and refuses more rows than its limit; that message is
 * shown under the button.
 */
export function AuditExportButton({ filters }: AuditExportButtonProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | undefined>();

    const download = async () => {
        setProcessing(true);
        setError(undefined);

        try {
            const response = await fetch(exportMethod.url(organization), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                body: JSON.stringify(
                    activeAuditFilters(
                        filters as Record<string, string | null>,
                    ),
                ),
            });

            if (!response.ok) {
                const body = (await response.json().catch(() => null)) as {
                    message?: string;
                    errors?: Record<string, string[]>;
                } | null;

                setError(
                    body?.errors?.export?.[0] ??
                        body?.message ??
                        t('The export could not be created. Try again.'),
                );

                return;
            }

            const url = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = filenameFrom(
                response.headers.get('Content-Disposition'),
            );
            document.body.append(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        } catch {
            setError(t('The export could not be created. Try again.'));
        } finally {
            setProcessing(false);
        }
    };

    return (
        <div className="flex flex-col items-end gap-1">
            <Button
                variant="outline"
                onClick={download}
                disabled={processing}
                aria-busy={processing || undefined}
                aria-describedby={error ? 'audit-export-error' : undefined}
            >
                {processing ? <Spinner /> : <Download aria-hidden="true" />}
                {t('Export CSV')}
            </Button>
            <InputError id="audit-export-error" message={error} />
        </div>
    );
}

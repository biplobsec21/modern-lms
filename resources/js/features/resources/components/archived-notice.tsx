import { Archive } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Shown on an archived resource: it is kept as it is until someone who may
 * change it restores it. Part of the page, not an alert, so it is a note.
 */
export function ArchivedNotice() {
    const { t } = useTranslation();

    return (
        <Alert
            role="note"
            className="border-warning/40 bg-warning-soft text-warning"
            data-test="resource-archived-notice"
        >
            <Archive aria-hidden="true" />
            <AlertDescription className="text-warning">
                {t(
                    'This resource is archived. It cannot be changed until it is restored.',
                )}
            </AlertDescription>
        </Alert>
    );
}

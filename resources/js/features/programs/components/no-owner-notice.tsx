import { TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Shown on a program whose owner is no longer an active member: it stays as
 * it is until someone who can manage programs names a new owner.
 */
export function NoOwnerNotice() {
    const { t } = useTranslation();

    return (
        <Alert
            role="status"
            className="border-warning/40 bg-warning-soft text-warning"
            data-test="program-no-owner"
        >
            <TriangleAlert aria-hidden="true" />
            <AlertDescription className="text-warning">
                {t(
                    'This program has no current owner. Someone who can manage programs needs to name one.',
                )}
            </AlertDescription>
        </Alert>
    );
}

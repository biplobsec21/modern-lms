import { TriangleAlert } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';

/**
 * Shown on a course whose owner is no longer an active member: it stays as
 * it is until someone who can manage courses names a new owner.
 */
export function NoOwnerNotice() {
    const { t } = useTranslation();

    return (
        <Alert
            role="status"
            className="border-warning/40 bg-warning-soft text-warning"
            data-test="course-no-owner"
        >
            <TriangleAlert aria-hidden="true" />
            <AlertDescription className="text-warning">
                {t(
                    'This course has no current owner. Someone who can manage courses needs to name one.',
                )}
            </AlertDescription>
        </Alert>
    );
}

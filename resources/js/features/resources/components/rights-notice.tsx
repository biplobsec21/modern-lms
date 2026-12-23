import { Scale } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';

export type RightsNoticeProps = {
    /** So the file field can name the notice as part of its description. */
    id?: string;
};

/**
 * What every form that uploads a file says next to its file field
 * (RES-10): an upload gives no right to share. It is part of the form, not
 * an alert, so it is a note. The library never calls a resource free, open
 * or licensed; it shows only the rights note a person wrote.
 */
export function RightsNotice({ id }: RightsNoticeProps) {
    const { t } = useTranslation();

    return (
        <Alert
            id={id}
            role="note"
            className="border-warning/40 bg-warning-soft text-warning"
            data-test="rights-notice"
        >
            <Scale aria-hidden="true" />
            <AlertDescription className="text-warning">
                {t(
                    'Uploading a file does not give your organization the right to share it. Add only material your organization may use for teaching, and say in the rights note what the rights are.',
                )}
            </AlertDescription>
        </Alert>
    );
}

import { AlertCircleIcon } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';

type AlertErrorProps = {
    errors: string[];
    /** Already translated. Defaults to "Something went wrong.". */
    title?: string;
};

/** Destructive alert listing one or more error messages (duplicates removed). */
export function AlertError({ errors, title }: AlertErrorProps) {
    const { t } = useTranslation();

    return (
        <Alert variant="destructive">
            <AlertCircleIcon aria-hidden="true" />
            <AlertTitle>{title || t('Something went wrong.')}</AlertTitle>
            <AlertDescription>
                <ul className="list-inside list-disc text-sm">
                    {Array.from(new Set(errors)).map((error, index) => (
                        <li key={index}>{error}</li>
                    ))}
                </ul>
            </AlertDescription>
        </Alert>
    );
}

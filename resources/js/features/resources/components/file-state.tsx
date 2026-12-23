import type { ResourceFileState } from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';

export type FileStateProps = {
    state: ResourceFileState;
    /** Told why a file was refused: one of the people who may change it. */
    canChange: boolean;
    /** Say that a refused file can be superseded or deleted. */
    supersedeHint: boolean;
};

/** Why a version's file has no download: its check is running or failed. */
export function FileState({ state, canChange, supersedeHint }: FileStateProps) {
    const { t } = useTranslation();

    if (state === 'checking') {
        return (
            <p data-test="file-state" data-state={state}>
                {t(
                    'This file is being checked. It can be downloaded once the check has passed.',
                )}
            </p>
        );
    }

    if (state === 'clean') {
        return (
            <p data-test="file-state" data-state="unavailable">
                {t('This file cannot be downloaded at the moment.')}
            </p>
        );
    }

    return (
        <div data-test="file-state" data-state={state} className="grid gap-0.5">
            <p className="text-danger">
                {t('This file was refused and cannot be downloaded.')}
            </p>
            {canChange ? (
                <p data-test="file-state-reason">
                    {state === 'infected'
                        ? t('A virus scanner flagged it.')
                        : t('It did not pass the file check.')}
                </p>
            ) : null}
            {supersedeHint ? (
                <p className="text-xs text-muted-foreground">
                    {t(
                        'Supersede the resource with another file, or delete it.',
                    )}
                </p>
            ) : null}
        </div>
    );
}

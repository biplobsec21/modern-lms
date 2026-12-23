import { useId } from 'react';
import { useTranslation } from '@/hooks/use-translation';

export type UploadProgressProps = {
    /** How much of the upload has been sent, 0 to 100. */
    percentage: number;
};

/**
 * How far the upload of a form's file has come, while the form is being
 * sent. The bar has the words next to it; the form announces once that the
 * upload has started, not every step.
 */
export function UploadProgress({ percentage }: UploadProgressProps) {
    const { t, locale } = useTranslation();
    const labelId = useId();
    const done = Math.min(100, Math.max(0, Math.round(percentage)));

    return (
        <div data-test="upload-progress" className="grid gap-1">
            <div className="flex items-center justify-between gap-2 text-xs">
                <span id={labelId}>{t('Uploading the file…')}</span>
                <span aria-hidden="true" className="tabular">
                    {new Intl.NumberFormat(locale, { style: 'percent' }).format(
                        done / 100,
                    )}
                </span>
            </div>
            <div
                role="progressbar"
                aria-labelledby={labelId}
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={done}
                className="h-1.5 w-full overflow-hidden rounded-full bg-muted"
            >
                <div
                    className="h-full rounded-full bg-accent-strong transition-[width]"
                    style={{ width: `${done}%` }}
                />
            </div>
        </div>
    );
}

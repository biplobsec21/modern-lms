import { useId } from 'react';
import { FileField } from '@/components/form/file-field';
import { RightsNotice } from '@/features/resources/components/rights-notice';
import { UploadProgress } from '@/features/resources/components/upload-progress';
import { formatFileSize } from '@/features/resources/lib/file-size';
import type { ResourceFormOptions } from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';

export type ResourceFileFieldProps = {
    /** The accepted types and the size limit, as the server enforces them. */
    file: ResourceFormOptions['file'];
    /** `errors.file`: a missing file or a refused upload. */
    error?: string;
    /** Inertia's upload progress while the form is being sent, else null. */
    progress: { percentage?: number } | null;
};

/**
 * The file field of the forms that upload (adding a file resource, and
 * superseding one), with the rights notice beside it (RES-10) and the
 * upload's progress under it. The server checks every upload again, so the
 * accepted types only help the file picker.
 */
export function ResourceFileField({
    file,
    error,
    progress,
}: ResourceFileFieldProps) {
    const { t, locale } = useTranslation();
    const noticeId = useId();

    return (
        <div className="grid gap-4 md:grid-cols-2">
            <div className="grid content-start gap-2">
                <FileField
                    name="file"
                    label={t('File')}
                    error={error}
                    hint={t(':types. Up to :size.', {
                        types: file.typesLabel,
                        size: formatFileSize(file.maxBytes, locale),
                    })}
                    accept={file.extensions
                        .map((extension) => `.${extension}`)
                        .join(',')}
                    required
                    describedBy={noticeId}
                    inputTestId="resource-file"
                />
                {progress ? (
                    <UploadProgress percentage={progress.percentage ?? 0} />
                ) : null}
                <p role="status" className="sr-only">
                    {progress ? t('Uploading the file…') : null}
                </p>
            </div>
            <RightsNotice id={noticeId} />
        </div>
    );
}

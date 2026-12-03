import type { StatusTone } from '@/components/data/status-badge';
import type { PendingUpload, UploadState } from '@/types/files';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';

const labels: Record<UploadState, TranslationKey> = {
    pending: 'Being checked',
    infected: 'Refused: the file failed the security check',
    rejected: 'Refused: the file could not be used',
};

const tones: Record<UploadState, StatusTone> = {
    pending: 'info',
    infected: 'danger',
    rejected: 'danger',
};

export type UploadStateDescription = {
    /** Translated label of the state. */
    label: string;
    tone: StatusTone;
    /** Still being checked: poll until this is false. */
    isPending: boolean;
    /** Will never be used: the user has to upload another file. */
    isRefused: boolean;
};

/** Describes an upload's check state for display, or null when there is none. */
export function useUploadState(
    upload: PendingUpload | null,
): UploadStateDescription | null {
    const { t } = useTranslation();

    if (upload === null) {
        return null;
    }

    return {
        label: t(labels[upload.state]),
        tone: tones[upload.state],
        isPending: upload.state === 'pending',
        isRefused: upload.state !== 'pending',
    };
}

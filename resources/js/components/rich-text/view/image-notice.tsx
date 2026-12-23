import { Hourglass, ImageOff, ShieldAlert } from 'lucide-react';
import type { RichTextImageState } from '@/components/rich-text/types';
import { useTranslation } from '@/hooks/use-translation';

export type ImageNoticeProps = {
    state: Exclude<RichTextImageState, 'ready'>;
    /** The image's size, when known, so the notice takes the same space. */
    width?: number;
    height?: number;
};

/**
 * What a document shows in place of an image that may not be shown: one
 * still being checked, one that failed its check, or one that is gone
 * (openspec: lesson-content, "Images that are not clean"). The reason is in
 * words; the icon only repeats it.
 */
export function ImageNotice({ state, width, height }: ImageNoticeProps) {
    const { t } = useTranslation();

    const { Icon, message } = {
        pending: {
            Icon: Hourglass,
            message: t('This image is being checked.'),
        },
        refused: {
            Icon: ShieldAlert,
            message: t(
                'This image was removed because it failed the safety check.',
            ),
        },
        unavailable: {
            Icon: ImageOff,
            message: t('This image is not available.'),
        },
    }[state];

    return (
        <div
            role="note"
            className="flex max-w-full min-w-48 items-center justify-center gap-2 rounded-md border border-dashed border-muted-foreground/50 bg-muted p-3 text-center text-sm text-muted-foreground"
            style={
                width && height
                    ? { aspectRatio: `${width} / ${height}`, width }
                    : undefined
            }
            data-test="rich-text-image-notice"
            data-state={state}
        >
            <Icon aria-hidden="true" className="size-4 shrink-0" />
            <span>{message}</span>
        </div>
    );
}

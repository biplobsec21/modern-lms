import type { ReactNodeViewProps } from '@tiptap/react';
import { NodeViewWrapper } from '@tiptap/react';
import { Pencil } from 'lucide-react';
import { use } from 'react';
import { RichTextEditorContext } from '@/components/rich-text/editor/editor-context';
import { useImageEntry } from '@/components/rich-text/editor/use-image-entry';
import { ImageNotice } from '@/components/rich-text/view/image-notice';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/** A measured size in pixels, or nothing. */
function dimension(value: unknown): number | undefined {
    return typeof value === 'number' && Number.isFinite(value) && value > 0
        ? Math.round(value)
        : undefined;
}

/**
 * An image as the editor shows it (CRS-06, A11Y-09). A file that is ready
 * is shown; one that is still being checked, failed its check or is gone
 * gets the viewer's notice in its place. Under it the author sees the
 * alternative text that was given. When the image is selected, a button
 * beside that text (and the Enter key) opens the dialog to change it.
 */
export function ImageNodeView({ node, selected, getPos }: ReactNodeViewProps) {
    const { t } = useTranslation();
    const context = use(RichTextEditorContext);

    const file = typeof node.attrs.file === 'string' ? node.attrs.file : '';
    const alt = typeof node.attrs.alt === 'string' ? node.attrs.alt : '';
    const decorative = node.attrs.decorative === true;
    const width = dimension(node.attrs.width);
    const height = dimension(node.attrs.height);

    const entry = useImageEntry(context?.images, file);
    const url = entry?.state === 'ready' ? entry.url : null;

    const edit = () => {
        const pos = getPos();

        if (typeof pos === 'number') {
            context?.requests.send({ type: 'image', pos });
        }
    };

    return (
        <NodeViewWrapper
            className={cn(
                // Wide enough for the line under a small image.
                'w-fit max-w-full min-w-56 rounded-md',
                selected && 'outline-2 outline-offset-2 outline-ring',
            )}
            data-test="rt-image-node"
            data-state={entry?.state ?? 'pending'}
        >
            {url !== null ? (
                <img
                    src={url}
                    alt={decorative ? '' : alt}
                    width={width}
                    height={height}
                    draggable={false}
                    decoding="async"
                    className="h-auto max-w-full rounded-md"
                    onError={() => void context?.images.refresh(file, url)}
                />
            ) : (
                <ImageNotice
                    state={
                        entry && entry.state !== 'ready'
                            ? entry.state
                            : entry
                              ? 'unavailable'
                              : 'pending'
                    }
                    width={width}
                    height={height}
                />
            )}

            {entry?.state === 'pending' && entry.stalled ? (
                <p className="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <span role="status">
                        {t('This image is still being checked.')}
                    </span>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => context?.images.retry(file)}
                        data-test="rt-image-check-again"
                    >
                        {t('Check again')}
                    </Button>
                </p>
            ) : null}

            <div className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                <p
                    className="min-w-0 flex-1 text-xs break-words text-muted-foreground"
                    data-test="rt-image-alt"
                >
                    {decorative
                        ? t('Decorative image')
                        : alt.trim() === ''
                          ? t('No alternative text')
                          : t('Alternative text: :text', { text: alt })}
                </p>
                {selected ? (
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        onClick={edit}
                        data-test="rt-image-edit"
                    >
                        <Pencil aria-hidden="true" />
                        {t('Edit image description')}
                    </Button>
                ) : null}
            </div>
        </NodeViewWrapper>
    );
}

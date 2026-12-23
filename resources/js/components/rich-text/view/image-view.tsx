import { use } from 'react';
import type { RichTextNode } from '@/components/rich-text/types';
import { ImageNotice } from '@/components/rich-text/view/image-notice';
import { RichTextViewContext } from '@/components/rich-text/view/view-context';

export type ImageViewProps = {
    node: RichTextNode;
};

/** A measured size in pixels, or nothing when it was not sent or is wrong. */
function dimension(value: unknown): number | undefined {
    return typeof value === 'number' && Number.isFinite(value) && value > 0
        ? Math.round(value)
        : undefined;
}

/**
 * An image part of a document (CRS-21, A11Y-09). The part names a stored
 * file, never an address: the image is shown only when the server says that
 * file is ready and gives a link to it. Otherwise a notice takes its place.
 * A decorative image has empty alternative text and is hidden from
 * assistive technology.
 */
export function ImageView({ node }: ImageViewProps) {
    const { images } = use(RichTextViewContext);
    const { file, alt, decorative } = node.attrs ?? {};
    const width = dimension(node.attrs?.width);
    const height = dimension(node.attrs?.height);

    const image =
        typeof file === 'string' && Object.hasOwn(images, file)
            ? images[file]
            : undefined;

    if (image?.state === 'ready' && typeof image.url === 'string') {
        const isDecorative = decorative === true;

        return (
            <img
                src={image.url}
                alt={!isDecorative && typeof alt === 'string' ? alt : ''}
                aria-hidden={isDecorative ? true : undefined}
                width={width}
                height={height}
                loading="lazy"
                decoding="async"
                className="h-auto max-w-full rounded-md"
                data-test="rich-text-image"
            />
        );
    }

    const state =
        image?.state === 'pending' || image?.state === 'refused'
            ? image.state
            : 'unavailable';

    return <ImageNotice state={state} width={width} height={height} />;
}

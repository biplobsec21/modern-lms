import { mergeAttributes, Node } from '@tiptap/core';
import { ReactNodeViewRenderer } from '@tiptap/react';
import { ImageNodeView } from '@/components/rich-text/editor/image-node-view';

/** A stored file's identifier, as App\Domain\RichText\DocumentSchema reads it. */
export const FILE_ID = /^[0-9A-HJKMNP-TV-Z]{26}$/i;

/** The longest alternative text the server stores. */
export const MAX_ALTERNATIVE_TEXT = 300;

/** A size in whole pixels read from an attribute, or null. */
function pixels(value: string | null): number | null {
    const size = Number(value);

    return Number.isInteger(size) && size >= 1 && size <= 10_000 ? size : null;
}

/**
 * An image of a document (CRS-21, A11Y-09). It names a stored file by its
 * identifier and never holds an address. It is read back only from the
 * element this editor writes when its own content is copied, so an `<img>`
 * pasted from a web page or a word processor is dropped.
 */
export const ImageNode = Node.create({
    name: 'image',

    group: 'block',

    atom: true,

    selectable: true,

    draggable: false,

    addAttributes() {
        return {
            file: {
                default: '',
                parseHTML: (element) => element.getAttribute('data-file') ?? '',
                renderHTML: (attributes) => ({
                    'data-file': String(attributes.file),
                }),
            },
            alt: {
                default: '',
                parseHTML: (element) =>
                    (element.getAttribute('data-alt') ?? '').slice(
                        0,
                        MAX_ALTERNATIVE_TEXT,
                    ),
                renderHTML: (attributes) => ({
                    'data-alt': String(attributes.alt),
                }),
            },
            decorative: {
                default: false,
                parseHTML: (element) =>
                    element.getAttribute('data-decorative') === 'true',
                renderHTML: (attributes) => ({
                    'data-decorative': attributes.decorative ? 'true' : 'false',
                }),
            },
            width: {
                default: null,
                parseHTML: (element) =>
                    pixels(element.getAttribute('data-width')),
                renderHTML: (attributes) =>
                    attributes.width
                        ? { 'data-width': String(attributes.width) }
                        : {},
            },
            height: {
                default: null,
                parseHTML: (element) =>
                    pixels(element.getAttribute('data-height')),
                renderHTML: (attributes) =>
                    attributes.height
                        ? { 'data-height': String(attributes.height) }
                        : {},
            },
        };
    },

    parseHTML() {
        return [
            {
                tag: 'div[data-rich-text-image]',
                getAttrs: (element) =>
                    FILE_ID.test(element.getAttribute('data-file') ?? '')
                        ? null
                        : false,
            },
        ];
    },

    renderHTML({ HTMLAttributes }) {
        return [
            'div',
            mergeAttributes({ 'data-rich-text-image': '' }, HTMLAttributes),
        ];
    },

    addNodeView() {
        return ReactNodeViewRenderer(ImageNodeView);
    },
});

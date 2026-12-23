import { mergeAttributes } from '@tiptap/core';
import { Heading } from '@tiptap/extension-heading';
import {
    HEADING_CLASSES,
    headingLevel,
} from '@/components/rich-text/view/classes';

/**
 * Headings of a document (A11Y-09): levels 2 to 4, because level 1 is the
 * title of the page that shows the document. A pasted heading of another
 * level becomes the nearest allowed one, as the server would store it.
 */
export const DocumentHeading = Heading.extend({
    addAttributes() {
        return { level: { default: 2, rendered: false } };
    },

    parseHTML() {
        return ([1, 2, 3, 4, 5, 6] as const).map((level) => ({
            tag: `h${level}`,
            attrs: { level: Math.min(4, Math.max(2, level)) },
        }));
    },

    renderHTML({ node, HTMLAttributes }) {
        const level = headingLevel(node.attrs.level);

        return [
            `h${level}`,
            mergeAttributes(this.options.HTMLAttributes, HTMLAttributes, {
                class: HEADING_CLASSES[level],
            }),
            0,
        ];
    },
}).configure({ levels: [2, 3, 4] });

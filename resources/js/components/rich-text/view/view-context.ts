import { createContext } from 'react';
import type {
    RichTextImages,
    RichTextNode,
} from '@/components/rich-text/types';

export type RichTextViewContextValue = {
    /** The images of the document, by file id. */
    images: RichTextImages;
    /** Each table's place among the document's tables, counted from 1. */
    tableNumbers: Map<RichTextNode, number>;
};

/**
 * What the parts of one document share, so that nested parts need not pass
 * it down by hand.
 */
export const RichTextViewContext = createContext<RichTextViewContextValue>({
    images: {},
    tableNumbers: new Map(),
});

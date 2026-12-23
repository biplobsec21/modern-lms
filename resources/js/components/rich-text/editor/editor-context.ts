import { createContext } from 'react';
import type { EditorRequests } from '@/components/rich-text/editor/editor-requests';
import type { ImageStatusStore } from '@/components/rich-text/editor/image-status-store';

export type RichTextEditorContextValue = {
    /** Where the images of the document stand. */
    images: ImageStatusStore;
    /** How a part inside the text asks for its dialog. */
    requests: EditorRequests;
};

/**
 * What the parts rendered inside the text (images, formulas) share with the
 * editor around them. It is null outside an editor.
 */
export const RichTextEditorContext =
    createContext<RichTextEditorContextValue | null>(null);

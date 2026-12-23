import type {
    RichTextDocument,
    RichTextImages,
} from '@/components/rich-text/types';
import { BlockNodes } from '@/components/rich-text/view/block-nodes';
import { DOCUMENT_CLASS } from '@/components/rich-text/view/classes';
import { numberTables } from '@/components/rich-text/view/number-tables';
import { RichTextViewContext } from '@/components/rich-text/view/view-context';

export type RichTextViewProps = {
    document: RichTextDocument;
    /** The document's images by file id; an image missing here is not shown. */
    images?: RichTextImages;
};

const NO_IMAGES: RichTextImages = {};

/**
 * Shows a rich-text document read-only (CRS-21, A11Y-09; openspec:
 * rich-text). Each known part becomes a React element and text is always
 * React text, so nothing stored is ever read as markup; parts and marks this
 * does not know are skipped. It does not load the editor, and loads the
 * formula renderer only when the document has a formula.
 */
export function RichTextView({
    document,
    images = NO_IMAGES,
}: RichTextViewProps) {
    const nodes = Array.isArray(document.content) ? document.content : [];

    return (
        <RichTextViewContext
            value={{ images, tableNumbers: numberTables(nodes) }}
        >
            <div className={DOCUMENT_CLASS}>
                <BlockNodes nodes={nodes} />
            </div>
        </RichTextViewContext>
    );
}

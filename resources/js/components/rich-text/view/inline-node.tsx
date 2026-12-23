import type { ReactNode } from 'react';
import type { RichTextNode } from '@/components/rich-text/types';
import { FormulaView } from '@/components/rich-text/view/formula-view';
import { MarkView } from '@/components/rich-text/view/mark-view';

export type InlineNodeProps = {
    node: RichTextNode;
};

/** The element for an inline part, or null for a type this does not know. */
function inlineContent(node: RichTextNode): ReactNode {
    switch (node.type) {
        case 'text':
            // Always React text: markup typed into a document shows as the
            // characters that were typed.
            return typeof node.text === 'string' ? node.text : null;
        case 'hardBreak':
            return <br />;
        case 'formula':
            return <FormulaView latex={node.attrs?.latex} block={false} />;
        default:
            return null;
    }
}

/**
 * One inline part of a document (text, a line break or a formula inside a
 * sentence) wrapped in its marks, the first mark outermost (CRS-21).
 */
export function InlineNode({ node }: InlineNodeProps) {
    const content = inlineContent(node);

    if (content === null) {
        return null;
    }

    const marks = Array.isArray(node.marks) ? node.marks : [];

    return marks.reduceRight<ReactNode>(
        (children, mark, index) => (
            // Marks of a stored part never change order.
            <MarkView key={index} mark={mark}>
                {children}
            </MarkView>
        ),
        content,
    );
}

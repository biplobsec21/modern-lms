import type { ReactNode } from 'react';
import type { RichTextNode } from '@/components/rich-text/types';
import {
    BLOCKQUOTE_CLASS,
    BULLET_LIST_CLASS,
    CODE_BLOCK_CLASS,
    HEADING_CLASSES,
    headingLevel,
    LIST_ITEM_CLASS,
    ORDERED_LIST_CLASS,
    PARAGRAPH_CLASS,
    RULE_CLASS,
} from '@/components/rich-text/view/classes';
import { FormulaView } from '@/components/rich-text/view/formula-view';
import { ImageView } from '@/components/rich-text/view/image-view';
import { InlineNodes } from '@/components/rich-text/view/inline-nodes';
import { TableView } from '@/components/rich-text/view/table-view';

export type BlockNodesProps = {
    /** The `content` of the document or of a part that holds blocks. */
    nodes: RichTextNode[] | undefined;
};

const HEADING_TAGS = { 2: 'h2', 3: 'h3', 4: 'h4' } as const;

/** A code block holds plain text only; marks and other parts are left out. */
function plainText(nodes: RichTextNode[] | undefined): string {
    return (Array.isArray(nodes) ? nodes : [])
        .map((node) => (typeof node.text === 'string' ? node.text : ''))
        .join('');
}

/** The element for one block part, or null for a type this does not know. */
function renderBlock(node: RichTextNode, key: number): ReactNode {
    switch (node.type) {
        case 'paragraph':
            return (
                <p key={key} className={PARAGRAPH_CLASS}>
                    <InlineNodes nodes={node.content} />
                </p>
            );
        case 'heading': {
            const level = headingLevel(node.attrs?.level);
            const Tag = HEADING_TAGS[level];

            return (
                <Tag key={key} className={HEADING_CLASSES[level]}>
                    <InlineNodes nodes={node.content} />
                </Tag>
            );
        }
        case 'bulletList':
            return (
                <ul key={key} className={BULLET_LIST_CLASS}>
                    <BlockNodes nodes={node.content} />
                </ul>
            );
        case 'orderedList': {
            const start = node.attrs?.start;

            return (
                <ol
                    key={key}
                    start={
                        typeof start === 'number' && Number.isInteger(start)
                            ? start
                            : undefined
                    }
                    className={ORDERED_LIST_CLASS}
                >
                    <BlockNodes nodes={node.content} />
                </ol>
            );
        }
        case 'listItem':
            return (
                <li key={key} className={LIST_ITEM_CLASS}>
                    <BlockNodes nodes={node.content} />
                </li>
            );
        case 'blockquote':
            return (
                <blockquote key={key} className={BLOCKQUOTE_CLASS}>
                    <BlockNodes nodes={node.content} />
                </blockquote>
            );
        case 'codeBlock':
            // Code reads left to right in every language, and wraps instead
            // of scrolling so it needs no scroll region of its own.
            return (
                <pre key={key} dir="ltr" className={CODE_BLOCK_CLASS}>
                    <code>{plainText(node.content)}</code>
                </pre>
            );
        case 'horizontalRule':
            return <hr key={key} className={RULE_CLASS} />;
        case 'table':
            return (
                <TableView
                    key={key}
                    node={node}
                    renderBlocks={(nodes) => <BlockNodes nodes={nodes} />}
                />
            );
        case 'image':
            return <ImageView key={key} node={node} />;
        case 'formulaBlock':
            return <FormulaView key={key} latex={node.attrs?.latex} block />;
        default:
            return null;
    }
}

/**
 * The block parts of a document, in order (CRS-21). Each known type becomes
 * its own element; a type this does not know is skipped with all it holds,
 * which makes this list a second allow-list after the server's.
 */
export function BlockNodes({ nodes }: BlockNodesProps) {
    // A stored document does not change while it is shown, so a part's
    // position identifies it.
    return (Array.isArray(nodes) ? nodes : []).map(renderBlock);
}

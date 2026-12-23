import type { Extensions } from '@tiptap/core';
import { Subscript } from '@tiptap/extension-subscript';
import { Superscript } from '@tiptap/extension-superscript';
import { TableKit } from '@tiptap/extension-table';
import { StarterKit } from '@tiptap/starter-kit';
import { DocumentHeading } from '@/components/rich-text/editor/document-heading';
import type { EditorRequests } from '@/components/rich-text/editor/editor-requests';
import { EditorShortcuts } from '@/components/rich-text/editor/editor-shortcuts';
import { FlatTables } from '@/components/rich-text/editor/flat-tables';
import {
    FormulaBlockNode,
    FormulaNode,
} from '@/components/rich-text/editor/formula-nodes';
import { ImageNode } from '@/components/rich-text/editor/image-node';
import { LanguageMark } from '@/components/rich-text/editor/language-mark';
import { isLinkAddress } from '@/components/rich-text/editor/link-address';
import {
    DocumentTableCell,
    DocumentTableHeader,
} from '@/components/rich-text/editor/table-cells';
import {
    BLOCKQUOTE_CLASS,
    BOLD_CLASS,
    BULLET_LIST_CLASS,
    CODE_BLOCK_CLASS,
    CODE_CLASS,
    ITALIC_CLASS,
    LINK_CLASS,
    LIST_ITEM_CLASS,
    ORDERED_LIST_CLASS,
    PARAGRAPH_CLASS,
    RULE_CLASS,
    TABLE_CELL_CLASS,
    TABLE_CLASS,
    TABLE_HEADER_CLASS,
} from '@/components/rich-text/view/classes';

export type EditorExtensionsOptions = {
    /** The language codes a run of text can be marked with. */
    languageCodes: string[];
    requests: EditorRequests;
};

/**
 * Everything the editor can hold (CRS-21). This list and
 * App\Domain\RichText\DocumentSchema describe the same document: paragraphs,
 * headings 2 to 4, lists, quotations, code blocks, rules, line breaks,
 * tables, images and formulas, with the marks bold, italic, code, subscript,
 * superscript, link and language. Strike-through and underline are off
 * (underline is mistaken for a link), links never open while editing, and
 * tables cannot be resized, merged or nested. Each element gets the classes
 * the viewer uses, so the text looks the same while it is written.
 */
export function editorExtensions({
    languageCodes,
    requests,
}: EditorExtensionsOptions): Extensions {
    return [
        StarterKit.configure({
            // Replaced by DocumentHeading below.
            heading: false,
            strike: false,
            underline: false,
            paragraph: { HTMLAttributes: { class: PARAGRAPH_CLASS } },
            bulletList: { HTMLAttributes: { class: BULLET_LIST_CLASS } },
            orderedList: { HTMLAttributes: { class: ORDERED_LIST_CLASS } },
            listItem: { HTMLAttributes: { class: LIST_ITEM_CLASS } },
            blockquote: { HTMLAttributes: { class: BLOCKQUOTE_CLASS } },
            codeBlock: {
                // Code reads left to right in every language.
                HTMLAttributes: { class: CODE_BLOCK_CLASS, dir: 'ltr' },
            },
            horizontalRule: { HTMLAttributes: { class: RULE_CLASS } },
            bold: { HTMLAttributes: { class: BOLD_CLASS } },
            italic: { HTMLAttributes: { class: ITALIC_CLASS } },
            code: { HTMLAttributes: { class: CODE_CLASS } },
            link: {
                openOnClick: false,
                // A typed address would become a link whose text is its own
                // address, which the accessibility check reports.
                autolink: false,
                defaultProtocol: 'https',
                isAllowedUri: (address) => isLinkAddress(address),
                HTMLAttributes: { class: LINK_CLASS },
            },
        }),
        DocumentHeading,
        Subscript,
        Superscript,
        TableKit.configure({
            table: {
                resizable: false,
                allowTableNodeSelection: false,
                // No custom view: the table is rendered as plain elements
                // inside a wrapper that scrolls sideways.
                View: null,
                renderWrapper: true,
                HTMLAttributes: { class: TABLE_CLASS },
            },
            // Replaced by the cells below, which hold no nested table.
            tableCell: false,
            tableHeader: false,
        }),
        DocumentTableCell.configure({
            HTMLAttributes: { class: TABLE_CELL_CLASS },
        }),
        DocumentTableHeader.configure({
            HTMLAttributes: { class: TABLE_HEADER_CLASS },
        }),
        FlatTables,
        ImageNode,
        FormulaNode,
        FormulaBlockNode,
        LanguageMark.configure({ codes: languageCodes }),
        EditorShortcuts.configure({ requests }),
    ];
}

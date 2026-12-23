import { TableCell, TableHeader } from '@tiptap/extension-table';

/*
 * The cells of a table (A11Y-09). A cell holds every block except another
 * table, which a screen reader could not read, and never spans rows or
 * columns: a span pasted from elsewhere is read as 1.
 */

const CELL_CONTENT =
    '(paragraph | heading | bulletList | orderedList | blockquote | codeBlock | horizontalRule | image | formulaBlock)+';

/** The table code needs these attributes to exist; they never change. */
function fixedSpan() {
    return {
        colspan: {
            default: 1,
            parseHTML: () => 1,
            renderHTML: () => ({}),
        },
        rowspan: {
            default: 1,
            parseHTML: () => 1,
            renderHTML: () => ({}),
        },
        colwidth: {
            default: null,
            parseHTML: () => null,
            renderHTML: () => ({}),
        },
    };
}

export const DocumentTableCell = TableCell.extend({
    content: CELL_CONTENT,
    addAttributes: fixedSpan,
});

export const DocumentTableHeader = TableHeader.extend({
    content: CELL_CONTENT,
    addAttributes: fixedSpan,
});

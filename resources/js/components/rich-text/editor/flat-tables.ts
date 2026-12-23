import { Extension } from '@tiptap/core';
import type { Node as DocumentNode } from '@tiptap/pm/model';
import { Plugin, PluginKey } from '@tiptap/pm/state';

const isCell = (node: DocumentNode) =>
    node.type.name === 'tableCell' || node.type.name === 'tableHeader';

/** The first table that sits anywhere inside another table, if there is one. */
function nestedTable(
    doc: DocumentNode,
): { node: DocumentNode; pos: number } | null {
    let found: { node: DocumentNode; pos: number } | null = null;

    doc.descendants((node, pos) => {
        if (found !== null) {
            return false;
        }

        if (node.type.name !== 'table') {
            return true;
        }

        // Positions inside `node` count from the start of its content.
        node.descendants((inner, innerPos) => {
            if (found === null && inner.type.name === 'table') {
                found = { node: inner, pos: pos + 1 + innerPos };
            }

            return found === null;
        });

        return false;
    });

    return found;
}

/**
 * Keeps tables out of tables (A11Y-09): a screen reader cannot read a table
 * inside a table. A cell does not take a table directly, but pasted content
 * can still bring one in wrapped in a quotation or a list. Whenever that
 * happens, the inner table is replaced by what its cells hold, in reading
 * order, so no text is lost.
 */
export const FlatTables = Extension.create({
    name: 'flatTables',

    addProseMirrorPlugins() {
        return [
            new Plugin({
                key: new PluginKey('flatTables'),
                // Runs again after its own change, so a table three levels
                // deep is flattened one level at a time.
                appendTransaction: (transactions, _before, state) => {
                    if (!transactions.some((tr) => tr.docChanged)) {
                        return null;
                    }

                    const nested = nestedTable(state.doc);

                    if (nested === null) {
                        return null;
                    }

                    const blocks: DocumentNode[] = [];

                    nested.node.descendants((node) => {
                        if (!isCell(node)) {
                            return true;
                        }

                        node.forEach((block) => {
                            blocks.push(block);
                        });

                        return false;
                    });

                    return state.tr.replaceWith(
                        nested.pos,
                        nested.pos + nested.node.nodeSize,
                        blocks,
                    );
                },
            }),
        ];
    },
});

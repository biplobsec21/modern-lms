import type { Editor } from '@tiptap/core';
import type { Node as DocumentNode } from '@tiptap/pm/model';
import { NodeSelection, Selection, TextSelection } from '@tiptap/pm/state';

/**
 * The selection for the part at `path`: the index to follow at every level,
 * from the document down, as the server reports it. A piece of text (a
 * link) is selected whole, an image or a formula is selected as one thing,
 * and for anything else the cursor goes to its first text position, which
 * for a table is its first cell. Null when the path leads nowhere.
 */
export function selectionAtPath(
    doc: DocumentNode,
    path: number[],
): Selection | null {
    if (path.length === 0) {
        return null;
    }

    let node = doc;
    // Where the content of `node` starts.
    let start = 0;
    // Where `node` itself starts.
    let pos = 0;

    for (const index of path) {
        if (!Number.isInteger(index) || index < 0 || index >= node.childCount) {
            return null;
        }

        pos = start;

        for (let before = 0; before < index; before++) {
            pos += node.child(before).nodeSize;
        }

        node = node.child(index);
        start = pos + 1;
    }

    if (node.isText) {
        return TextSelection.create(doc, pos, pos + node.nodeSize);
    }

    if (node.isLeaf && NodeSelection.isSelectable(node)) {
        return NodeSelection.create(doc, pos);
    }

    return Selection.near(doc.resolve(Math.min(pos + 1, doc.content.size)));
}

/**
 * Moves the selection to the part an accessibility issue is about (A11Y-09)
 * and puts focus in the text. When the path no longer leads anywhere,
 * because the text changed since the check, nothing happens.
 */
export function selectPath(editor: Editor, path: number[]): boolean {
    const selection = selectionAtPath(editor.state.doc, path);

    if (selection === null) {
        return false;
    }

    editor.view.dispatch(
        editor.state.tr.setSelection(selection).scrollIntoView(),
    );
    editor.commands.focus();

    return true;
}

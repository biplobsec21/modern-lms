import type { Editor } from '@tiptap/core';

/** How many images the document in the editor holds. */
export function countImages(editor: Editor): number {
    let count = 0;

    editor.state.doc.descendants((node) => {
        if (node.type.name === 'image') {
            count++;
        }
    });

    return count;
}

/** The part at a position when it is of one of the named types, else null. */
export function nodeOfType(editor: Editor, pos: number, types: string[]) {
    const { doc } = editor.state;

    if (pos < 0 || pos > doc.content.size) {
        return null;
    }

    const node = doc.nodeAt(pos);

    return node && types.includes(node.type.name) ? node : null;
}

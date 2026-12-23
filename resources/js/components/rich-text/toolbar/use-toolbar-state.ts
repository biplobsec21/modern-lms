import { findParentNode } from '@tiptap/core';
import type { Editor } from '@tiptap/core';
import { useEditorState } from '@tiptap/react';

/** The text styles the toolbar offers; null where none applies. */
export type TextStyle = 'paragraph' | 'heading2' | 'heading3' | 'heading4';

function textStyle(editor: Editor): TextStyle | null {
    for (const level of [2, 3, 4] as const) {
        if (editor.isActive('heading', { level })) {
            return `heading${level}`;
        }
    }

    return editor.isActive('paragraph') ? 'paragraph' : null;
}

/**
 * What the toolbar shows, read from the editor: which controls are on,
 * which apply where the cursor is, and the shape of the table around it.
 * Plain values only, so that two readings can be compared.
 */
function readToolbarState(editor: Editor) {
    const can = editor.can();
    const language: unknown = editor.getAttributes('language').code;
    const codeBlock = editor.isActive('codeBlock');
    const table = findParentNode((node) => node.type.name === 'table')(
        editor.state.selection,
    )?.node;
    const firstRow = table?.firstChild ?? null;

    let headerRow = firstRow !== null && firstRow.childCount > 0;
    let headerColumn = table !== undefined;

    firstRow?.forEach((cell) => {
        headerRow &&= cell.type.name === 'tableHeader';
    });
    table?.forEach((row) => {
        headerColumn &&= row.firstChild?.type.name === 'tableHeader';
    });

    return {
        textStyle: textStyle(editor),
        bold: editor.isActive('bold'),
        italic: editor.isActive('italic'),
        code: editor.isActive('code'),
        subscript: editor.isActive('subscript'),
        superscript: editor.isActive('superscript'),
        bulletList: editor.isActive('bulletList'),
        orderedList: editor.isActive('orderedList'),
        blockquote: editor.isActive('blockquote'),
        codeBlock,
        link: editor.isActive('link'),
        language: typeof language === 'string' ? language : null,
        inTable: table !== undefined,
        tableRows: table?.childCount ?? 0,
        tableColumns: firstRow?.childCount ?? 0,
        headerRow,
        headerColumn,
        // Whether each mark can be switched where the cursor is: none can
        // inside a code block, and inside inline code only code itself.
        canBold: can.toggleBold(),
        canItalic: can.toggleItalic(),
        canCode: can.toggleCode(),
        canSubscript: can.toggleSubscript(),
        canSuperscript: can.toggleSuperscript(),
        canLanguage: can.setMark('language', { code: 'en' }),
        canLink: can.setLink({ href: 'https://example.com' }),
        /** A table, image, rule or formula can be put here. */
        canInsert: !codeBlock,
        canUndo: can.undo(),
        canRedo: can.redo(),
    };
}

export type ToolbarState = ReturnType<typeof readToolbarState>;

/**
 * The toolbar's state, kept in step with the editor. The editor object
 * itself never changes, so its state must be read through this hook: a
 * component that asked the editor directly while rendering would show the
 * answer from its first render for ever.
 */
export function useToolbarState(editor: Editor): ToolbarState {
    return useEditorState({
        editor,
        selector: (snapshot) => readToolbarState(snapshot.editor),
    });
}

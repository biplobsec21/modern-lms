import { Extension } from '@tiptap/core';
import { NodeSelection } from '@tiptap/pm/state';
import type { EditorRequests } from '@/components/rich-text/editor/editor-requests';

export type EditorShortcutsOptions = {
    requests: EditorRequests | null;
};

/**
 * Keyboard shortcuts that open something instead of changing the text
 * (A11Y-05): Enter on a selected image or formula opens its dialog and
 * Alt-F10 moves to the toolbar. There is no shortcut for the link dialog:
 * Mod-K, the usual one, opens the application's search.
 */
export const EditorShortcuts = Extension.create<EditorShortcutsOptions>({
    name: 'editorShortcuts',

    // Ahead of the built-in Enter, which would add a paragraph instead.
    priority: 1000,

    addOptions() {
        return { requests: null };
    },

    addKeyboardShortcuts() {
        const send = this.options.requests;

        return {
            Enter: ({ editor }) => {
                const { selection } = editor.state;

                if (!send || !(selection instanceof NodeSelection)) {
                    return false;
                }

                const name = selection.node.type.name;

                if (name === 'image') {
                    send.send({ type: 'image', pos: selection.from });

                    return true;
                }

                if (name === 'formula' || name === 'formulaBlock') {
                    send.send({ type: 'formula', pos: selection.from });

                    return true;
                }

                return false;
            },
            'Alt-F10': () => {
                send?.send({ type: 'toolbar' });

                return send !== null;
            },
        };
    },
});

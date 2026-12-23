import type { Editor } from '@tiptap/core';
import {
    Bold,
    Code,
    Image,
    Italic,
    Link,
    List,
    ListOrdered,
    Minus,
    Redo2,
    Sigma,
    SquareCode,
    Subscript,
    Superscript,
    TextQuote,
    Undo2,
} from 'lucide-react';
import type { Ref } from 'react';
import type { RichTextLanguage } from '@/components/rich-text/editor/image-options';
import { LanguageMenu } from '@/components/rich-text/toolbar/language-menu';
import { TableMenu } from '@/components/rich-text/toolbar/table-menu';
import { TextStyleMenu } from '@/components/rich-text/toolbar/text-style-menu';
import { ToolbarButton } from '@/components/rich-text/toolbar/toolbar-button';
import { ToolbarContext } from '@/components/rich-text/toolbar/toolbar-context';
import { ToolbarDivider } from '@/components/rich-text/toolbar/toolbar-divider';
import { useRovingFocus } from '@/components/rich-text/toolbar/use-roving-focus';
import { useToolbarState } from '@/components/rich-text/toolbar/use-toolbar-state';
import { useTranslation } from '@/hooks/use-translation';

export type ToolbarProps = {
    editor: Editor;
    languages: RichTextLanguage[];
    /** The id of the text the toolbar acts on. */
    controls: string;
    /** Opens the link dialog for the selection. */
    onLink: () => void;
    /** Opens the dialog that adds an image. */
    onImage: () => void;
    /** Opens the dialog that adds a formula. */
    onFormula: () => void;
    ref?: Ref<HTMLDivElement>;
};

/**
 * The editor's toolbar (A11Y-05; openspec: rich-text, "Editing by
 * keyboard"): one control for every part and mark a document may hold. It
 * is one stop in the tab order; the arrow keys, Home and End move between
 * its controls and Escape goes back to the text. Using a control puts
 * focus back in the text. Its state is read through `useToolbarState`,
 * never from the editor while rendering.
 */
export function Toolbar({
    editor,
    languages,
    controls,
    onLink,
    onImage,
    onFormula,
    ref,
}: ToolbarProps) {
    const { t, direction } = useTranslation();
    const state = useToolbarState(editor);
    const roving = useRovingFocus('heading', direction);

    return (
        <ToolbarContext value={roving.tabStop}>
            <div
                ref={ref}
                role="toolbar"
                aria-label={t('Formatting')}
                aria-controls={controls}
                className="flex flex-wrap items-center gap-0.5 border-b border-input px-1.5 py-1"
                data-test="rich-text-toolbar"
                onFocus={roving.onFocus}
                onKeyDown={(event) => {
                    if (
                        event.key === 'Escape' &&
                        event.target instanceof Node &&
                        event.currentTarget.contains(event.target)
                    ) {
                        editor.commands.focus();

                        return;
                    }

                    roving.onKeyDown(event);
                }}
            >
                <TextStyleMenu editor={editor} current={state.textStyle} />
                <ToolbarDivider />
                <ToolbarButton
                    name="bold"
                    label={t('Bold')}
                    icon={Bold}
                    shortcut={{ mod: true, key: 'B' }}
                    pressed={state.bold}
                    disabled={!state.canBold}
                    onActivate={() => editor.chain().focus().toggleBold().run()}
                />
                <ToolbarButton
                    name="italic"
                    label={t('Italic')}
                    icon={Italic}
                    shortcut={{ mod: true, key: 'I' }}
                    pressed={state.italic}
                    disabled={!state.canItalic}
                    onActivate={() =>
                        editor.chain().focus().toggleItalic().run()
                    }
                />
                <ToolbarButton
                    name="code"
                    label={t('Code')}
                    icon={Code}
                    shortcut={{ mod: true, key: 'E' }}
                    pressed={state.code}
                    disabled={!state.canCode}
                    onActivate={() => editor.chain().focus().toggleCode().run()}
                />
                <ToolbarButton
                    name="subscript"
                    label={t('Subscript')}
                    icon={Subscript}
                    shortcut={{ mod: true, key: ',' }}
                    pressed={state.subscript}
                    disabled={!state.canSubscript}
                    onActivate={() =>
                        editor.chain().focus().toggleSubscript().run()
                    }
                />
                <ToolbarButton
                    name="superscript"
                    label={t('Superscript')}
                    icon={Superscript}
                    shortcut={{ mod: true, key: '.' }}
                    pressed={state.superscript}
                    disabled={!state.canSuperscript}
                    onActivate={() =>
                        editor.chain().focus().toggleSuperscript().run()
                    }
                />
                <ToolbarDivider />
                <ToolbarButton
                    name="bullet-list"
                    label={t('Bulleted list')}
                    icon={List}
                    shortcut={{ mod: true, shift: true, key: '8' }}
                    pressed={state.bulletList}
                    onActivate={() =>
                        editor.chain().focus().toggleBulletList().run()
                    }
                />
                <ToolbarButton
                    name="ordered-list"
                    label={t('Numbered list')}
                    icon={ListOrdered}
                    shortcut={{ mod: true, shift: true, key: '7' }}
                    pressed={state.orderedList}
                    onActivate={() =>
                        editor.chain().focus().toggleOrderedList().run()
                    }
                />
                <ToolbarButton
                    name="blockquote"
                    label={t('Quotation')}
                    icon={TextQuote}
                    shortcut={{ mod: true, shift: true, key: 'B' }}
                    pressed={state.blockquote}
                    onActivate={() =>
                        editor.chain().focus().toggleBlockquote().run()
                    }
                />
                <ToolbarButton
                    name="code-block"
                    label={t('Code block')}
                    icon={SquareCode}
                    shortcut={{ mod: true, alt: true, key: 'C' }}
                    pressed={state.codeBlock}
                    onActivate={() =>
                        editor.chain().focus().toggleCodeBlock().run()
                    }
                />
                <ToolbarButton
                    name="rule"
                    label={t('Horizontal rule')}
                    icon={Minus}
                    disabled={!state.canInsert}
                    onActivate={() =>
                        editor.chain().focus().setHorizontalRule().run()
                    }
                />
                <ToolbarDivider />
                <ToolbarButton
                    name="link"
                    label={t('Link')}
                    icon={Link}
                    pressed={state.link}
                    disabled={!state.canLink}
                    onActivate={onLink}
                />
                <TableMenu editor={editor} state={state} />
                <ToolbarButton
                    name="image"
                    label={t('Image')}
                    icon={Image}
                    disabled={!state.canInsert}
                    onActivate={onImage}
                />
                <ToolbarButton
                    name="formula"
                    label={t('Formula')}
                    icon={Sigma}
                    disabled={!state.canInsert}
                    onActivate={onFormula}
                />
                <LanguageMenu
                    editor={editor}
                    languages={languages}
                    current={state.language}
                    enabled={state.canLanguage}
                />
                <ToolbarDivider />
                <ToolbarButton
                    name="undo"
                    label={t('Undo')}
                    icon={Undo2}
                    shortcut={{ mod: true, key: 'Z' }}
                    disabled={!state.canUndo}
                    onActivate={() => editor.chain().focus().undo().run()}
                />
                <ToolbarButton
                    name="redo"
                    label={t('Redo')}
                    icon={Redo2}
                    shortcut={{ mod: true, shift: true, key: 'Z' }}
                    disabled={!state.canRedo}
                    onActivate={() => editor.chain().focus().redo().run()}
                />
            </div>
        </ToolbarContext>
    );
}

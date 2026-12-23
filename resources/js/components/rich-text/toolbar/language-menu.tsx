import type { Editor } from '@tiptap/core';
import { Languages } from 'lucide-react';
import type { RichTextLanguage } from '@/components/rich-text/editor/image-options';
import { ToolbarMenu } from '@/components/rich-text/toolbar/toolbar-menu';
import {
    DropdownMenuItem,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/hooks/use-translation';

export type LanguageMenuProps = {
    editor: Editor;
    languages: RichTextLanguage[];
    /** The code of the language mark where the cursor is, or null. */
    current: string | null;
    /** Marks can be set where the cursor is. */
    enabled: boolean;
};

/**
 * The toolbar's control for the language of the selected text (A11Y-09):
 * mark it as one of the content languages, so that a screen reader
 * pronounces it in that language, or take the mark off again.
 */
export function LanguageMenu({
    editor,
    languages,
    current,
    enabled,
}: LanguageMenuProps) {
    const { t } = useTranslation();
    const active = languages.find((language) => language.code === current);

    return (
        <ToolbarMenu
            editor={editor}
            name="language"
            icon={Languages}
            label={
                active
                    ? t('Language of selected text: :language', {
                          language: active.label,
                      })
                    : t('Language of selected text')
            }
        >
            {(choose) => (
                <>
                    <DropdownMenuRadioGroup
                        value={current ?? ''}
                        onValueChange={(code) =>
                            choose(() =>
                                editor
                                    .chain()
                                    .setMark('language', { code })
                                    .run(),
                            )
                        }
                    >
                        {languages.map((language) => (
                            // The server sends each language's name; it is shown as sent.
                            <DropdownMenuRadioItem
                                key={language.code}
                                value={language.code}
                                disabled={!enabled}
                                data-test="rt-language-option"
                            >
                                {language.label}
                            </DropdownMenuRadioItem>
                        ))}
                    </DropdownMenuRadioGroup>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        disabled={current === null}
                        onSelect={() =>
                            choose(() =>
                                editor
                                    .chain()
                                    .unsetMark('language', {
                                        extendEmptyMarkRange: true,
                                    })
                                    .run(),
                            )
                        }
                        data-test="rt-language-remove"
                    >
                        {t('Remove language mark')}
                    </DropdownMenuItem>
                </>
            )}
        </ToolbarMenu>
    );
}

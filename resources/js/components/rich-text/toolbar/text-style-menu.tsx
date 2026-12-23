import type { Editor } from '@tiptap/core';
import { ToolbarMenu } from '@/components/rich-text/toolbar/toolbar-menu';
import type { TextStyle } from '@/components/rich-text/toolbar/use-toolbar-state';
import {
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/hooks/use-translation';

export type TextStyleMenuProps = {
    editor: Editor;
    /** The style where the cursor is; null where none applies. */
    current: TextStyle | null;
};

const STYLES: TextStyle[] = ['paragraph', 'heading2', 'heading3', 'heading4'];

/**
 * The toolbar's choice between a paragraph and a heading of level 2, 3 or 4
 * (A11Y-09). Level 1 is not offered: it is the title of the page that shows
 * the document.
 */
export function TextStyleMenu({ editor, current }: TextStyleMenuProps) {
    const { t } = useTranslation();

    const labels: Record<TextStyle, string> = {
        paragraph: t('Paragraph'),
        heading2: t('Heading 2'),
        heading3: t('Heading 3'),
        heading4: t('Heading 4'),
    };

    const apply = (style: TextStyle) => {
        if (style === 'paragraph') {
            editor.chain().setParagraph().run();
        } else {
            editor
                .chain()
                .setHeading({
                    level:
                        style === 'heading2' ? 2 : style === 'heading3' ? 3 : 4,
                })
                .run();
        }
    };

    return (
        <ToolbarMenu
            editor={editor}
            name="heading"
            label={
                current
                    ? t('Text style: :style', { style: labels[current] })
                    : t('Text style')
            }
            text={current ? labels[current] : t('Text style')}
        >
            {(choose) => (
                <DropdownMenuRadioGroup
                    value={current ?? ''}
                    onValueChange={(value) => {
                        const style = STYLES.find((name) => name === value);

                        if (style) {
                            choose(() => apply(style));
                        }
                    }}
                >
                    {STYLES.map((style) => (
                        <DropdownMenuRadioItem
                            key={style}
                            value={style}
                            data-test={`rt-heading-${style}`}
                        >
                            {labels[style]}
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
            )}
        </ToolbarMenu>
    );
}

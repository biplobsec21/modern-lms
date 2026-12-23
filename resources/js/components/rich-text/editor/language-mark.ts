import { Mark } from '@tiptap/core';
import { languageDirection } from '@/components/rich-text/view/classes';

export type LanguageMarkOptions = {
    /** The language codes on offer, in lower case. */
    codes: string[];
};

/** Lets authors see which text carries a language mark. */
const MARK_CLASS = 'rounded-sm bg-info-soft px-0.5';

/**
 * Marks a run of text as being in another language (A11Y-09). It renders
 * `<span lang dir>` like the viewer, so a screen reader pronounces the text
 * right while it is being written too. Only spans this editor wrote are
 * read back from pasted content: `lang` attributes from other pages and
 * word processors are dropped.
 */
export const LanguageMark = Mark.create<LanguageMarkOptions>({
    name: 'language',

    addOptions() {
        return { codes: [] };
    },

    addAttributes() {
        return {
            code: {
                default: null,
                parseHTML: (element) =>
                    element.getAttribute('lang')?.toLowerCase() ?? null,
                renderHTML: (attributes) =>
                    typeof attributes.code === 'string'
                        ? {
                              lang: attributes.code,
                              dir: languageDirection(attributes.code),
                          }
                        : {},
            },
        };
    },

    parseHTML() {
        return [
            {
                tag: 'span[data-language-mark][lang]',
                getAttrs: (element) =>
                    this.options.codes.includes(
                        element.getAttribute('lang')?.toLowerCase() ?? '',
                    )
                        ? null
                        : false,
            },
        ];
    },

    renderHTML({ HTMLAttributes }) {
        return [
            'span',
            { 'data-language-mark': '', class: MARK_CLASS, ...HTMLAttributes },
            0,
        ];
    },
});

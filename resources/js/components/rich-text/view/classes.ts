/*
 * The look of each part of a rich-text document (CRS-21). The viewer puts
 * these on its elements and the editor puts the same ones on what it
 * renders, so text looks the same while it is written and while it is read.
 */

/** The element that holds a whole document. */
export const DOCUMENT_CLASS = 'space-y-3 text-sm break-words';

export const PARAGRAPH_CLASS = 'leading-relaxed';

export const HEADING_CLASSES = {
    2: 'mt-5 text-lg font-semibold first:mt-0',
    3: 'mt-4 text-base font-semibold first:mt-0',
    4: 'mt-4 text-sm font-semibold first:mt-0',
} as const;

const LIST_CLASS = 'space-y-1.5 ps-5 marker:text-muted-foreground';

export const BULLET_LIST_CLASS = `list-disc ${LIST_CLASS}`;

export const ORDERED_LIST_CLASS = `list-decimal ${LIST_CLASS}`;

export const LIST_ITEM_CLASS = 'space-y-1.5';

export const BLOCKQUOTE_CLASS =
    'space-y-3 border-s-2 border-border ps-3 text-muted-foreground';

export const CODE_BLOCK_CLASS =
    'rounded-md bg-muted p-3 font-mono text-xs leading-relaxed whitespace-pre-wrap';

export const RULE_CLASS = 'border-border';

export const TABLE_CLASS = 'w-full border-collapse text-sm';

export const TABLE_CELL_CLASS =
    'space-y-1.5 border border-border px-2.5 py-1.5 text-start align-top';

export const TABLE_HEADER_CLASS = `${TABLE_CELL_CLASS} bg-muted font-semibold`;

export const BOLD_CLASS = 'font-semibold';

export const ITALIC_CLASS = 'italic';

export const CODE_CLASS = 'rounded bg-muted px-1 py-0.5 font-mono text-xs';

export const LINK_CLASS =
    'font-medium text-accent-strong underline underline-offset-4';

/** Languages written right to left that a language mark may name. */
export const RTL_LANGUAGES = ['ar', 'ur', 'fa', 'he'];

/** Level 1 is the page's title, so a document's headings are 2 to 4. */
export function headingLevel(level: unknown): 2 | 3 | 4 {
    return level === 3 || level === 4 ? level : 2;
}

/** The direction a language is written in, from its code ("ar", "bn-BD"). */
export function languageDirection(code: string): 'ltr' | 'rtl' {
    return RTL_LANGUAGES.includes(code.split('-')[0].toLowerCase())
        ? 'rtl'
        : 'ltr';
}

import type en from '../../../lang/en.json';

/**
 * Interface strings only. `lang/en.json` is the source of truth for keys, so
 * a key that is missing there is a type error. Organization-authored content
 * (course titles, lesson bodies, ...) is never passed through `t()`.
 */
export type TranslationKey = keyof typeof en;

export type Translations = Partial<Record<string, string>>;

export type Replacements = Record<string, string | number>;

export type TextDirection = 'ltr' | 'rtl';

export type Translate = (
    key: TranslationKey,
    replacements?: Replacements,
) => string;

/**
 * Laravel-style lookup: returns the translated string for the active locale,
 * falls back to the key itself, then swaps `:name` placeholders.
 */
export function translate(
    translations: Translations | undefined,
    key: TranslationKey,
    replacements: Replacements = {},
): string {
    const line: string = translations?.[key] ?? key;

    // Longest names first so `:title` never clobbers `:titleSuffix`.
    return Object.keys(replacements)
        .sort((a, b) => b.length - a.length)
        .reduce(
            (text, name) =>
                text.replaceAll(`:${name}`, String(replacements[name])),
            line,
        );
}

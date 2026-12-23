import katex from 'katex';

export type RenderedFormula = { html: string } | { error: string };

/**
 * LaTeX to a MathML string, or the reason it could not be read (CRS-21).
 * This file is the only import of `katex`: load it lazily (`import()` or
 * `React.lazy`) so pages without formulas never download the library.
 *
 * `trust: false` keeps commands that link, load images or add markup
 * (`\href`, `\url`, `\includegraphics`, `\htmlClass`, ...) from taking effect.
 * MathML output needs no KaTeX stylesheet or fonts.
 */
export function renderFormula(latex: string, block: boolean): RenderedFormula {
    try {
        return {
            html: katex.renderToString(latex, {
                output: 'mathml',
                displayMode: block,
                throwOnError: true,
                trust: false,
                strict: 'ignore',
                maxExpand: 1000,
            }),
        };
    } catch (error) {
        return {
            error: error instanceof Error ? error.message : String(error),
        };
    }
}

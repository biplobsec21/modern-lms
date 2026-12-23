import { FormulaSource } from '@/components/rich-text/view/formula-source';
import { renderFormula } from '@/components/rich-text/view/render-formula';

export type FormulaProps = {
    latex: string;
    /** A formula on its own line, as opposed to one inside a sentence. */
    block: boolean;
};

/**
 * A formula shown as MathML, which screen readers can read (CRS-21, A11Y-09).
 * It pulls in KaTeX, so it is only ever loaded through `FormulaView`.
 */
export function Formula({ latex, block }: FormulaProps) {
    const rendered = renderFormula(latex, block);

    if ('error' in rendered) {
        return <FormulaSource latex={latex} block={block} failed />;
    }

    const Wrapper = block ? 'div' : 'span';

    return (
        <Wrapper
            dir="ltr"
            className={
                block
                    ? 'overflow-x-auto overflow-y-hidden py-2 text-base'
                    : undefined
            }
            data-test="formula"
            // The one place in the app that sets inner HTML. It is safe
            // because the string is not the author's: KaTeX parses the LaTeX
            // and generates and escapes this MathML itself, and `trust: false`
            // (see render-formula.ts) disables every command that could add
            // links, images or markup of the author's choosing.
            dangerouslySetInnerHTML={{ __html: rendered.html }}
        />
    );
}

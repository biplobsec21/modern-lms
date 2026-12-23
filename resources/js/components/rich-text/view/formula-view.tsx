import { lazy, Suspense } from 'react';
import type { FormulaProps } from '@/components/rich-text/view/formula';
import { FormulaSource } from '@/components/rich-text/view/formula-source';

export type FormulaViewProps = {
    /** `attrs.latex` of the part, as sent. */
    latex: unknown;
    /** A formula on its own line, as opposed to one inside a sentence. */
    block: boolean;
};

/** Stands in for the renderer when its code cannot be downloaded. */
function FormulaUnavailable({ latex, block }: FormulaProps) {
    return <FormulaSource latex={latex} block={block} failed />;
}

// KaTeX lives in its own chunk, so a document without formulas never
// downloads it.
const Formula = lazy(() =>
    import('@/components/rich-text/view/formula').then(
        (module) => ({ default: module.Formula }),
        () => ({ default: FormulaUnavailable }),
    ),
);

/**
 * A formula part of a document (CRS-21). The LaTeX source is shown until the
 * renderer has loaded, and stays, marked as unreadable, when it is empty.
 */
export function FormulaView({ latex, block }: FormulaViewProps) {
    if (typeof latex !== 'string') {
        return null;
    }

    if (latex.trim() === '') {
        return <FormulaSource latex={latex} block={block} failed />;
    }

    return (
        <Suspense fallback={<FormulaSource latex={latex} block={block} />}>
            <Formula latex={latex} block={block} />
        </Suspense>
    );
}

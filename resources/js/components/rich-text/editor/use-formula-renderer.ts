import { useEffect, useState } from 'react';
import { loadFormulaRenderer } from '@/components/rich-text/formula-check';
import type { FormulaRenderer } from '@/components/rich-text/formula-check';

/**
 * The formula renderer once it has been downloaded, null until then (and
 * when it could not be). Used by the formula dialog to say why a formula
 * cannot be read while it is being typed.
 */
export function useFormulaRenderer(): FormulaRenderer | null {
    const [renderer, setRenderer] = useState<FormulaRenderer | null>(null);

    useEffect(() => {
        let wanted = true;

        loadFormulaRenderer().then(
            (loaded) => {
                if (wanted) {
                    // A function as state has to be wrapped, or React
                    // would call it.
                    setRenderer(() => loaded);
                }
            },
            () => {},
        );

        return () => {
            wanted = false;
        };
    }, []);

    return renderer;
}

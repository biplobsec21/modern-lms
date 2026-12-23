import type {
    RichTextDocument,
    RichTextNode,
} from '@/components/rich-text/types';
import type { RenderedFormula } from '@/components/rich-text/view/render-formula';

/*
 * Whether formulas can be read, decided in the browser (CRS-21, A11Y-09).
 * The server cannot run the formula renderer, so it only reports a formula
 * that is empty or whose braces do not match; a formula whose LaTeX does
 * not parse is found here. The renderer (KaTeX) is loaded only when a
 * formula has to be checked, and stays in its own chunk.
 */

export type FormulaRenderer = (
    latex: string,
    block: boolean,
) => RenderedFormula;

/** A formula whose LaTeX the renderer could not parse. */
export type UnreadableFormula = {
    /** Indexes from the document down to the formula. */
    path: number[];
    /** The start of the source, to recognise the formula by. */
    excerpt: string;
};

const EXCERPT_LENGTH = 60;

let renderer: Promise<FormulaRenderer> | null = null;

/** The formula renderer, downloaded on first use. Rejects when it cannot be. */
export function loadFormulaRenderer(): Promise<FormulaRenderer> {
    renderer ??= import('@/components/rich-text/view/render-formula').then(
        (module) => module.renderFormula,
    );

    // A failed download is tried again the next time.
    renderer.catch(() => {
        renderer = null;
    });

    return renderer;
}

/** As the server words its excerpts: one line, at most 60 characters. */
function excerptOf(text: string): string {
    const line = text.trim().replace(/\s+/gu, ' ');
    const characters = Array.from(line);

    return characters.length > EXCERPT_LENGTH
        ? `${characters.slice(0, EXCERPT_LENGTH - 1).join('')}…`
        : line;
}

type FoundFormula = { path: number[]; latex: string; block: boolean };

function formulasIn(
    nodes: RichTextNode[] | undefined,
    path: number[],
    found: FoundFormula[],
): FoundFormula[] {
    (Array.isArray(nodes) ? nodes : []).forEach((node, index) => {
        const here = [...path, index];

        if (node.type === 'formula' || node.type === 'formulaBlock') {
            const latex = node.attrs?.latex;

            // An empty formula is the server's to report.
            if (typeof latex === 'string' && latex.trim() !== '') {
                found.push({
                    path: here,
                    latex,
                    block: node.type === 'formulaBlock',
                });
            }
        } else {
            formulasIn(node.content, here, found);
        }
    });

    return found;
}

/**
 * The formulas of a document that cannot be parsed, in reading order. A
 * document without formulas is answered without loading the renderer.
 * Rejects when the renderer cannot be downloaded.
 */
export async function findUnreadableFormulas(
    document: RichTextDocument | null,
): Promise<UnreadableFormula[]> {
    const formulas = formulasIn(document?.content, [], []);

    if (formulas.length === 0) {
        return [];
    }

    const render = await loadFormulaRenderer();

    return formulas
        .filter(({ latex, block }) => 'error' in render(latex, block))
        .map(({ path, latex }) => ({ path, excerpt: excerptOf(latex) }));
}

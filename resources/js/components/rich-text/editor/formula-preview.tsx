import type { FormulaRenderer } from '@/components/rich-text/formula-check';
import { FormulaView } from '@/components/rich-text/view/formula-view';
import { useTranslation } from '@/hooks/use-translation';

export type FormulaPreviewProps = {
    latex: string;
    /** On its own line, as opposed to inside a line of text. */
    block: boolean;
    /** The renderer, once loaded; it gives the reason a formula fails. */
    renderer: FormulaRenderer | null;
};

/**
 * The formula as readers will get it, shown while it is typed (CRS-21). It
 * goes through the same renderer as the lesson page, so it is MathML here
 * too. When the source cannot be read, the renderer's own reason is shown
 * under it; that reason is the library's and is in English.
 */
export function FormulaPreview({
    latex,
    block,
    renderer,
}: FormulaPreviewProps) {
    const { t } = useTranslation();
    const source = latex.trim();
    const rendered = source !== '' && renderer ? renderer(source, block) : null;
    const reason = rendered && 'error' in rendered ? rendered.error : null;

    return (
        <div className="grid gap-1.5">
            <p className="text-sm leading-snug font-medium">{t('Preview')}</p>
            <div
                className="min-h-12 overflow-x-auto rounded-md border border-dashed border-border bg-muted/40 px-3 py-2 text-sm"
                data-test="rt-formula-preview"
            >
                {source === '' ? (
                    <span className="text-muted-foreground">
                        {t('The formula appears here as you type.')}
                    </span>
                ) : (
                    <FormulaView latex={source} block={block} />
                )}
            </div>
            {reason !== null ? (
                <p
                    lang="en"
                    dir="ltr"
                    className="text-xs break-words text-muted-foreground"
                >
                    {reason}
                </p>
            ) : null}
        </div>
    );
}

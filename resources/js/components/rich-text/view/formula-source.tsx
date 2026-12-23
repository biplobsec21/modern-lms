import { useTranslation } from '@/hooks/use-translation';

export type FormulaSourceProps = {
    latex: string;
    block: boolean;
    /** Say in words that the formula could not be displayed. */
    failed?: boolean;
};

/**
 * A formula as its LaTeX source: shown while the formula renderer loads, and
 * with a visible label when the source cannot be read (CRS-21).
 */
export function FormulaSource({
    latex,
    block,
    failed = false,
}: FormulaSourceProps) {
    const { t } = useTranslation();
    const Wrapper = block ? 'div' : 'span';

    return (
        <Wrapper data-test="formula-source">
            {failed ? (
                <span className="me-1.5 text-xs font-medium text-danger">
                    {t('This formula could not be displayed.')}
                </span>
            ) : null}
            <code
                dir="ltr"
                className="rounded bg-muted px-1 py-0.5 font-mono text-xs"
            >
                {latex}
            </code>
        </Wrapper>
    );
}

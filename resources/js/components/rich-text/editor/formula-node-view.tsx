import type { ReactNodeViewProps } from '@tiptap/react';
import { NodeViewWrapper } from '@tiptap/react';
import { Pencil } from 'lucide-react';
import { use } from 'react';
import { RichTextEditorContext } from '@/components/rich-text/editor/editor-context';
import { FormulaView } from '@/components/rich-text/view/formula-view';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/**
 * A formula as the editor shows it (CRS-21): the same MathML the reader
 * gets, through the same renderer, never an image. When the formula is
 * selected, a button (and the Enter key) opens the dialog to change it.
 */
export function FormulaNodeView({
    node,
    selected,
    getPos,
}: ReactNodeViewProps) {
    // `formulaBlock` stands on its own line; `formula` sits inside one.
    const block = node.type.name === 'formulaBlock';
    const { t } = useTranslation();
    const context = use(RichTextEditorContext);
    const latex = typeof node.attrs.latex === 'string' ? node.attrs.latex : '';

    const edit = () => {
        const pos = getPos();

        if (typeof pos === 'number') {
            context?.requests.send({ type: 'formula', pos });
        }
    };

    const button = selected ? (
        <Button
            type="button"
            variant="secondary"
            size="sm"
            onClick={edit}
            data-test="rt-formula-edit"
        >
            <Pencil aria-hidden="true" />
            {t('Edit formula')}
        </Button>
    ) : null;

    return (
        <NodeViewWrapper
            as={block ? 'div' : 'span'}
            className={cn(
                'rounded-sm',
                // A formula on its own line keeps the full width, so it sits
                // where the reader will see it; the button goes under it.
                !block && 'inline-flex items-center gap-1 align-baseline',
                selected && 'outline-2 outline-offset-2 outline-ring',
            )}
            data-test="rt-formula-node"
        >
            <FormulaView latex={latex} block={block} />
            {block && button ? (
                <div className="flex justify-center pb-1">{button}</div>
            ) : (
                button
            )}
        </NodeViewWrapper>
    );
}

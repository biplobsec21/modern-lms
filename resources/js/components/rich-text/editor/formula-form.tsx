import type { Editor } from '@tiptap/core';
import { NodeSelection } from '@tiptap/pm/state';
import { useEffect, useId, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { flushSync } from 'react-dom';
import { nodeOfType } from '@/components/rich-text/editor/document-facts';
import { MAX_FORMULA_LENGTH } from '@/components/rich-text/editor/formula-nodes';
import { FormulaPreview } from '@/components/rich-text/editor/formula-preview';
import { useFormulaRenderer } from '@/components/rich-text/editor/use-formula-renderer';
import { loadFormulaRenderer } from '@/components/rich-text/formula-check';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';

export type FormulaFormProps = {
    editor: Editor;
    /** Where the formula to change is; null to add a new one. */
    pos: number | null;
    /** Called when the formula was added or changed, or the form was left. */
    onDone: () => void;
};

type Placement = 'inline' | 'block';

/**
 * The fields of the formula dialog (CRS-21): the LaTeX source, where the
 * formula goes (inside the line of text or on its own line) and a live
 * preview. Source that cannot be read is refused with a field error. For a
 * formula that is already in the text only the source can be changed.
 */
export function FormulaForm({ editor, pos, onDone }: FormulaFormProps) {
    const { t, locale } = useTranslation();
    const id = useId();
    const renderer = useFormulaRenderer();
    const [current] = useState(() =>
        pos === null
            ? null
            : nodeOfType(editor, pos, ['formula', 'formulaBlock']),
    );
    const [latex, setLatex] = useState(
        typeof current?.attrs.latex === 'string' ? current.attrs.latex : '',
    );
    const [placement, setPlacement] = useState<Placement>(
        current?.type.name === 'formulaBlock' ? 'block' : 'inline',
    );
    const [error, setError] = useState<string>();
    const latexRef = useRef<HTMLTextAreaElement>(null);
    const mounted = useRef(true);

    useEffect(() => {
        mounted.current = true;

        return () => {
            mounted.current = false;
        };
    }, []);

    const block = placement === 'block';

    const refuse = (message: string) => {
        if (!mounted.current) {
            return;
        }

        // Rendered at once, so that the field already carries its error
        // when focus lands on it and both are announced together.
        flushSync(() => setError(message));
        latexRef.current?.focus();
    };

    const save = (source: string) => {
        if (current === null || pos === null) {
            editor
                .chain()
                .insertContent({
                    type: block ? 'formulaBlock' : 'formula',
                    attrs: { latex: source },
                })
                .run();

            return;
        }

        editor
            .chain()
            .command(({ tr }) => {
                const node = tr.doc.nodeAt(pos);

                if (!node || node.type !== current.type) {
                    return false;
                }

                tr.setNodeMarkup(pos, undefined, { latex: source });
                tr.setSelection(NodeSelection.create(tr.doc, pos));

                return true;
            })
            .run();
    };

    const check = async (source: string) => {
        // Usually loaded long ago by the preview; waited for otherwise.
        const render =
            renderer ?? (await loadFormulaRenderer().catch(() => null));

        if (!mounted.current) {
            return;
        }

        if (render === null) {
            refuse(t('The formula could not be checked. Try again.'));
        } else if ('error' in render(source, block)) {
            refuse(t('This formula cannot be read. Check its LaTeX.'));
        } else {
            save(source);
            onDone();
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        // The dialog is drawn outside the page's form but is still inside
        // it for React: keep this submit from reaching that form.
        event.stopPropagation();

        const source = latex.trim();

        if (source === '') {
            refuse(t('Enter the formula in LaTeX.'));
        } else {
            void check(source);
        }
    };

    return (
        <form noValidate onSubmit={submit} className="grid gap-4">
            <Field
                id={`${id}-latex`}
                label={t('LaTeX')}
                error={error}
                hint={t('For example :example. At most :max characters.', {
                    example: '\\frac{a}{b}',
                    max: new Intl.NumberFormat(locale).format(
                        MAX_FORMULA_LENGTH,
                    ),
                })}
            >
                <Textarea
                    ref={latexRef}
                    dir="ltr"
                    rows={3}
                    maxLength={MAX_FORMULA_LENGTH}
                    spellCheck={false}
                    autoCapitalize="off"
                    autoCorrect="off"
                    autoFocus
                    className="font-mono"
                    value={latex}
                    onChange={(event) => {
                        setLatex(event.target.value);
                        setError(undefined);
                    }}
                    data-test="rt-formula-latex"
                />
            </Field>

            <Field
                id={`${id}-placement`}
                label={t('Placement')}
                hint={
                    current === null
                        ? undefined
                        : t('To move a formula, remove it and add it again.')
                }
            >
                <NativeSelect
                    disabled={current !== null}
                    value={placement}
                    onChange={(event) =>
                        setPlacement(
                            event.target.value === 'block' ? 'block' : 'inline',
                        )
                    }
                    data-test="rt-formula-placement"
                >
                    <option value="inline">{t('In the line of text')}</option>
                    <option value="block">{t('On its own line')}</option>
                </NativeSelect>
            </Field>

            <FormulaPreview latex={latex} block={block} renderer={renderer} />

            <DialogFooter className="gap-2">
                <Button type="button" variant="secondary" onClick={onDone}>
                    {t('Cancel')}
                </Button>
                <Button type="submit" data-test="rt-formula-save">
                    {current === null ? t('Add formula') : t('Save')}
                </Button>
            </DialogFooter>
        </form>
    );
}

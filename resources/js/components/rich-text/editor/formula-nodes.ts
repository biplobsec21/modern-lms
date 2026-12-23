import { mergeAttributes, Node } from '@tiptap/core';
import { ReactNodeViewRenderer } from '@tiptap/react';
import { FormulaNodeView } from '@/components/rich-text/editor/formula-node-view';

/** The longest LaTeX source the server stores. */
export const MAX_FORMULA_LENGTH = 1000;

/**
 * A formula of a document (CRS-21): LaTeX source, shown as MathML and never
 * as an image. `formula` sits inside a line of text; `formulaBlock` stands
 * on its own line. When copied, the source travels as text inside an
 * element only this editor reads back.
 */
function formulaNode(name: 'formula' | 'formulaBlock', block: boolean) {
    const tag = block ? 'div' : 'span';

    return Node.create({
        name,

        group: block ? 'block' : 'inline',

        inline: !block,

        atom: true,

        selectable: true,

        draggable: false,

        addAttributes() {
            return {
                latex: {
                    default: '',
                    parseHTML: (element) =>
                        (element.getAttribute('data-latex') ?? '').slice(
                            0,
                            MAX_FORMULA_LENGTH,
                        ),
                    renderHTML: (attributes) => ({
                        'data-latex': String(attributes.latex),
                    }),
                },
            };
        },

        parseHTML() {
            return [{ tag: `${tag}[data-rich-text-formula]` }];
        },

        renderHTML({ node, HTMLAttributes }) {
            return [
                tag,
                mergeAttributes(
                    { 'data-rich-text-formula': '' },
                    HTMLAttributes,
                ),
                String(node.attrs.latex),
            ];
        },

        renderText({ node }) {
            return String(node.attrs.latex);
        },

        addNodeView() {
            return ReactNodeViewRenderer(FormulaNodeView);
        },
    });
}

export const FormulaNode = formulaNode('formula', false);

export const FormulaBlockNode = formulaNode('formulaBlock', true);

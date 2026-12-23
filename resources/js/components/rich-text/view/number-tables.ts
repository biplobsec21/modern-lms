import type { RichTextNode } from '@/components/rich-text/types';

/**
 * Numbers a document's tables in reading order, from 1. Each table's
 * scrollable region is named with its number, so that two tables on a page
 * do not share a name (A11Y-09).
 */
export function numberTables(nodes: RichTextNode[]): Map<RichTextNode, number> {
    const numbers = new Map<RichTextNode, number>();

    const visit = (list: RichTextNode[]) => {
        for (const node of list) {
            if (node.type === 'table') {
                numbers.set(node, numbers.size + 1);
            }

            if (Array.isArray(node.content)) {
                visit(node.content);
            }
        }
    };

    visit(nodes);

    return numbers;
}

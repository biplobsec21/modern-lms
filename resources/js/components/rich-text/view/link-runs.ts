import type { RichTextNode } from '@/components/rich-text/types';

/** Inline parts that follow one another and share a link, or have none. */
export type LinkRun = { href: string | null; nodes: RichTextNode[] };

/** The address of the link mark on an inline part, if it has one. */
function linkHref(node: RichTextNode): string | null {
    // Read as sent: the attributes are checked here, not assumed.
    const marks: { type: string; attrs?: Record<string, unknown> }[] =
        Array.isArray(node.marks) ? node.marks : [];
    const href = marks.find((mark) => mark.type === 'link')?.attrs?.href;

    return typeof href === 'string' ? href : null;
}

/**
 * Groups inline parts by link, so that a link whose text is partly bold
 * ("Safety **guide**", stored as two text parts) is one link on the page
 * and is announced once.
 */
export function linkRuns(nodes: RichTextNode[]): LinkRun[] {
    const runs: LinkRun[] = [];

    for (const node of nodes) {
        const href = linkHref(node);
        const last = runs.at(-1);

        if (last && last.href === href) {
            last.nodes.push(node);
        } else {
            runs.push({ href, nodes: [node] });
        }
    }

    return runs;
}

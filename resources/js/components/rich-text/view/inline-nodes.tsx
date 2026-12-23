import { Fragment } from 'react';
import type { RichTextNode } from '@/components/rich-text/types';
import { InlineNode } from '@/components/rich-text/view/inline-node';
import { linkRuns } from '@/components/rich-text/view/link-runs';
import { LinkView } from '@/components/rich-text/view/link-view';

export type InlineNodesProps = {
    /** The `content` of a paragraph or a heading, as sent. */
    nodes: RichTextNode[] | undefined;
};

/**
 * The inline parts of a paragraph or heading, in order, with each run of
 * parts that share a link inside one link (CRS-21).
 */
export function InlineNodes({ nodes }: InlineNodesProps) {
    const runs = linkRuns(Array.isArray(nodes) ? nodes : []);

    // A stored document does not change while it is shown, so a part's
    // position identifies it.
    return runs.map((run, runIndex) => {
        const parts = run.nodes.map((node, index) => (
            <InlineNode key={index} node={node} />
        ));

        return run.href === null ? (
            <Fragment key={runIndex}>{parts}</Fragment>
        ) : (
            <LinkView key={runIndex} href={run.href}>
                {parts}
            </LinkView>
        );
    });
}

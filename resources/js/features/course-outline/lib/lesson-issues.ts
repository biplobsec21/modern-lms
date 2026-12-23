import type { UnreadableFormula } from '@/components/rich-text/formula-check';
import type { RichTextIssue } from '@/components/rich-text/types';

/** The code the server uses for a formula that cannot be read. */
const FORMULA_UNREADABLE = 'formula_unreadable';

const samePath = (a: number[], b: number[]) =>
    a.length === b.length && a.every((index, at) => index === b[at]);

/** Reading order: a part comes before the parts inside it and after it. */
function byPath(a: RichTextIssue, b: RichTextIssue): number {
    const shared = Math.min(a.path.length, b.path.length);

    for (let at = 0; at < shared; at++) {
        if (a.path[at] !== b.path[at]) {
            return a.path[at] - b.path[at];
        }
    }

    return a.path.length - b.path.length;
}

/**
 * The accessibility report shown while authoring (A11Y-09): the server's
 * issues, plus one for each formula the browser could not parse, which the
 * server cannot find out. A formula the server already reported is not
 * listed twice.
 *
 * @param message  The translated text for a formula that cannot be read.
 */
export function mergeIssues(
    server: RichTextIssue[],
    unreadable: UnreadableFormula[],
    message: string,
): RichTextIssue[] {
    const added = unreadable
        .filter(
            (formula) =>
                !server.some(
                    (issue) =>
                        issue.code === FORMULA_UNREADABLE &&
                        samePath(issue.path, formula.path),
                ),
        )
        .map((formula) => ({
            code: FORMULA_UNREADABLE,
            message,
            path: formula.path,
            excerpt: formula.excerpt,
        }));

    return added.length === 0 ? server : [...server, ...added].sort(byPath);
}

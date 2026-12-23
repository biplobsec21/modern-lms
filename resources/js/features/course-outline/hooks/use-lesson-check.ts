import { useHttp } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { findUnreadableFormulas } from '@/components/rich-text/formula-check';
import type { UnreadableFormula } from '@/components/rich-text/formula-check';
import type {
    RichTextDocument,
    RichTextIssue,
} from '@/components/rich-text/types';
import { mergeIssues } from '@/features/course-outline/lib/lesson-issues';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { check } from '@/routes/organization/courses/lessons';

/** How long the author has to pause before the body is checked. */
const PAUSE = 1500;

export type LessonCheck = {
    /** The report for the body as it was last checked. */
    issues: RichTextIssue[];
    /** Tell the check that the body changed; it runs after a pause. */
    documentChanged: (document: RichTextDocument | null) => void;
};

/**
 * The accessibility check on a lesson body while it is written (A11Y-09;
 * openspec: rich-text, "The check runs while authoring"). The server checks
 * the draft 1.5 seconds after the last change; an answer to an older
 * request is dropped. When a request fails (offline, too many requests, a
 * draft over the limits) the last report stays: the check is advice and
 * never gets in the way. Formulas are also parsed here in the browser,
 * which the server cannot do.
 *
 * @param courseId  The course's public id.
 * @param saved     The body as it is saved and the report the page came with.
 */
export function useLessonCheck(
    courseId: string,
    saved: { document: RichTextDocument | null; issues: RichTextIssue[] },
): LessonCheck {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const http = useHttp<{ document: string }, { issues: RichTextIssue[] }>({
        document: '',
    });
    const [reported, setReported] = useState(saved.issues);
    const [unreadable, setUnreadable] = useState<UnreadableFormula[]>([]);
    const timer = useRef<number | null>(null);
    // Counts the changes, so that an answer can tell whether it is still
    // about the body as it stands.
    const turn = useRef(0);
    const [savedDocument] = useState(() => saved.document);

    /** The server's report, or null when it could not be had. */
    const ask = async (
        document: RichTextDocument | null,
    ): Promise<RichTextIssue[] | null> => {
        if (document === null) {
            return [];
        }

        // The request is built from this at once, before anything awaits.
        http.transform(() => ({ document: JSON.stringify(document) }));

        try {
            const answer = (await http.post(
                check.url([organization, courseId]),
            )) as { issues?: unknown } | undefined;

            return Array.isArray(answer?.issues)
                ? (answer.issues as RichTextIssue[])
                : null;
        } catch {
            return null;
        }
    };

    const run = async (document: RichTextDocument | null, mine: number) => {
        const [issues, formulas] = await Promise.all([
            ask(document),
            findUnreadableFormulas(document).catch(() => null),
        ]);

        if (mine !== turn.current) {
            return;
        }

        if (issues !== null) {
            setReported(issues);
        }

        if (formulas !== null) {
            setUnreadable(formulas);
        }
    };

    const documentChanged = (document: RichTextDocument | null) => {
        const mine = ++turn.current;

        if (timer.current !== null) {
            window.clearTimeout(timer.current);
        }

        timer.current = window.setTimeout(() => {
            timer.current = null;
            void run(document, mine);
        }, PAUSE);
    };

    // The saved body's formulas are parsed once when the page opens; the
    // server's part of its report came with the page.
    useEffect(() => {
        const mine = turn.current;

        findUnreadableFormulas(savedDocument).then(
            (formulas) => {
                if (mine === turn.current) {
                    setUnreadable(formulas);
                }
            },
            () => {},
        );
    }, [savedDocument]);

    // Nothing is checked, and no answer is taken in, after leaving the page.
    useEffect(
        () => () => {
            turn.current++;

            if (timer.current !== null) {
                window.clearTimeout(timer.current);
                timer.current = null;
            }
        },
        [],
    );

    return {
        issues: mergeIssues(
            reported,
            unreadable,
            t('This formula cannot be read. Check its LaTeX.'),
        ),
        documentChanged,
    };
}

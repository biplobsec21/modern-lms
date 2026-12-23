import { CircleCheck, TriangleAlert } from 'lucide-react';
import { useId } from 'react';
import type { RichTextIssue } from '@/components/rich-text/types';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export type LessonAccessibilityPanelProps = {
    /** The report for the body as it was last checked, in reading order. */
    issues: RichTextIssue[];
    /** Go to the part an issue is about. */
    onChoose: (issue: RichTextIssue) => void;
};

/**
 * The accessibility report under the lesson editor (A11Y-09; openspec:
 * rich-text, "The check runs while authoring"): how many problems the body
 * has and what each one is. Each problem is a button that moves to the part
 * it is about. The count is a status region, so a change in it is announced
 * without moving focus. The report is advice: it never stops a save.
 */
export function LessonAccessibilityPanel({
    issues,
    onChoose,
}: LessonAccessibilityPanelProps) {
    const { t, locale } = useTranslation();
    const headingId = useId();
    const clear = issues.length === 0;
    const Icon = clear ? CircleCheck : TriangleAlert;

    return (
        <section
            aria-labelledby={headingId}
            className="grid gap-2 rounded-md border border-border p-3"
            data-test="rt-accessibility-panel"
        >
            <h3 id={headingId} className="text-sm font-semibold">
                {t('Accessibility')}
            </h3>

            {/* One element for both cases: a status region is only
                announced when its own text changes. */}
            <p
                role="status"
                className={cn(
                    'flex items-center gap-1.5 text-sm',
                    clear ? 'text-success' : 'font-medium text-warning',
                )}
                data-test="rt-accessibility-count"
            >
                <Icon aria-hidden="true" className="size-4 shrink-0" />
                {clear
                    ? t('No accessibility problems found.')
                    : issues.length === 1
                      ? t('1 accessibility problem')
                      : t(':count accessibility problems', {
                            count: new Intl.NumberFormat(locale).format(
                                issues.length,
                            ),
                        })}
            </p>

            {clear ? null : (
                <>
                    <p className="text-xs text-muted-foreground">
                        {t('Choose a problem to go to it in the text.')}
                    </p>
                    <ul className="grid gap-1">
                        {issues.map((issue, index) => (
                            // Two parts can have the same problem and text.
                            <li key={index}>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="h-auto min-h-control w-full justify-start py-1 text-start font-normal whitespace-normal"
                                    onClick={() => onChoose(issue)}
                                    data-test="rt-accessibility-issue"
                                    data-code={issue.code}
                                >
                                    <span className="min-w-0 break-words">
                                        {issue.message}
                                        {issue.excerpt !== '' ? (
                                            <>
                                                {' '}
                                                <bdi className="text-muted-foreground">
                                                    “{issue.excerpt}”
                                                </bdi>
                                            </>
                                        ) : null}
                                    </span>
                                </Button>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </section>
    );
}

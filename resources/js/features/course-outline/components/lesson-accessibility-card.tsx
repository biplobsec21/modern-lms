import { CircleCheck, TriangleAlert } from 'lucide-react';
import { SectionCard } from '@/components/data/section-card';
import type { RichTextIssue } from '@/components/rich-text/types';
import { useTranslation } from '@/hooks/use-translation';

export type LessonAccessibilityCardProps = {
    /** The report for the stored body; empty when nothing was found. */
    issues: RichTextIssue[];
};

/**
 * The accessibility report for a lesson's body (A11Y-09): how many problems
 * the check found and what each one is. Only people who may edit the lesson
 * get it, so the page renders this card only when the server sent a report.
 */
export function LessonAccessibilityCard({
    issues,
}: LessonAccessibilityCardProps) {
    const { t, locale } = useTranslation();

    return (
        <SectionCard
            title={t('Accessibility')}
            description={t('Only people who can edit this lesson see this.')}
        >
            {issues.length === 0 ? (
                <p
                    className="flex items-center gap-1.5 text-sm text-success"
                    data-test="lesson-accessibility-clear"
                >
                    <CircleCheck
                        aria-hidden="true"
                        className="size-4 shrink-0"
                    />
                    {t('No accessibility problems found.')}
                </p>
            ) : (
                <div className="grid gap-2 text-sm">
                    <p className="flex items-center gap-1.5 font-medium text-warning">
                        <TriangleAlert
                            aria-hidden="true"
                            className="size-4 shrink-0"
                        />
                        {issues.length === 1
                            ? t('1 accessibility problem')
                            : t(':count accessibility problems', {
                                  count: new Intl.NumberFormat(locale).format(
                                      issues.length,
                                  ),
                              })}
                    </p>
                    <ul
                        className="grid list-disc gap-1.5 ps-5 marker:text-muted-foreground"
                        data-test="lesson-accessibility-issues"
                    >
                        {issues.map((issue, index) => (
                            // Two parts can have the same problem and text.
                            <li key={index} className="break-words">
                                {issue.message}
                                {issue.excerpt !== '' ? (
                                    <>
                                        {' '}
                                        <bdi className="text-muted-foreground">
                                            “{issue.excerpt}”
                                        </bdi>
                                    </>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </SectionCard>
    );
}

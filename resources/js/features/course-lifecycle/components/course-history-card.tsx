import { SectionCard } from '@/components/data/section-card';
import { Badge } from '@/components/ui/badge';
import type { CourseHistoryEvent } from '@/features/course-lifecycle/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type CourseHistoryCardProps = {
    /** Newest first. */
    history: CourseHistoryEvent[];
};

/**
 * The history of a course (CRS-15), newest first: each step in its life and
 * each change of its details, with who did it, when, and the note or reason
 * given. A change of details names the parts that changed ("Details
 * changed: Owner, Prerequisites"); the values are in the audit log. The
 * server sends the history only to people who may see it, so the page
 * renders this card only then.
 */
export function CourseHistoryCard({ history }: CourseHistoryCardProps) {
    const { t, locale } = useTranslation();
    const { dateTime } = useDateFormat();
    const number = new Intl.NumberFormat(locale);
    const list = new Intl.ListFormat(locale, { style: 'short', type: 'unit' });

    return (
        <SectionCard
            title={t('History')}
            description={t('Every step in the life of this course.')}
        >
            <div data-test="course-history">
                {history.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('Nothing has happened to this course yet.')}
                    </p>
                ) : (
                    <ol className="grid gap-3 text-sm">
                        {history.map((event, index) => (
                            <li
                                // Steps have no id; two can share a time.
                                key={`${event.at}-${event.type}-${index}`}
                                data-test="course-history-row"
                                data-type={event.type}
                                className="grid gap-0.5 border-t pt-3 first:border-t-0 first:pt-0"
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium break-words">
                                        {event.changed.length > 0
                                            ? t(':label: :parts', {
                                                  label: event.label,
                                                  parts: list.format(
                                                      event.changed,
                                                  ),
                                              })
                                            : event.label}
                                    </span>
                                    {event.version !== null ? (
                                        <Badge variant="secondary">
                                            {t('Version :number', {
                                                number: number.format(
                                                    event.version,
                                                ),
                                            })}
                                        </Badge>
                                    ) : null}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    {t(':date by :name', {
                                        date: dateTime(event.at),
                                        name: event.by,
                                    })}
                                </p>
                                {event.note ? (
                                    <p className="break-words whitespace-pre-line">
                                        {event.note}
                                    </p>
                                ) : null}
                            </li>
                        ))}
                    </ol>
                )}
            </div>
        </SectionCard>
    );
}

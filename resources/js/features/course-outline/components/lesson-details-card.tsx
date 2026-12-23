import { ExternalLink } from 'lucide-react';
import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import { formatDuration } from '@/lib/duration';
import { isWebAddress } from '@/features/course-outline/lib/lesson-link';
import { LESSON_TYPE_ICONS } from '@/features/course-outline/lib/lesson-type-icons';
import type { LessonDetails } from '@/features/course-outline/types';
import { useTranslation } from '@/hooks/use-translation';

export type LessonDetailsCardProps = {
    lesson: LessonDetails;
};

/**
 * A lesson's facts: its module, type and estimated time, and for an external
 * link lesson the link, which opens in a new tab with the address shown
 * under it.
 */
export function LessonDetailsCard({ lesson }: LessonDetailsCardProps) {
    const { t, locale } = useTranslation();
    const TypeIcon = LESSON_TYPE_ICONS[lesson.type.value];

    return (
        <SectionCard title={t('Details')}>
            <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-3">
                <DetailItem label={t('Module')}>
                    {lesson.module.title}
                </DetailItem>
                <DetailItem label={t('Type')}>
                    <span className="inline-flex items-center gap-1.5">
                        <TypeIcon
                            aria-hidden="true"
                            className="size-3.5 shrink-0 text-muted-foreground"
                        />
                        {lesson.type.label}
                    </span>
                </DetailItem>
                <DetailItem label={t('Estimated time')}>
                    {lesson.estimatedMinutes === null ? (
                        <span className="text-muted-foreground">
                            {t('Not provided')}
                        </span>
                    ) : (
                        formatDuration(lesson.estimatedMinutes, t, locale)
                    )}
                </DetailItem>
                {lesson.url !== null ? (
                    <div className="sm:col-span-3">
                        <DetailItem label={t('Web address')}>
                            {isWebAddress(lesson.url) ? (
                                <a
                                    href={lesson.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center gap-1.5 font-medium text-accent-strong underline underline-offset-4"
                                    data-test="lesson-link"
                                >
                                    <ExternalLink
                                        aria-hidden="true"
                                        className="size-3.5 shrink-0"
                                    />
                                    {t('Open the link')}
                                    <span className="sr-only">
                                        {' '}
                                        {t('(opens in a new tab)')}
                                    </span>
                                </a>
                            ) : null}
                            <span className="block text-xs break-all text-muted-foreground">
                                {lesson.url}
                            </span>
                        </DetailItem>
                    </div>
                ) : null}
            </dl>
        </SectionCard>
    );
}

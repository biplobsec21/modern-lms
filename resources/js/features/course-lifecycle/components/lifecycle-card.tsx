import { useRef } from 'react';
import { SectionCard } from '@/components/data/section-card';
import { CourseStatusBadge } from '@/features/course-lifecycle/components/course-status-badge';
import { LifecycleMoves } from '@/features/course-lifecycle/components/lifecycle-moves';
import { LifecycleReviewNote } from '@/features/course-lifecycle/components/lifecycle-review-note';
import type {
    CourseChanges,
    CourseLifecycle,
    PublicationReportData,
} from '@/features/course-lifecycle/types';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';

const CHANGES: Record<CourseChanges, TranslationKey> = {
    never_published: 'Never published.',
    unpublished_changes: 'This course has unpublished changes.',
    up_to_date: 'The published version is up to date.',
};

export type LifecycleCardProps = {
    course: { id: string; title: string };
    lifecycle: CourseLifecycle;
    /** The page's `publication` prop: undefined until it is asked for. */
    publication?: PublicationReportData | null;
};

/**
 * Where a course stands in its life (CRS-08, CRS-09): its status, whether
 * the working copy differs from the latest version, an open review, why it
 * cannot be edited when it cannot, and the steps this viewer may take.
 * Every one of those is the server's answer; nothing is worked out here.
 */
export function LifecycleCard({
    course,
    lifecycle,
    publication,
}: LifecycleCardProps) {
    const { t } = useTranslation();
    const card = useRef<HTMLDivElement>(null);
    const { status, review, moves } = lifecycle;

    const closed = (): string | null => {
        if (lifecycle.openForEditing || review !== null) {
            return null;
        }

        if (status.value === 'archived') {
            return moves.includes('Restore')
                ? t(
                      'This course is archived and cannot be changed. Restore it first.',
                  )
                : t('This course is archived and cannot be changed.');
        }

        return status.value === 'retired'
            ? t('This course is retired and cannot be changed.')
            : null;
    };

    const closedText = closed();

    return (
        <SectionCard title={t('Publication')}>
            <div
                ref={card}
                role="group"
                aria-label={t('Publication')}
                tabIndex={-1}
                data-test="lifecycle-card"
                className="grid gap-3"
            >
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                    <CourseStatusBadge
                        status={status}
                        inReview={review !== null}
                        testId="lifecycle-status"
                    />
                    <p
                        className="text-sm text-muted-foreground"
                        data-test="lifecycle-changes"
                        data-changes={lifecycle.changes}
                    >
                        {t(CHANGES[lifecycle.changes])}
                    </p>
                </div>

                {review !== null ? (
                    <LifecycleReviewNote
                        review={review}
                        canWithdraw={moves.includes('Withdraw')}
                    />
                ) : null}

                {closedText !== null ? (
                    <p className="text-sm" data-test="lifecycle-closed">
                        {closedText}
                    </p>
                ) : null}

                <LifecycleMoves
                    course={course}
                    moves={moves}
                    publication={publication}
                    fallbackFocus={() => card.current}
                />
            </div>
        </SectionCard>
    );
}

import {
    Archive,
    Ban,
    CircleCheck,
    CirclePause,
    Eye,
    PencilLine,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { StatusBadge } from '@/components/data/status-badge';
import type { StatusTone } from '@/components/data/status-badge';
import { useTranslation } from '@/hooks/use-translation';
import type { CourseStatusRef, CourseStatusValue } from '@/types/course-status';

const LOOKS: Record<CourseStatusValue, { tone: StatusTone; icon: LucideIcon }> =
    {
        draft: { tone: 'neutral', icon: PencilLine },
        review: { tone: 'info', icon: Eye },
        published: { tone: 'success', icon: CircleCheck },
        suspended: { tone: 'warning', icon: CirclePause },
        archived: { tone: 'neutral', icon: Archive },
        retired: { tone: 'danger', icon: Ban },
    };

export type CourseStatusBadgeProps = {
    /** The status with its translated label. */
    status: CourseStatusRef;
    /** Whether the course has an open review. */
    inReview?: boolean;
    /** `soft` is a tinted pill; `plain` is for table cells. */
    variant?: 'soft' | 'plain';
    /** `data-test` hook, for a page that shows the status twice. */
    testId?: string;
};

/**
 * A course's status (CRS-08): its label, always, with an icon and a colour
 * of its own. A published or suspended course keeps its status while its
 * changes are in review, so that is said next to it.
 */
export function CourseStatusBadge({
    status,
    inReview = false,
    variant = 'soft',
    testId = 'course-status',
}: CourseStatusBadgeProps) {
    const { t } = useTranslation();
    const look = LOOKS[status.value];
    const Icon = look.icon;
    const ReviewIcon = LOOKS.review.icon;
    const changesInReview =
        inReview &&
        (status.value === 'published' || status.value === 'suspended');

    return (
        <span
            className="inline-flex flex-wrap items-center gap-1.5"
            data-test={testId}
            data-status={status.value}
        >
            <StatusBadge
                tone={look.tone}
                variant={variant}
                icon={<Icon aria-hidden="true" />}
            >
                {status.label}
            </StatusBadge>
            {changesInReview ? (
                <StatusBadge
                    tone={LOOKS.review.tone}
                    variant={variant}
                    icon={<ReviewIcon aria-hidden="true" />}
                >
                    {t('Changes in review')}
                </StatusBadge>
            ) : null}
        </span>
    );
}

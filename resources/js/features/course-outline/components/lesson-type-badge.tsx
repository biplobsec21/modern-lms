import { Badge } from '@/components/ui/badge';
import { LESSON_TYPE_ICONS } from '@/features/course-outline/lib/lesson-type-icons';
import type { LessonTypeRef } from '@/features/course-outline/types';

export type LessonTypeBadgeProps = {
    type: LessonTypeRef;
};

/** A lesson's type as its icon and its label (translated by the server). */
export function LessonTypeBadge({ type }: LessonTypeBadgeProps) {
    const Icon = LESSON_TYPE_ICONS[type.value];

    return (
        <Badge variant="secondary" data-test="lesson-type">
            <Icon aria-hidden="true" />
            {type.label}
        </Badge>
    );
}

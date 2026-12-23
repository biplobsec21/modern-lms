import {
    BookOpen,
    ClipboardList,
    ExternalLink,
    FileText,
    ListChecks,
    Radio,
    Video,
    Wrench,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { LessonTypeValue } from '@/features/course-outline/types';

/**
 * The icon of each lesson type. Always shown next to the type's label, never
 * alone. A new type cannot be added without choosing its icon.
 */
export const LESSON_TYPE_ICONS: Record<LessonTypeValue, LucideIcon> = {
    text: FileText,
    video: Video,
    reading: BookOpen,
    external_link: ExternalLink,
    live_session: Radio,
    quiz: ListChecks,
    assignment: ClipboardList,
    practical: Wrench,
};

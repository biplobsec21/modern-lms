import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ListTree } from 'lucide-react';
import { TextLink } from '@/components/common/text-link';
import { SectionCard } from '@/components/data/section-card';
import { Button } from '@/components/ui/button';
import { LessonTypeBadge } from '@/features/course-outline/components/lesson-type-badge';
import { formatDuration } from '@/lib/duration';
import type {
    OutlineLesson,
    ReadOnlyOutline,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/courses/lessons';
import { edit } from '@/routes/organization/courses/outline';

export type OutlineCardProps = {
    /** The course's public id. */
    courseId: string;
    /** The course's outline as it is now, or the one a version holds. */
    outline: ReadOnlyOutline;
    /** Whether to offer "Edit outline" (the server decides). */
    canEdit: boolean;
    /**
     * Where a lesson's title leads. Defaults to the lesson's page in the
     * working copy; a published version passes the lesson as that version
     * holds it.
     */
    lessonHref?: (
        lesson: OutlineLesson,
    ) => NonNullable<InertiaLinkProps['href']>;
};

/**
 * A course's outline on its own page (CRS-04): each module with its summary
 * and its lessons in order, and the totals. The lessons link to their pages;
 * whoever may edit the course gets a link to the builder.
 */
export function OutlineCard({
    courseId,
    outline,
    canEdit,
    lessonHref,
}: OutlineCardProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale);
    const hrefFor =
        lessonHref ??
        ((lesson: OutlineLesson) => show([organization, courseId, lesson.id]));

    const totals = () => {
        const duration = formatDuration(outline.totalMinutes, t, locale);
        const count = number.format(outline.lessonCount);

        if (outline.totalMinutes <= 0) {
            return outline.lessonCount === 1
                ? t('1 lesson')
                : t(':count lessons', { count });
        }

        return outline.lessonCount === 1
            ? t('1 lesson · :duration', { duration })
            : t(':count lessons · :duration', { count, duration });
    };

    return (
        <SectionCard
            title={t('Outline')}
            description={t('The modules and lessons of this course, in order.')}
        >
            <div className="grid gap-4">
                {outline.modules.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No modules yet.')}
                    </p>
                ) : (
                    <>
                        {outline.lessonCount > 0 ? (
                            <p
                                className="tabular text-sm text-muted-foreground"
                                data-test="outline-totals"
                            >
                                {totals()}
                            </p>
                        ) : null}

                        <ol className="grid gap-4">
                            {outline.modules.map((module) => (
                                <li
                                    key={module.id}
                                    data-test="outline-module"
                                    className="grid gap-2 border-t pt-3 first:border-t-0 first:pt-0"
                                >
                                    <div className="grid gap-0.5">
                                        <h3 className="text-sm font-semibold break-words">
                                            {module.title}
                                        </h3>
                                        {module.summary ? (
                                            <p className="text-sm break-words whitespace-pre-line text-muted-foreground">
                                                {module.summary}
                                            </p>
                                        ) : null}
                                    </div>

                                    {module.lessons.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            {t('No lessons yet.')}
                                        </p>
                                    ) : (
                                        <ol className="grid gap-1.5 text-sm">
                                            {module.lessons.map((lesson) => (
                                                <li
                                                    key={lesson.id}
                                                    data-test="outline-lesson"
                                                    className="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5"
                                                >
                                                    <LessonTypeBadge
                                                        type={lesson.type}
                                                    />
                                                    <TextLink
                                                        href={hrefFor(lesson)}
                                                        className="inline-flex min-h-6 min-w-0 items-center break-words"
                                                    >
                                                        {lesson.title}
                                                    </TextLink>
                                                    {lesson.estimatedMinutes !==
                                                    null ? (
                                                        <span className="tabular text-xs text-muted-foreground">
                                                            {formatDuration(
                                                                lesson.estimatedMinutes,
                                                                t,
                                                                locale,
                                                            )}
                                                        </span>
                                                    ) : null}
                                                </li>
                                            ))}
                                        </ol>
                                    )}
                                </li>
                            ))}
                        </ol>
                    </>
                )}

                {canEdit ? (
                    <Button
                        asChild
                        variant="outline"
                        size="sm"
                        className="justify-self-start"
                    >
                        <Link
                            href={edit([organization, courseId])}
                            data-test="edit-outline"
                        >
                            <ListTree aria-hidden="true" />
                            {t('Edit outline')}
                        </Link>
                    </Button>
                ) : null}
            </div>
        </SectionCard>
    );
}

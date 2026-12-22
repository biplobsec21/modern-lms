import { Link } from '@inertiajs/react';
import { SectionCard } from '@/components/data/section-card';
import { StatusBadge } from '@/components/data/status-badge';
import type { ProgramCourse } from '@/features/programs/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/organization/courses';

export type ProgramCoursesCardProps = {
    /** In program order. */
    courses: ProgramCourse[];
};

/**
 * A program's courses in program order, each linking to its course page and
 * marked as required or elective.
 */
export function ProgramCoursesCard({ courses }: ProgramCoursesCardProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <SectionCard title={t('Courses')}>
            <ol className="grid list-decimal gap-2 ps-5 text-sm">
                {courses.map((course) => (
                    <li key={course.id} data-test="program-course">
                        <span className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                            <Link
                                href={show([organization, course.id])}
                                className="min-w-0 break-words underline-offset-4 hover:underline"
                            >
                                <span className="tabular font-medium">
                                    {course.code}
                                </span>{' '}
                                {course.title}
                            </Link>
                            <StatusBadge
                                tone={course.required ? 'info' : 'neutral'}
                            >
                                {course.required
                                    ? t('Required')
                                    : t('Elective')}
                            </StatusBadge>
                        </span>
                    </li>
                ))}
            </ol>
        </SectionCard>
    );
}

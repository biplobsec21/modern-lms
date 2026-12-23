import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { AddModuleButton } from '@/features/course-outline/components/add-module-button';
import { OutlineBuilder } from '@/features/course-outline/components/outline-builder';
import type {
    CourseOutline,
    OutlineCourse,
    OutlineLimits,
} from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { index, show } from '@/routes/organization/courses';
import { edit } from '@/routes/organization/courses/outline';

/*
 * The course builder (openspec: course-outline, CRS-04): a course's modules
 * and lessons, to be added, renamed, deleted and put in order. Only someone
 * who may edit the course reaches this page.
 */

type Props = {
    course: OutlineCourse;
    outline: CourseOutline;
    limits: OutlineLimits;
};

export default function CoursesOutline({ course, outline, limits }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <>
            <Head title={t('Outline of :title', { title: course.title })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={
                        <span className="inline-flex flex-wrap items-center gap-2">
                            <span className="tabular font-medium text-muted-foreground">
                                {course.code}
                            </span>
                            {course.title}
                        </span>
                    }
                    description={t(
                        'Arrange the modules and lessons of this course. Drag them by the grip, or use the move buttons.',
                    )}
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link
                                    href={show([organization, course.id])}
                                    data-test="back-to-course"
                                >
                                    <ArrowLeft aria-hidden="true" />
                                    {t('Back to course')}
                                </Link>
                            </Button>
                            <AddModuleButton
                                courseId={course.id}
                                count={outline.modules.length}
                                limit={limits.modules}
                            />
                        </>
                    }
                />

                <OutlineBuilder
                    course={course}
                    outline={outline}
                    limits={limits}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React: use `translate()`, not the hook.
CoursesOutline.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    course?: { id: string; title: string };
}) => {
    const organization = props.currentOrganization?.slug;
    const course = props.course;

    return {
        breadcrumbs: [
            {
                title: translate(props.translations, 'Courses'),
                href: organization ? index(organization) : '/',
            },
            ...(organization && course
                ? [
                      {
                          title: course.title,
                          href: show([organization, course.id]),
                      },
                      {
                          title: translate(props.translations, 'Outline'),
                          href: edit([organization, course.id]),
                      },
                  ]
                : []),
        ],
    };
};

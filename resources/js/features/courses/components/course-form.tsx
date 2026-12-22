import { Form, Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useState } from 'react';
import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { CourseBasicsFields } from '@/features/courses/components/course-basics-fields';
import { CourseOwnerField } from '@/features/courses/components/course-owner-field';
import { DurationFields } from '@/features/courses/components/duration-fields';
import { OptionChecklist } from '@/features/courses/components/option-checklist';
import { OutcomeListEditor } from '@/components/form/outcome-list-editor';
import type { OutcomeItem } from '@/components/form/outcome-list-editor';
import { TagInput } from '@/features/courses/components/tag-input';
import { joinDuration } from '@/features/courses/lib/duration';
import { focusableErrors, listError } from '@/features/courses/lib/form-errors';
import { includeCurrent } from '@/features/courses/lib/include-current';
import { COURSE_LIMITS } from '@/features/courses/lib/limits';
import type {
    CourseDetails,
    CourseFormAbilities,
    CourseFormOptions,
} from '@/features/courses/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import type { RouteFormDefinition } from '@/wayfinder';

export type CourseFormProps = {
    /** `store.form(...)` or `update.form(...)`. */
    form: RouteFormDefinition<'post'>;
    /** The course being edited; leave out for a new course. */
    course?: CourseDetails;
    options: CourseFormOptions;
    can: CourseFormAbilities;
    submitLabel: string;
    /** Where "Cancel" goes. */
    cancelHref: NonNullable<InertiaLinkProps['href']>;
};

/**
 * A course's details, for both the create and the edit page (CRS-02). Plain
 * fields are read from the form; tags, outcomes, prerequisites and
 * instructors are kept in state and always submitted, so an empty list is
 * sent as an empty array. What the signed-in user may not change (the owner,
 * the instructors) is shown read-only and sent back as it stands.
 */
export function CourseForm({
    form,
    course,
    options,
    can,
    submitLabel,
    cancelHref,
}: CourseFormProps) {
    const { t, locale } = useTranslation();
    const number = new Intl.NumberFormat(locale);

    const [tags, setTags] = useState<string[]>(course?.tags ?? []);
    const [outcomes, setOutcomes] = useState<OutcomeItem[]>(
        course?.outcomes ?? [],
    );
    const [prerequisites, setPrerequisites] = useState<string[]>(
        course?.prerequisites.map((item) => item.id) ?? [],
    );
    const [instructors, setInstructors] = useState<string[]>(
        course?.instructors.map((person) => person.id) ?? [],
    );

    const instructorOptions = includeCurrent(
        options.instructors,
        course?.instructors ?? [],
    );

    return (
        <Form
            {...form}
            transform={({ duration_hours, duration_mins, ...data }) => ({
                ...data,
                duration_minutes: joinDuration(duration_hours, duration_mins),
                // Without the right to name the owner, the current one is
                // sent back; none for a new course, which the creator owns.
                owner: can.assignOwner ? data.owner : (course?.owner?.id ?? ''),
                tags,
                outcomes,
                prerequisites,
                instructors,
            })}
            onError={(errors) => focusFirstError(focusableErrors(errors))}
            className="grid max-w-3xl gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <SectionCard title={t('Details')}>
                        <div className="grid gap-4">
                            <CourseBasicsFields
                                course={course}
                                options={options}
                                errors={errors}
                            />

                            <DurationFields
                                defaultMinutes={course?.durationMinutes ?? null}
                                error={errors.duration_minutes}
                            />

                            <Field
                                name="tags"
                                label={t('Tags')}
                                error={listError(errors, 'tags')}
                                hint={t(
                                    'Type a tag and press Enter or a comma to add it. At most :max tags.',
                                    { max: number.format(COURSE_LIMITS.tags) },
                                )}
                            >
                                <TagInput
                                    value={tags}
                                    onChange={setTags}
                                    suggestions={options.tags}
                                    max={COURSE_LIMITS.tags}
                                    maxLength={COURSE_LIMITS.tagLength}
                                />
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard title={t('Owner and instructors')}>
                        <div className="grid gap-4">
                            <CourseOwnerField
                                owners={options.owners}
                                current={course ? course.owner : undefined}
                                canAssign={can.assignOwner}
                                error={errors.owner}
                            />

                            {can.assignInstructors ? (
                                <Field
                                    name="instructors"
                                    label={t('Instructors')}
                                    error={listError(errors, 'instructors')}
                                    hint={t(
                                        'A course can have at most :max instructors.',
                                        {
                                            max: number.format(
                                                COURSE_LIMITS.instructors,
                                            ),
                                        },
                                    )}
                                >
                                    <OptionChecklist
                                        label={t('Instructors')}
                                        options={instructorOptions.map(
                                            (person) => ({
                                                value: person.id,
                                                label: person.name,
                                            }),
                                        )}
                                        value={instructors}
                                        onChange={setInstructors}
                                        max={COURSE_LIMITS.instructors}
                                        emptyText={t(
                                            'No members can instruct courses yet.',
                                        )}
                                    />
                                </Field>
                            ) : (
                                <dl>
                                    <DetailItem label={t('Instructors')}>
                                        {course && course.instructors.length > 0
                                            ? course.instructors
                                                  .map((person) => person.name)
                                                  .join(', ')
                                            : t('None')}
                                    </DetailItem>
                                </dl>
                            )}
                        </div>
                    </SectionCard>

                    <SectionCard
                        title={t('Prerequisites')}
                        description={t(
                            'Courses a learner should complete before this one.',
                        )}
                    >
                        <Field
                            name="prerequisites"
                            label={t('Prerequisite courses')}
                            error={listError(errors, 'prerequisites')}
                            hint={t(
                                'A course can have at most :max prerequisites.',
                                {
                                    max: number.format(
                                        COURSE_LIMITS.prerequisites,
                                    ),
                                },
                            )}
                        >
                            <OptionChecklist
                                label={t('Prerequisite courses')}
                                options={options.courses.map((item) => ({
                                    value: item.id,
                                    label: `${item.code} ${item.title}`,
                                }))}
                                value={prerequisites}
                                onChange={setPrerequisites}
                                max={COURSE_LIMITS.prerequisites}
                                emptyText={t(
                                    'There are no other courses to choose from yet.',
                                )}
                            />
                        </Field>
                    </SectionCard>

                    <SectionCard
                        title={t('Outcomes')}
                        description={t(
                            'What a learner can do after completing the course.',
                        )}
                    >
                        <OutcomeListEditor
                            value={outcomes}
                            onChange={setOutcomes}
                            errors={errors}
                            max={COURSE_LIMITS.outcomes}
                        />
                    </SectionCard>

                    <div className="flex flex-wrap items-center gap-2">
                        <SubmitButton
                            processing={processing}
                            data-test="course-submit"
                        >
                            {submitLabel}
                        </SubmitButton>
                        <Button variant="outline" asChild>
                            <Link href={cancelHref}>{t('Cancel')}</Link>
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

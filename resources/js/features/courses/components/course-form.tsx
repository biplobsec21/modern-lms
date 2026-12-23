import { Form, Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useState } from 'react';
import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import { EditLockField } from '@/components/form/edit-lock-field';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { TagInput } from '@/components/form/tag-input';
import { Button } from '@/components/ui/button';
import { CourseBasicsFields } from '@/features/courses/components/course-basics-fields';
import { CourseOwnerField } from '@/features/courses/components/course-owner-field';
import { DurationFields } from '@/features/courses/components/duration-fields';
import { OptionChecklist } from '@/features/courses/components/option-checklist';
import { OutcomeListEditor } from '@/components/form/outcome-list-editor';
import type { OutcomeItem } from '@/components/form/outcome-list-editor';
import { joinDuration } from '@/features/courses/lib/duration';
import { focusableErrors, listError } from '@/features/courses/lib/form-errors';
import { includeCurrent } from '@/features/courses/lib/include-current';
import { COURSE_LIMITS } from '@/features/courses/lib/limits';
import type {
    CourseDetails,
    CourseFormAbilities,
    CourseFormOptions,
} from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { show } from '@/routes/organization/courses';
import type { RouteFormDefinition } from '@/wayfinder';

export type CourseFormProps = {
    /** `store.form(...)` or `update.form(...)`. */
    form: RouteFormDefinition<'post'>;
    /**
     * The course being edited, from the live page props; leave out for a
     * new course.
     */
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
 *
 * An edit form takes part in edit-conflict detection (openspec:
 * edit-conflicts). The fields start from the course and the options the
 * form was opened with and never follow later props, so a refused save
 * leaves everything as the person entered it; only the notice, and what
 * the person may not change, show the latest.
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
    const organization = useOrganizationSlug();
    const number = new Intl.NumberFormat(locale);

    // What the form was opened with. `course` and `options` are the live
    // props, which a refused save replaces with the latest.
    const [opened] = useState({ course, options });

    const [tags, setTags] = useState<string[]>(opened.course?.tags ?? []);
    const [outcomes, setOutcomes] = useState<OutcomeItem[]>(
        opened.course?.outcomes ?? [],
    );
    const [prerequisites, setPrerequisites] = useState<string[]>(
        opened.course?.prerequisites.map((item) => item.id) ?? [],
    );
    const [instructors, setInstructors] = useState<string[]>(
        opened.course?.instructors.map((person) => person.id) ?? [],
    );

    const instructorOptions = includeCurrent(
        opened.options.instructors,
        opened.course?.instructors ?? [],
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
                // An outcome that someone else has removed since the form
                // was opened no longer exists. It is sent as a new one, so
                // saving over their change brings it back instead of being
                // refused for an outcome the course does not have.
                outcomes: outcomes.map((outcome) =>
                    outcome.id !== null &&
                    !course?.outcomes.some((saved) => saved.id === outcome.id)
                        ? { ...outcome, id: null }
                        : outcome,
                ),
                prerequisites,
                // Without the right to name the instructors, the current
                // ones are sent back, as the course has them now.
                instructors: can.assignInstructors
                    ? instructors
                    : (course?.instructors.map((person) => person.id) ?? []),
            })}
            onError={(errors) => focusFirstError(focusableErrors(errors))}
            className="grid max-w-3xl gap-4"
        >
            {({ errors, processing }) => (
                <>
                    {course ? (
                        <EditLockField
                            lockVersion={course.lockVersion}
                            lastChange={course.lastChange}
                            error={errors.lock_version}
                            latestHref={show.url([organization, course.id])}
                            saveOverNote={t(
                                "The other person's change cannot be brought back from here.",
                            )}
                            processing={processing}
                        />
                    ) : null}

                    <SectionCard title={t('Details')}>
                        <div className="grid gap-4">
                            <CourseBasicsFields
                                course={opened.course}
                                options={opened.options}
                                errors={errors}
                            />

                            <DurationFields
                                defaultMinutes={
                                    opened.course?.durationMinutes ?? null
                                }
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
                                    suggestions={opened.options.tags}
                                    max={COURSE_LIMITS.tags}
                                    maxLength={COURSE_LIMITS.tagLength}
                                    tagTestId="course-tag"
                                />
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard title={t('Owner and instructors')}>
                        <div className="grid gap-4">
                            <CourseOwnerField
                                owners={opened.options.owners}
                                // A choice starts from the owner the form
                                // was opened with; an owner that is only
                                // shown is the one the course has now.
                                current={
                                    (can.assignOwner ? opened.course : course)
                                        ?.owner
                                }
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
                                options={opened.options.courses.map((item) => ({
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

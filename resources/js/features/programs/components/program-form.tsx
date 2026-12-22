import { Form, Link, usePage } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { OutcomeListEditor } from '@/components/form/outcome-list-editor';
import type { OutcomeItem } from '@/components/form/outcome-list-editor';
import { ProgramCourseListEditor } from '@/features/programs/components/program-course-list-editor';
import { ProgramOwnerSelect } from '@/features/programs/components/program-owner-select';
import { courseListError } from '@/features/programs/lib/course-list-error';
import type {
    ProgramCourse,
    ProgramDetails,
    ProgramFormOptions,
} from '@/features/programs/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import type { RouteFormDefinition } from '@/wayfinder';

/** `App\Domain\Programs\ProgramComposition::MAX_OUTCOMES`. */
const MAX_OUTCOMES = 30;

export type ProgramFormProps = {
    /** `store.form(...)` or `update.form(...)`. */
    form: RouteFormDefinition<'post'>;
    options: ProgramFormOptions;
    /** The program being edited; leave out to create one. */
    program?: ProgramDetails;
    submitLabel: string;
    /** Where "Cancel" goes. */
    cancelHref: NonNullable<InertiaLinkProps['href']>;
};

/**
 * A program's details, outcomes and courses (CRS-03), for both the create
 * and the edit page. The outcomes and the courses are kept in state and
 * submitted from it, in the order shown. The server decides every rule;
 * its refusals come back on the field they concern.
 */
export function ProgramForm({
    form,
    options,
    program,
    submitLabel,
    cancelHref,
}: ProgramFormProps) {
    const { t, locale } = useTranslation();
    const me = usePage().props.auth.user.publicId;
    const [outcomes, setOutcomes] = useState<OutcomeItem[]>(
        program?.outcomes ?? [],
    );
    const [courses, setCourses] = useState<ProgramCourse[]>(
        program?.courses ?? [],
    );

    const electives = courses.filter((course) => !course.required).length;

    return (
        <Form
            {...form}
            transform={(data) => ({
                ...data,
                outcomes: outcomes.map(({ id, statement }) => ({
                    id,
                    statement,
                })),
                courses: courses.map(({ id, required }) => ({ id, required })),
            })}
            onError={focusFirstError}
            className="grid gap-5"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field
                            name="title"
                            label={t('Title')}
                            error={errors.title}
                            className="content-start sm:col-span-2"
                        >
                            <Input
                                required
                                maxLength={150}
                                autoComplete="off"
                                defaultValue={program?.title}
                                data-test="program-title"
                            />
                        </Field>

                        <Field
                            name="code"
                            label={t('Code')}
                            error={errors.code}
                            hint={t(
                                'A short code that is unique in your organization.',
                            )}
                            className="content-start"
                        >
                            <Input
                                required
                                maxLength={30}
                                autoComplete="off"
                                defaultValue={program?.code}
                                data-test="program-code"
                            />
                        </Field>
                    </div>

                    <Field
                        name="description"
                        label={t('Description (optional)')}
                        error={errors.description}
                    >
                        <Textarea
                            maxLength={5000}
                            defaultValue={program?.description ?? ''}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            name="owner"
                            label={t('Owner')}
                            error={errors.owner}
                            className="content-start"
                        >
                            <ProgramOwnerSelect
                                owners={options.owners}
                                me={me}
                                program={program}
                            />
                        </Field>

                        <Field
                            name="sequencing"
                            label={t('How it is taken')}
                            error={errors.sequencing}
                            className="content-start"
                        >
                            <NativeSelect
                                required
                                defaultValue={
                                    program?.sequencing.value ??
                                    options.sequencings[0]?.value
                                }
                            >
                                {options.sequencings.map((sequencing) => (
                                    <option
                                        key={sequencing.value}
                                        value={sequencing.value}
                                    >
                                        {sequencing.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    </div>

                    <fieldset className="min-w-0">
                        <legend className="text-sm font-semibold">
                            {t('Outcomes')}
                        </legend>
                        <p className="mb-3 text-xs text-muted-foreground">
                            {t(
                                'What a learner can do after completing the program.',
                            )}
                        </p>
                        <OutcomeListEditor
                            value={outcomes}
                            onChange={setOutcomes}
                            errors={errors}
                            max={MAX_OUTCOMES}
                        />
                    </fieldset>

                    <fieldset className="min-w-0">
                        <legend className="text-sm font-semibold">
                            {t('Courses')}
                        </legend>
                        <p className="mb-3 text-xs text-muted-foreground">
                            {t(
                                'In the order they appear in the program. A course that is not required is an elective.',
                            )}
                        </p>
                        <ProgramCourseListEditor
                            available={options.courses}
                            value={courses}
                            onChange={setCourses}
                            error={courseListError(errors)}
                        />
                    </fieldset>

                    <Field
                        name="electives_required"
                        label={t('Electives to complete')}
                        error={errors.electives_required}
                        hint={t('Electives in this program: :count.', {
                            count: new Intl.NumberFormat(locale).format(
                                electives,
                            ),
                        })}
                        className="sm:max-w-64"
                    >
                        <Input
                            type="number"
                            inputMode="numeric"
                            required
                            min={0}
                            max={electives}
                            step={1}
                            defaultValue={program?.electivesRequired ?? 0}
                            data-test="program-electives-required"
                        />
                    </Field>

                    <div className="flex flex-wrap items-center gap-2 pt-1">
                        <SubmitButton
                            data-test="program-submit"
                            processing={processing}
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

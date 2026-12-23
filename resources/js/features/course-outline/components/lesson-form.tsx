import { Form, Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useState } from 'react';
import { SectionCard } from '@/components/data/section-card';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { LessonBodyField } from '@/features/course-outline/components/lesson-body-field';
import { LessonObjectivesEditor } from '@/features/course-outline/components/lesson-objectives-editor';
import {
    defaultLessonType,
    toMinutes,
} from '@/features/course-outline/lib/lesson-form-data';
import { toWebAddress } from '@/features/course-outline/lib/lesson-link';
import type {
    LessonDetails,
    LessonEditorOptions,
    LessonTypeOption,
    LessonTypeValue,
    OutlineLimits,
} from '@/features/course-outline/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import type { RouteFormDefinition } from '@/wayfinder';

export type LessonFormProps = {
    /** `store.form(...)` or `update.form(...)`. */
    form: RouteFormDefinition<'post'>;
    /** The course's public id. */
    courseId: string;
    /** The lesson being edited; leave out for a new lesson. */
    lesson?: LessonDetails;
    /** The lesson types on offer, with their translated labels. */
    types: LessonTypeOption[];
    limits: OutlineLimits;
    /** Languages and image limits for the body's editor. */
    editor: LessonEditorOptions;
    submitLabel: string;
    /** Where "Cancel" goes. */
    cancelHref: NonNullable<InertiaLinkProps['href']>;
};

/**
 * A lesson's fields, for both the create and the edit page (CRS-05, CRS-06).
 * Plain fields are read from the form. The type, the web address and the
 * objectives are kept in state: the type decides whether the web address is
 * asked for, the address survives a change of type and back, and an empty
 * list of objectives is sent as an empty array. The address is sent as null
 * for a type that has no link. The body is written in the rich-text editor,
 * which sends it as the JSON text of a document in the field `body`.
 */
export function LessonForm({
    form,
    courseId,
    lesson,
    types,
    limits,
    editor,
    submitLabel,
    cancelHref,
}: LessonFormProps) {
    const { t } = useTranslation();

    const [type, setType] = useState<LessonTypeValue>(
        lesson?.type.value ?? defaultLessonType(types),
    );
    const [url, setUrl] = useState(lesson?.url ?? '');
    const [objectives, setObjectives] = useState<string[]>(
        lesson?.objectives ?? [],
    );

    const selected = types.find((option) => option.value === type);
    const hasLink = selected?.hasLink ?? false;

    return (
        <Form
            {...form}
            transform={(data) => ({
                ...data,
                type,
                estimated_minutes: toMinutes(data.estimated_minutes),
                url: hasLink ? toWebAddress(url) : null,
                objectives,
            })}
            onError={focusFirstError}
            className="grid max-w-3xl gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <SectionCard title={t('Details')}>
                        <div className="grid gap-4">
                            <div className="grid gap-4 sm:grid-cols-[14rem_minmax(0,1fr)]">
                                <Field
                                    name="type"
                                    label={t('Type')}
                                    error={errors.type}
                                    hint={
                                        selected?.activity
                                            ? t(
                                                  'This lesson holds a place in the outline. You can set up the activity later.',
                                              )
                                            : undefined
                                    }
                                    className="content-start"
                                >
                                    <NativeSelect
                                        required
                                        value={type}
                                        onChange={(event) =>
                                            setType(
                                                event.target
                                                    .value as LessonTypeValue,
                                            )
                                        }
                                        data-test="lesson-type-select"
                                    >
                                        {types.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <Field
                                    name="title"
                                    label={t('Title')}
                                    error={errors.title}
                                    className="content-start"
                                >
                                    <Input
                                        required
                                        maxLength={150}
                                        autoComplete="off"
                                        defaultValue={lesson?.title ?? ''}
                                        data-test="lesson-title"
                                    />
                                </Field>
                            </div>

                            {hasLink ? (
                                <Field
                                    name="url"
                                    label={t('Web address')}
                                    error={errors.url}
                                    hint={t('Starts with http:// or https://.')}
                                >
                                    <Input
                                        type="url"
                                        inputMode="url"
                                        required
                                        maxLength={2048}
                                        autoComplete="off"
                                        value={url}
                                        onChange={(event) =>
                                            setUrl(event.target.value)
                                        }
                                        data-test="lesson-url"
                                    />
                                </Field>
                            ) : null}

                            <Field
                                name="estimated_minutes"
                                label={t('Estimated time (minutes)')}
                                error={errors.estimated_minutes}
                                className="max-w-48"
                            >
                                <Input
                                    type="number"
                                    inputMode="numeric"
                                    min={1}
                                    max={6000}
                                    step={1}
                                    defaultValue={
                                        lesson?.estimatedMinutes ?? ''
                                    }
                                />
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard
                        title={t('Learning objectives')}
                        description={t(
                            'What a learner can do after this lesson.',
                        )}
                    >
                        <LessonObjectivesEditor
                            value={objectives}
                            onChange={setObjectives}
                            errors={errors}
                            max={limits.objectives}
                        />
                    </SectionCard>

                    <SectionCard title={t('Content')}>
                        <div className="grid grid-cols-[minmax(0,1fr)] gap-4">
                            <LessonBodyField
                                courseId={courseId}
                                body={lesson?.body ?? null}
                                images={lesson?.images ?? {}}
                                issues={lesson?.issues ?? []}
                                editor={editor}
                                error={errors.body}
                            />
                            <Field
                                name="instructor_guidance"
                                label={t('Guidance for instructors')}
                                error={errors.instructor_guidance}
                                hint={t(
                                    'Only staff see this. Learners never do.',
                                )}
                            >
                                <Textarea
                                    rows={5}
                                    maxLength={5000}
                                    defaultValue={
                                        lesson?.instructorGuidance ?? ''
                                    }
                                />
                            </Field>
                        </div>
                    </SectionCard>

                    <div className="flex flex-wrap items-center gap-2">
                        <SubmitButton
                            processing={processing}
                            data-test="lesson-submit"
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

import { useId } from 'react';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type {
    CourseDetails,
    CourseFormOptions,
} from '@/features/courses/types';
import { useTranslation } from '@/hooks/use-translation';

export type CourseBasicsFieldsProps = {
    /** The course being edited; leave out for a new course. */
    course?: CourseDetails;
    options: CourseFormOptions;
    /** The form's validation errors. */
    errors: Partial<Record<string, string>>;
};

/**
 * The plain fields of the course form: title, code, description, category,
 * level (free text, with the levels already in use as suggestions) and
 * language. They are read from the form by name.
 */
export function CourseBasicsFields({
    course,
    options,
    errors,
}: CourseBasicsFieldsProps) {
    const { t } = useTranslation();
    const levelsId = useId();

    // A saved language that is no longer offered stays selectable, so
    // opening the form does not change it.
    const languages = options.languages.some(
        (language) => language.code === course?.language.code,
    )
        ? options.languages
        : [...(course ? [course.language] : []), ...options.languages];

    return (
        <>
            <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_12rem]">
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
                        defaultValue={course?.title ?? ''}
                        data-test="course-title"
                    />
                </Field>
                <Field
                    name="code"
                    label={t('Code')}
                    error={errors.code}
                    hint={t('For example, WEB-101.')}
                    className="content-start"
                >
                    <Input
                        required
                        maxLength={30}
                        autoComplete="off"
                        defaultValue={course?.code ?? ''}
                        data-test="course-code"
                    />
                </Field>
            </div>

            <Field
                name="description"
                label={t('Description')}
                error={errors.description}
            >
                <Textarea
                    rows={4}
                    maxLength={5000}
                    defaultValue={course?.description ?? ''}
                />
            </Field>

            <div className="grid gap-4 sm:grid-cols-3">
                <Field
                    name="category"
                    label={t('Category')}
                    error={errors.category}
                    className="content-start"
                >
                    <NativeSelect defaultValue={course?.category?.id ?? ''}>
                        <option value="">{t('No category')}</option>
                        {options.categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>

                <Field
                    name="level"
                    label={t('Level')}
                    error={errors.level}
                    hint={t('For example, Beginner.')}
                    className="content-start"
                >
                    <Input
                        list={levelsId}
                        maxLength={60}
                        autoComplete="off"
                        defaultValue={course?.level ?? ''}
                    />
                </Field>

                <Field
                    name="language"
                    label={t('Language')}
                    error={errors.language}
                    className="content-start"
                >
                    <NativeSelect
                        required
                        defaultValue={
                            course?.language.code ?? options.defaultLanguage
                        }
                    >
                        {languages.map((language) => (
                            <option
                                key={language.code}
                                value={language.code}
                                lang={language.code}
                            >
                                {language.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            </div>
            <datalist id={levelsId}>
                {options.levels.map((level) => (
                    <option key={level} value={level} />
                ))}
            </datalist>
        </>
    );
}

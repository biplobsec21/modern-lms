import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { TagInput } from '@/components/form/tag-input';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { tagsError } from '@/features/resources/lib/resource-form-errors';
import type {
    ResourceDetails,
    ResourceFormOptions,
    ResourceKind,
} from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';

export type ResourceDetailsFieldsProps = {
    kind: ResourceKind;
    /** The resource being edited; leave out for a new one. */
    resource?: ResourceDetails;
    options: ResourceFormOptions;
    tags: string[];
    onTagsChange: (tags: string[]) => void;
    /** The form's validation errors. */
    errors: Partial<Record<string, string>>;
};

/**
 * What describes a resource whatever its version (RES-02): title, author
 * or source, description, language, who it is for, tags and the rights
 * note, which a file must have (RES-10). The plain fields are read from
 * the form by name; the form submits the tags itself.
 */
export function ResourceDetailsFields({
    kind,
    resource,
    options,
    tags,
    onTagsChange,
    errors,
}: ResourceDetailsFieldsProps) {
    const { t, locale } = useTranslation();
    const { limits } = options;

    // A saved language that is no longer offered stays selectable, so
    // opening the form does not change it.
    const saved = resource?.language ?? null;
    const languages =
        saved === null ||
        options.languages.some((language) => language.value === saved.code)
            ? options.languages
            : [{ value: saved.code, label: saved.label }, ...options.languages];

    return (
        <>
            <Field name="title" label={t('Title')} error={errors.title}>
                <Input
                    required
                    maxLength={limits.title}
                    autoComplete="off"
                    defaultValue={resource?.title ?? ''}
                    data-test="resource-title"
                />
            </Field>

            <div className="grid gap-4 sm:grid-cols-2">
                <Field
                    name="author"
                    label={t('Author or source')}
                    error={errors.author}
                    className="content-start"
                >
                    <Input
                        maxLength={limits.author}
                        autoComplete="off"
                        defaultValue={resource?.author ?? ''}
                        data-test="resource-author"
                    />
                </Field>

                <Field
                    name="language"
                    label={t('Language')}
                    error={errors.language}
                    className="content-start"
                >
                    <NativeSelect
                        defaultValue={saved?.code ?? ''}
                        data-test="resource-language"
                    >
                        <option value="">{t('Not stated')}</option>
                        {languages.map((language) => (
                            <option
                                key={language.value}
                                value={language.value}
                                lang={language.value}
                            >
                                {language.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            </div>

            <Field
                name="description"
                label={t('Description')}
                error={errors.description}
            >
                <Textarea
                    rows={4}
                    maxLength={limits.description}
                    defaultValue={resource?.description ?? ''}
                    data-test="resource-description"
                />
            </Field>

            <Field
                name="audience"
                label={t('Who it is for')}
                error={errors.audience}
                hint={t('For example, Level 2 learners.')}
            >
                <Input
                    maxLength={limits.audience}
                    autoComplete="off"
                    defaultValue={resource?.audience ?? ''}
                    className="sm:max-w-md"
                    data-test="resource-audience"
                />
            </Field>

            <Field
                name="tags"
                label={t('Tags')}
                error={tagsError(errors)}
                hint={t(
                    'Type a tag and press Enter or a comma to add it. At most :max tags.',
                    { max: new Intl.NumberFormat(locale).format(limits.tags) },
                )}
            >
                <TagInput
                    value={tags}
                    onChange={onTagsChange}
                    suggestions={[]}
                    max={limits.tags}
                    maxLength={limits.tagLength}
                    tagTestId="resource-tag"
                />
            </Field>

            <Field
                name="rights_note"
                label={t('Rights note')}
                error={errors.rights_note}
                hint={t(
                    'Who wrote it, or how your organization is allowed to use it.',
                )}
            >
                <Textarea
                    rows={3}
                    required={kind === 'file'}
                    maxLength={limits.rightsNote}
                    defaultValue={resource?.rightsNote ?? ''}
                    data-test="resource-rights-note"
                />
            </Field>
        </>
    );
}

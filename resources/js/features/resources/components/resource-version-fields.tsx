import { Field } from '@/components/form/field';
import { Input } from '@/components/ui/input';
import type {
    ResourceKind,
    ResourceLimits,
    ResourceVersion,
} from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';

export type ResourceVersionFieldsProps = {
    kind: ResourceKind;
    /** The values to start from; leave out for a new version. */
    version?: Pick<ResourceVersion, 'label' | 'publishedOn' | 'identifier'>;
    limits: ResourceLimits;
    /** The form's validation errors. */
    errors: Partial<Record<string, string>>;
};

/**
 * What describes one version of a resource (RES-05): its label, its
 * publication date and its ISBN or catalog number, which a catalog
 * reference must have. They are read from the form by name.
 */
export function ResourceVersionFields({
    kind,
    version,
    limits,
    errors,
}: ResourceVersionFieldsProps) {
    const { t } = useTranslation();

    return (
        <div className="grid gap-4 sm:grid-cols-3">
            <Field
                name="label"
                label={t('Version label')}
                error={errors.label}
                hint={t('For example, 3rd edition.')}
                className="content-start"
            >
                <Input
                    maxLength={limits.label}
                    autoComplete="off"
                    defaultValue={version?.label ?? ''}
                    data-test="resource-label"
                />
            </Field>

            <Field
                name="published_on"
                label={t('Publication date')}
                error={errors.published_on}
                className="content-start"
            >
                <Input
                    type="date"
                    defaultValue={version?.publishedOn ?? ''}
                    data-test="resource-published-on"
                />
            </Field>

            <Field
                name="identifier"
                label={t('ISBN or catalog number')}
                error={errors.identifier}
                className="content-start"
            >
                <Input
                    required={kind === 'reference'}
                    maxLength={limits.identifier}
                    autoComplete="off"
                    defaultValue={version?.identifier ?? ''}
                    data-test="resource-identifier"
                />
            </Field>
        </div>
    );
}

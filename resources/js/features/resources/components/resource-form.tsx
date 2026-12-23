import { Form, Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useState } from 'react';
import { TextLink } from '@/components/common/text-link';
import { SectionCard } from '@/components/data/section-card';
import { EditLockField } from '@/components/form/edit-lock-field';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ResourceDetailsFields } from '@/features/resources/components/resource-details-fields';
import { ResourceFileField } from '@/features/resources/components/resource-file-field';
import { ResourceVersionFields } from '@/features/resources/components/resource-version-fields';
import { currentVersion } from '@/features/resources/lib/current-version';
import { focusableErrors } from '@/features/resources/lib/resource-form-errors';
import type {
    ResourceDetails,
    ResourceFormOptions,
    ResourceKind,
} from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { show } from '@/routes/organization/resources';
import { create as supersede } from '@/routes/organization/resources/versions';
import type { RouteFormDefinition } from '@/wayfinder';

export type ResourceFormProps = {
    /** `store.form(...)` or `update.form(...)`. */
    form: RouteFormDefinition<'post'>;
    /** What is being added, or what the resource being edited is. */
    kind: ResourceKind;
    /**
     * The resource being edited, from the live page props; leave out for a
     * new resource.
     */
    resource?: ResourceDetails;
    options: ResourceFormOptions;
    submitLabel: string;
    /** Where "Cancel" goes. */
    cancelHref: NonNullable<InertiaLinkProps['href']>;
};

/**
 * A resource's details and its version, for both the create and the edit
 * page (RES-01, RES-02). Adding also takes what the kind is made of: a
 * file, with the rights notice beside it (RES-10), or a web address;
 * editing changes neither, that is what superseding is for (RES-05). Tags
 * are kept in state and always submitted, so an empty list is sent as one.
 *
 * An edit form takes part in edit-conflict detection (openspec:
 * edit-conflicts). The fields start from the resource and the options the
 * form was opened with and never follow later props, so a refused save
 * leaves everything as the person entered it; only the notice shows the
 * latest.
 */
export function ResourceForm({
    form,
    kind,
    resource,
    options,
    submitLabel,
    cancelHref,
}: ResourceFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    // What the form was opened with. `resource` and `options` are the live
    // props, which a refused save replaces with the latest.
    const [opened] = useState({ resource, options });
    const [tags, setTags] = useState<string[]>(opened.resource?.tags ?? []);
    const version = opened.resource
        ? currentVersion(opened.resource.versions)
        : null;
    const { limits } = opened.options;

    return (
        <Form
            {...form}
            transform={(data) => ({ ...data, tags })}
            onError={(errors) => focusFirstError(focusableErrors(errors))}
            className="grid max-w-3xl gap-4"
        >
            {({ errors, processing, progress }) => (
                <>
                    {resource ? (
                        <EditLockField
                            lockVersion={resource.lockVersion}
                            lastChange={
                                resource.changedAt === null
                                    ? null
                                    : { by: null, at: resource.changedAt }
                            }
                            error={errors.lock_version}
                            latestHref={show.url([organization, resource.id])}
                            saveOverNote={t(
                                "The other person's change cannot be brought back from here.",
                            )}
                            processing={processing}
                        />
                    ) : (
                        <input type="hidden" name="kind" value={kind} />
                    )}

                    {!resource && kind === 'file' ? (
                        <SectionCard title={t('File')}>
                            <ResourceFileField
                                file={opened.options.file}
                                error={errors.file}
                                progress={progress}
                            />
                        </SectionCard>
                    ) : null}

                    {!resource && kind === 'link' ? (
                        <SectionCard title={t('Link')}>
                            <Field
                                name="url"
                                label={t('Web address')}
                                error={errors.url}
                            >
                                <Input
                                    type="url"
                                    required
                                    maxLength={limits.url}
                                    placeholder="https://"
                                    autoComplete="off"
                                    data-test="resource-url"
                                />
                            </Field>
                        </SectionCard>
                    ) : null}

                    <SectionCard title={t('Details')}>
                        <div className="grid gap-4">
                            <ResourceDetailsFields
                                kind={kind}
                                resource={opened.resource}
                                options={opened.options}
                                tags={tags}
                                onTagsChange={setTags}
                                errors={errors}
                            />
                        </div>
                    </SectionCard>

                    <SectionCard
                        title={t('This version')}
                        description={
                            resource ? (
                                <>
                                    {t(
                                        'To change the file, the address or the edition, supersede the resource.',
                                    )}{' '}
                                    <TextLink
                                        href={supersede([
                                            organization,
                                            resource.id,
                                        ])}
                                        className="inline-flex min-h-6 items-center"
                                        data-test="edit-supersede-link"
                                    >
                                        {t('Supersede this resource')}
                                    </TextLink>
                                </>
                            ) : kind === 'reference' ? (
                                t(
                                    'A catalog reference needs its ISBN or catalog number.',
                                )
                            ) : (
                                t('What tells this version from a later one.')
                            )
                        }
                    >
                        <ResourceVersionFields
                            kind={kind}
                            version={version ?? undefined}
                            limits={limits}
                            errors={errors}
                        />
                    </SectionCard>

                    <div className="flex flex-wrap items-center gap-2">
                        <SubmitButton
                            processing={processing}
                            data-test="resource-submit"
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

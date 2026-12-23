import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import { SectionCard } from '@/components/data/section-card';
import { EditLockField } from '@/components/form/edit-lock-field';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { ResourceFileField } from '@/features/resources/components/resource-file-field';
import { ResourceVersionFields } from '@/features/resources/components/resource-version-fields';
import { currentVersion } from '@/features/resources/lib/current-version';
import type {
    ResourceDetails,
    ResourceFormOptions,
} from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { show } from '@/routes/organization/resources';
import { store } from '@/routes/organization/resources/versions';

export type SupersedeFormProps = {
    /** The resource, from the live page props. */
    resource: ResourceDetails;
    options: ResourceFormOptions;
};

/**
 * A new version of a resource (RES-05): a new file, with the rights notice
 * beside it (RES-10), a new address or a new edition, and a note on what
 * changed. The version fields start empty, since it is a new edition; the
 * current version is named so the person sees what they supersede.
 *
 * It takes part in edit-conflict detection (openspec: edit-conflicts): the
 * form sends the change counter it was opened with and keeps what was
 * entered when the save is refused. The limits come from the options the
 * form was opened with; the current version shown is the latest.
 */
export function SupersedeForm({ resource, options }: SupersedeFormProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    // What the form was opened with; `options` is the live prop.
    const [opened] = useState(options);
    const { limits } = opened;
    const { kind } = resource;
    const current = currentVersion(resource.versions);
    const list = new Intl.ListFormat(locale, { style: 'short', type: 'unit' });
    const resourceHref = show([organization, resource.id]);

    return (
        <Form
            {...store.form([organization, resource.id])}
            onError={focusFirstError}
            className="grid max-w-3xl gap-4"
        >
            {({ errors, processing, progress }) => (
                <>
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
                            'Their change stays. Your version is added after it.',
                        )}
                        processing={processing}
                    />

                    <SectionCard
                        title={t('New version')}
                        description={
                            <>
                                {current ? (
                                    <span
                                        className="block"
                                        data-test="supersede-current"
                                    >
                                        {t('Current: :details', {
                                            details: list.format(
                                                [
                                                    t('Version :number', {
                                                        number: new Intl.NumberFormat(
                                                            locale,
                                                        ).format(
                                                            current.number,
                                                        ),
                                                    }),
                                                    current.label,
                                                    current.identifier,
                                                ].filter(
                                                    (part): part is string =>
                                                        Boolean(part),
                                                ),
                                            ),
                                        })}
                                    </span>
                                ) : null}
                                <span className="block">
                                    {kind === 'file'
                                        ? t(
                                              'The current version stays in the history and can still be downloaded by staff.',
                                          )
                                        : t(
                                              'The current version stays in the history.',
                                          )}
                                </span>
                            </>
                        }
                    >
                        <div className="grid gap-4">
                            {kind === 'file' ? (
                                <ResourceFileField
                                    file={opened.file}
                                    error={errors.file}
                                    progress={progress}
                                />
                            ) : null}

                            {kind === 'link' ? (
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
                            ) : null}

                            <Field
                                name="note"
                                label={t('What changed')}
                                error={errors.note}
                                hint={t(
                                    'Shown with the version in the history of the resource.',
                                )}
                            >
                                <Textarea
                                    rows={3}
                                    required
                                    maxLength={limits.note}
                                    data-test="resource-note"
                                />
                            </Field>

                            <ResourceVersionFields
                                kind={kind}
                                limits={limits}
                                errors={errors}
                            />
                        </div>
                    </SectionCard>

                    <div className="flex flex-wrap items-center gap-2">
                        <SubmitButton
                            processing={processing}
                            data-test="resource-submit"
                        >
                            {t('Add version')}
                        </SubmitButton>
                        <Button variant="outline" asChild>
                            <Link href={resourceHref}>{t('Cancel')}</Link>
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

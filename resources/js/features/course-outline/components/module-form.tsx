import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { EditLockField } from '@/components/form/edit-lock-field';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import {
    DialogClose,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { OutlineModule } from '@/features/course-outline/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { store, update } from '@/routes/organization/courses/modules';
import { edit } from '@/routes/organization/courses/outline';

/** What the module dialog needs of a module. */
export type ModuleFormModule = Pick<
    OutlineModule,
    'id' | 'title' | 'summary' | 'lockVersion' | 'changedAt'
>;

export type ModuleFormProps = {
    /** The course's public id. */
    courseId: string;
    /**
     * The module to rename, as the live page props hold it, or null to add
     * one.
     */
    module: ModuleFormModule | null;
    /** The server took the save. */
    onSaved: () => void;
};

/**
 * The form inside the module dialog (CRS-04): a module's title and summary.
 * Mount it anew each time the dialog opens, so it starts from what is saved.
 *
 * Renaming takes part in edit-conflict detection (openspec: edit-conflicts):
 * the form sends the change counter it was opened with, and when someone
 * else renamed the module meanwhile it shows the conflict notice in its
 * compact form and keeps what was typed. The fields start from the module
 * the dialog was opened with and never follow later props. Adding a module
 * sends no counter.
 */
export function ModuleForm({ courseId, module, onSaved }: ModuleFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    // The module the dialog was opened with. `module` is the live prop,
    // which a refused save replaces with the latest.
    const [opened] = useState(module);
    const form = module
        ? update.form([organization, courseId, module.id])
        : store.form([organization, courseId]);

    return (
        <Form
            {...form}
            className="space-y-6"
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
            onError={focusFirstError}
        >
            {({ errors, processing }) => (
                <>
                    <DialogHeader>
                        <DialogTitle>
                            {module ? t('Rename module') : t('Add module')}
                        </DialogTitle>
                        <DialogDescription>
                            {module
                                ? t("Change the module's title and summary.")
                                : t('A module groups lessons of this course.')}
                        </DialogDescription>
                    </DialogHeader>

                    {module ? (
                        <EditLockField
                            lockVersion={module.lockVersion}
                            lastChange={
                                module.changedAt === null
                                    ? null
                                    : { by: null, at: module.changedAt }
                            }
                            error={errors.lock_version}
                            latestHref={edit.url([organization, courseId])}
                            saveOverNote={t(
                                "The other person's change cannot be brought back from here.",
                            )}
                            processing={processing}
                            compact
                        />
                    ) : null}

                    <div className="grid gap-4">
                        <Field
                            id="module-title"
                            name="title"
                            label={t('Title')}
                            error={errors.title}
                        >
                            <Input
                                required
                                maxLength={150}
                                autoComplete="off"
                                autoFocus
                                defaultValue={opened?.title ?? ''}
                                data-test="module-title"
                            />
                        </Field>

                        <Field
                            id="module-summary"
                            name="summary"
                            label={t('Summary')}
                            error={errors.summary}
                            hint={t(
                                'What the module covers, in a few sentences. Optional.',
                            )}
                        >
                            <Textarea
                                maxLength={2000}
                                rows={3}
                                defaultValue={opened?.summary ?? ''}
                                data-test="module-summary"
                            />
                        </Field>
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">{t('Cancel')}</Button>
                        </DialogClose>

                        <SubmitButton
                            processing={processing}
                            data-test="module-save"
                        >
                            {module ? t('Save') : t('Add module')}
                        </SubmitButton>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

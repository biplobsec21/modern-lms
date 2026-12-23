import { Form } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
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

export type ModuleDialogProps = {
    /** The course's public id. */
    courseId: string;
    /** The module to rename, or null to add one. */
    module: Pick<OutlineModule, 'id' | 'title' | 'summary'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /**
     * The control that opened the dialog. The dialog has no trigger of its
     * own, so focus is sent back there when it closes (A11Y-13).
     */
    returnFocusTo?: () => HTMLElement | null;
};

/**
 * Adds a module to a course or renames one (CRS-04): its title and summary.
 * The form is re-mounted each time the dialog opens, so it starts from what
 * is saved. The server answers with a toast and the fresh outline.
 */
export function ModuleDialog({
    courseId,
    module,
    open,
    onOpenChange,
    returnFocusTo,
}: ModuleDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const form = module
        ? update.form([organization, courseId, module.id])
        : store.form([organization, courseId]);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                onCloseAutoFocus={(event) => {
                    const opener = returnFocusTo?.();

                    if (opener) {
                        event.preventDefault();
                        opener.focus();
                    }
                }}
            >
                <Form
                    key={`${String(open)}-${module?.id ?? 'new'}`}
                    {...form}
                    className="space-y-6"
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    onError={focusFirstError}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>
                                    {module
                                        ? t('Rename module')
                                        : t('Add module')}
                                </DialogTitle>
                                <DialogDescription>
                                    {module
                                        ? t(
                                              "Change the module's title and summary.",
                                          )
                                        : t(
                                              'A module groups lessons of this course.',
                                          )}
                                </DialogDescription>
                            </DialogHeader>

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
                                        defaultValue={module?.title ?? ''}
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
                                        defaultValue={module?.summary ?? ''}
                                        data-test="module-summary"
                                    />
                                </Field>
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary">
                                        {t('Cancel')}
                                    </Button>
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
            </DialogContent>
        </Dialog>
    );
}

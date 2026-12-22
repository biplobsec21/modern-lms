import { Form } from '@inertiajs/react';
import { useRef } from 'react';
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
import type { CourseCategory } from '@/features/courses/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { update } from '@/routes/organization/course-categories';

export type RenameCategoryDialogProps = {
    category: Pick<CourseCategory, 'id' | 'name'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Renames a category. The form is re-mounted each time the dialog opens, so
 * it starts from the saved name. After a refused name, focus goes back to
 * this dialog's field (the page has another field named `name`).
 */
export function RenameCategoryDialog({
    category,
    open,
    onOpenChange,
}: RenameCategoryDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const input = useRef<HTMLInputElement>(null);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                {category ? (
                    <Form
                        key={`${String(open)}-${category.id}`}
                        {...update.form([organization, category.id])}
                        className="space-y-6"
                        options={{ preserveScroll: true }}
                        onSuccess={() => onOpenChange(false)}
                        onError={() => input.current?.focus()}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>
                                        {t('Rename category')}
                                    </DialogTitle>
                                    <DialogDescription>
                                        {t(
                                            'Courses in this category show the new name.',
                                        )}
                                    </DialogDescription>
                                </DialogHeader>

                                <Field
                                    id="rename-category-name"
                                    name="name"
                                    label={t('Name')}
                                    error={errors.name}
                                >
                                    <Input
                                        ref={input}
                                        required
                                        maxLength={80}
                                        autoComplete="off"
                                        autoFocus
                                        defaultValue={category.name}
                                        data-test="category-rename-name"
                                    />
                                </Field>

                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button variant="secondary">
                                            {t('Cancel')}
                                        </Button>
                                    </DialogClose>

                                    <SubmitButton
                                        processing={processing}
                                        data-test="category-rename-submit"
                                    >
                                        {t('Save')}
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                ) : null}
            </DialogContent>
        </Dialog>
    );
}

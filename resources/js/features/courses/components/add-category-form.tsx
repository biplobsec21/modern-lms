import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { SectionCard } from '@/components/data/section-card';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Input } from '@/components/ui/input';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { store } from '@/routes/organization/course-categories';

/**
 * Adds a course category by name. The server refuses a name already in use
 * and shows that on the field; after a success the field is emptied for the
 * next one.
 */
export function AddCategoryForm() {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <SectionCard title={t('Add a category')}>
            <Form
                {...store.form(organization)}
                options={{ preserveScroll: true }}
                resetOnSuccess
                onError={focusFirstError}
                className="grid gap-3 sm:max-w-sm"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            id="new-category-name"
                            name="name"
                            label={t('Name')}
                            error={errors.name}
                            hint={t('For example, Web development.')}
                        >
                            <Input
                                required
                                maxLength={80}
                                autoComplete="off"
                                data-test="category-name"
                            />
                        </Field>
                        <SubmitButton
                            processing={processing}
                            data-test="category-add"
                            className="justify-self-start"
                        >
                            <Plus aria-hidden="true" />
                            {t('Add category')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </SectionCard>
    );
}

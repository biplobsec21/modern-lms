import { Form } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';

type ProfileFormProps = {
    name: string;
    email: string | null;
};

/**
 * Name and optional email. The mobile number is not part of this form: it
 * changes through its own verified flow (`ChangeMobileForm`).
 */
export function ProfileForm({ name, email }: ProfileFormProps) {
    const { t } = useTranslation();

    return (
        <Form
            {...ProfileController.update.form()}
            options={{ preserveScroll: true }}
            className="grid gap-4"
        >
            {({ processing, errors }) => (
                <>
                    <Field name="name" label={t('Name')} error={errors.name}>
                        <Input
                            defaultValue={name}
                            required
                            autoComplete="name"
                            placeholder={t('Full name')}
                        />
                    </Field>

                    <Field
                        name="email"
                        label={t('Email address (optional)')}
                        error={errors.email}
                    >
                        <Input
                            type="email"
                            defaultValue={email ?? ''}
                            autoComplete="email"
                        />
                    </Field>

                    <div>
                        <SubmitButton
                            processing={processing}
                            data-test="update-profile-button"
                        >
                            {t('Save')}
                        </SubmitButton>
                    </div>
                </>
            )}
        </Form>
    );
}

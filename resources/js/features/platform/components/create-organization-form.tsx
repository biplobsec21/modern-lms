import { Form, Link } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { MobileInput } from '@/components/form/mobile-input';
import { PasswordInput } from '@/components/form/password-input';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { index, store } from '@/routes/platform/organizations';

/**
 * A new organization with its first owner (ORG-01): the organization's name,
 * the owner's name, mobile number, optional email and a temporary password
 * the owner replaces at first sign-in.
 */
export function CreateOrganizationForm() {
    const { t } = useTranslation();

    return (
        <Form
            {...store.form()}
            // The server requires a lowercase email address.
            transform={(data) => ({
                ...data,
                email:
                    typeof data.email === 'string'
                        ? data.email.trim().toLowerCase()
                        : data.email,
            })}
            onError={focusFirstError}
            className="grid gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <Field
                        name="organization_name"
                        label={t('Organization name')}
                        error={errors.organization_name}
                        hint={t('Its web address is made from this name.')}
                    >
                        <Input
                            required
                            maxLength={255}
                            autoComplete="off"
                            autoFocus
                        />
                    </Field>

                    <fieldset className="grid gap-4 border-t pt-4">
                        <legend className="pe-2 text-sm font-semibold">
                            {t('First owner')}
                        </legend>

                        <Field
                            name="name"
                            label={t('Full name')}
                            error={errors.name}
                        >
                            <Input
                                required
                                maxLength={255}
                                autoComplete="off"
                            />
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                name="mobile"
                                label={t('Mobile number')}
                                error={errors.mobile}
                                hint={t('The owner signs in with this number.')}
                                className="content-start"
                            >
                                <MobileInput
                                    required
                                    maxLength={30}
                                    autoComplete="off"
                                />
                            </Field>

                            <Field
                                name="email"
                                label={t('Email address (optional)')}
                                error={errors.email}
                                className="content-start"
                            >
                                <Input
                                    type="email"
                                    autoComplete="off"
                                    maxLength={255}
                                    dir="ltr"
                                />
                            </Field>
                        </div>

                        <Field
                            name="password"
                            label={t('Temporary password')}
                            error={errors.password}
                            hint={t(
                                'Give this password to the owner. They must choose a new one at first sign-in.',
                            )}
                        >
                            <PasswordInput
                                required
                                autoComplete="new-password"
                            />
                        </Field>
                    </fieldset>

                    <div className="flex flex-wrap items-center gap-2 pt-1">
                        <SubmitButton
                            processing={processing}
                            data-test="create-organization-submit"
                        >
                            {t('Create organization')}
                        </SubmitButton>
                        <Button variant="outline" asChild>
                            <Link href={index()}>{t('Cancel')}</Link>
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { MobileInput } from '@/components/form/mobile-input';
import { RoleSelect } from '@/components/form/role-select';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { InviteExistingAccount } from '@/features/users/components/invite-existing-account';
import { TemporaryPasswordField } from '@/features/users/components/temporary-password-field';
import { existingAccountFrom } from '@/features/users/lib/existing-account';
import type { ExistingAccountFlash } from '@/features/users/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { index, store } from '@/routes/users';
import type { RoleOption } from '@/types/roles';

export type CreateUserFormProps = {
    assignableRoles: RoleOption[];
};

/**
 * New account: name, mobile, optional email, role and temporary password.
 * When the number already has an account, the server flashes
 * `existingAccount` and the form offers to invite that account instead.
 */
export function CreateUserForm({ assignableRoles }: CreateUserFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [password, setPassword] = useState('');

    // The role with the fewest permissions is the safe default.
    const defaultRole = assignableRoles.reduce<RoleOption | undefined>(
        (least, role) =>
            least === undefined ||
            role.permissions.length < least.permissions.length
                ? role
                : least,
        undefined,
    )?.id;
    const [role, setRole] = useState(defaultRole);
    // Set from the flash of the submit that found the number taken, cleared
    // when the form is submitted again.
    const [existingAccount, setExistingAccount] =
        useState<ExistingAccountFlash | null>(null);

    return (
        <Form
            {...store.form(organization)}
            // The server requires a lowercase email address.
            transform={(data) => ({
                ...data,
                email:
                    typeof data.email === 'string'
                        ? data.email.trim().toLowerCase()
                        : data.email,
            })}
            onStart={() => setExistingAccount(null)}
            onFlash={(flash) => setExistingAccount(existingAccountFrom(flash))}
            className="grid gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <Field
                        name="name"
                        label={t('Full name')}
                        error={errors.name}
                    >
                        <Input
                            required
                            maxLength={255}
                            autoComplete="off"
                            autoFocus
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            name="mobile"
                            label={t('Mobile number')}
                            error={errors.mobile}
                            hint={t('The user signs in with this number.')}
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

                    {existingAccount ? (
                        <InviteExistingAccount
                            mobile={existingAccount.mobile}
                            role={role}
                        />
                    ) : null}

                    <Field
                        name="role"
                        label={t('Role')}
                        error={errors.role}
                        hint={t('More roles can be granted on the user page.')}
                        className="sm:max-w-64"
                    >
                        <RoleSelect
                            roles={assignableRoles}
                            defaultValue={defaultRole}
                            onValueChange={setRole}
                        />
                    </Field>

                    <Field
                        name="password"
                        label={t('Temporary password')}
                        error={errors.password}
                        hint={t(
                            'The user must choose a new password at first sign-in.',
                        )}
                    >
                        <TemporaryPasswordField
                            value={password}
                            onChange={setPassword}
                        />
                    </Field>

                    <div className="flex flex-wrap items-center gap-2 pt-1">
                        <SubmitButton processing={processing}>
                            {t('Create user')}
                        </SubmitButton>
                        <Button variant="outline" asChild>
                            <Link href={index(organization)}>
                                {t('Cancel')}
                            </Link>
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

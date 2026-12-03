import { Form } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { RoleSelect } from '@/features/users/components/role-select';
import { SectionCard } from '@/components/data/section-card';
import type { AssignableRole, ManagedUser } from '@/features/users/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { update as updateRole } from '@/routes/users/role';

export type ChangeRoleFormProps = {
    user: ManagedUser;
    assignableRoles: AssignableRole[];
};

/** Change a user's role (openspec: "Role assignment and change"). */
export function ChangeRoleForm({ user, assignableRoles }: ChangeRoleFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    // A role the administrator may not assign (e.g. owner) is not offered,
    // so the select starts empty rather than on a wrong value.
    const currentRole = assignableRoles.some((role) => role.value === user.role)
        ? user.role
        : undefined;

    return (
        <SectionCard
            title={t('Change role')}
            description={t(
                'Choose what this user can do in your organization.',
            )}
        >
            <Form
                {...updateRole.form([organization, user.publicId])}
                options={{ preserveScroll: true }}
                className="grid gap-3 sm:max-w-64"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            name="role"
                            label={t('Role')}
                            error={errors.role}
                        >
                            <RoleSelect
                                // Re-mount after a saved change so the
                                // select shows the stored role.
                                key={user.role}
                                roles={assignableRoles}
                                defaultValue={currentRole}
                            />
                        </Field>
                        <SubmitButton
                            processing={processing}
                            className="justify-self-start"
                        >
                            {t('Save role')}
                        </SubmitButton>
                    </>
                )}
            </Form>
        </SectionCard>
    );
}

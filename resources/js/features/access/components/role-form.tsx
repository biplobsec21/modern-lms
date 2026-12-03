import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { PermissionChecklist } from '@/features/access/components/permission-checklist';
import { firstPermissionError } from '@/features/access/lib/first-permission-error';
import type { PermissionGroupData } from '@/features/access/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { index } from '@/routes/organization/roles';
import type { RouteFormDefinition } from '@/wayfinder';

export type RoleFormProps = {
    /** `store.form(...)` or `update.form(...)`. */
    form: RouteFormDefinition<'post'>;
    catalogue: PermissionGroupData[];
    defaultName?: string;
    defaultPermissions?: string[];
    submitLabel: string;
};

/**
 * Name and permissions of a custom role, for both the create and the edit
 * page. The checked permissions are kept in state and always submitted, so
 * an empty list is sent as an empty array.
 */
export function RoleForm({
    form,
    catalogue,
    defaultName = '',
    defaultPermissions = [],
    submitLabel,
}: RoleFormProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [permissions, setPermissions] =
        useState<string[]>(defaultPermissions);

    return (
        <Form
            {...form}
            transform={(data) => ({ ...data, permissions })}
            onError={focusFirstError}
            className="grid gap-4"
        >
            {({ errors, processing }) => (
                <>
                    <Field
                        name="name"
                        label={t('Role name')}
                        error={errors.name}
                        className="sm:max-w-sm"
                    >
                        <Input
                            required
                            maxLength={60}
                            autoComplete="off"
                            defaultValue={defaultName}
                            data-test="role-name"
                        />
                    </Field>

                    <Field
                        id="permissions"
                        label={t('Permissions')}
                        error={firstPermissionError(errors)}
                        hint={t(
                            'You can only grant permissions you hold yourself; the others are greyed out. Permissions marked "Separate" are never included in another permission and must be chosen on their own.',
                        )}
                    >
                        <PermissionChecklist
                            catalogue={catalogue}
                            value={permissions}
                            onChange={setPermissions}
                        />
                    </Field>

                    <div className="flex flex-wrap items-center gap-2 pt-1">
                        <SubmitButton
                            data-test="role-submit"
                            processing={processing}
                        >
                            {submitLabel}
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

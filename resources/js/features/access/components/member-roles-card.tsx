import { Form, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useState } from 'react';
import { IconButton } from '@/components/common/icon-button';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { SectionCard } from '@/components/data/section-card';
import { Field } from '@/components/form/field';
import { RoleSelect } from '@/components/form/role-select';
import { SubmitButton } from '@/components/form/submit-button';
import { RoleKindBadge } from '@/features/access/components/role-kind-badge';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy, store } from '@/routes/users/roles';
import type { RoleOption } from '@/types/roles';

export type MemberRolesCardProps = {
    /** Public id of the member. */
    userId: string;
    userName: string;
    /** The roles the member holds. */
    roles: RoleOption[];
    /** Roles the signed-in user may grant. */
    assignableRoles: RoleOption[];
    /** Ids of the held roles the signed-in user may revoke from this member. */
    revocableRoles: string[];
};

/**
 * A member's roles (ROL-04, ROL-05): each held role with a revoke button
 * when the server allows it, and a select to grant one more. The server
 * checks every grant and revoke again and explains a refusal in a toast.
 */
export function MemberRolesCard({
    userId,
    userName,
    roles,
    assignableRoles,
    revocableRoles,
}: MemberRolesCardProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [roleToRevoke, setRoleToRevoke] = useState<RoleOption | null>(null);
    const [revokeOpen, setRevokeOpen] = useState(false);
    const [revoking, setRevoking] = useState(false);

    const heldIds = new Set(roles.map((role) => role.id));
    const grantable = assignableRoles.filter((role) => !heldIds.has(role.id));

    const confirmRevoke = (role: RoleOption) => {
        setRoleToRevoke(role);
        setRevokeOpen(true);
    };

    const revoke = () => {
        if (!roleToRevoke) {
            return;
        }

        router.visit(destroy([organization, userId, roleToRevoke.id]), {
            preserveScroll: true,
            onStart: () => setRevoking(true),
            onFinish: () => setRevoking(false),
            onSuccess: () => setRevokeOpen(false),
        });
    };

    return (
        <SectionCard
            title={t('Roles')}
            description={t(
                'A member can hold several roles and gets every permission they include.',
            )}
        >
            <div className="grid gap-4">
                {roles.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('This user holds no roles yet.')}
                    </p>
                ) : (
                    <ul className="grid gap-2">
                        {roles.map((role) => (
                            <li
                                key={role.id}
                                data-test="member-role"
                                className="flex h-row items-center justify-between gap-2 rounded-lg border px-3"
                            >
                                <span className="flex min-w-0 items-center gap-2">
                                    <span className="truncate font-medium">
                                        {role.name}
                                    </span>
                                    <RoleKindBadge system={role.system} />
                                </span>
                                {revocableRoles.includes(role.id) ? (
                                    <IconButton
                                        icon={X}
                                        label={t('Revoke :role from :name', {
                                            role: role.name,
                                            name: userName,
                                        })}
                                        data-test="member-role-revoke"
                                        onClick={() => confirmRevoke(role)}
                                    />
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}

                {grantable.length > 0 ? (
                    <Form
                        // Re-mount after a grant so the select starts empty.
                        key={[...heldIds].join(',')}
                        {...store.form([organization, userId])}
                        options={{ preserveScroll: true }}
                        className="grid gap-3 sm:max-w-64"
                    >
                        {({ errors, processing }) => (
                            <>
                                <Field
                                    name="role"
                                    label={t('Grant a role')}
                                    error={errors.role}
                                >
                                    <RoleSelect
                                        roles={grantable}
                                        dataTest="member-role-grant-select"
                                    />
                                </Field>
                                <SubmitButton
                                    data-test="member-role-grant"
                                    processing={processing}
                                    className="justify-self-start"
                                >
                                    {t('Grant')}
                                </SubmitButton>
                            </>
                        )}
                    </Form>
                ) : (
                    <p className="text-xs text-muted-foreground">
                        {t('There are no other roles you can grant.')}
                    </p>
                )}
            </div>

            <ConfirmDialog
                open={revokeOpen}
                onOpenChange={setRevokeOpen}
                title={t('Revoke role')}
                description={t(
                    ':name loses the permissions of :role unless another role they hold includes them.',
                    {
                        name: userName,
                        role: roleToRevoke?.name ?? '',
                    },
                )}
                cancelLabel={t('Keep role')}
                confirmLabel={t('Revoke role')}
                confirmTestId="member-role-revoke-confirm"
                processing={revoking}
                onConfirm={revoke}
            />
        </SectionCard>
    );
}

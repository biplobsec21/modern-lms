import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import type { RoleListItem } from '@/features/access/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/roles';

export type DeleteRoleDialogProps = {
    role: Pick<RoleListItem, 'id' | 'name'> | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms deleting a custom role. The server refuses a role still in use. */
export function DeleteRoleDialog({
    role,
    open,
    onOpenChange,
}: DeleteRoleDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);

    const deleteRole = () => {
        if (!role) {
            return;
        }

        router.visit(destroy([organization, role.id]), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <ConfirmDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('Delete role')}
            description={t(
                'Are you sure you want to delete the role :name? This cannot be undone.',
                { name: role?.name ?? '' },
            )}
            cancelLabel={t('Keep role')}
            confirmLabel={t('Delete role')}
            confirmTestId="delete-role-confirm"
            processing={processing}
            onConfirm={deleteRole}
        />
    );
}

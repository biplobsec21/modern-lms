import { Mail, X } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { roleLabel } from '@/lib/role-label';
import { useTranslation } from '@/hooks/use-translation';
import type { OrganizationInvitation } from '@/types';

type OrganizationInvitationRowProps = {
    invitation: OrganizationInvitation;
    canCancel: boolean;
    onCancel: (invitation: OrganizationInvitation) => void;
};

/** One pending invitation: email, offered role and cancel action. */
export function OrganizationInvitationRow({
    invitation,
    canCancel,
    onCancel,
}: OrganizationInvitationRowProps) {
    const { t } = useTranslation();

    return (
        <li
            data-test="invitation-row"
            className="flex items-center justify-between rounded-lg border p-4"
        >
            <div className="flex items-center gap-4">
                <div className="flex size-10 items-center justify-center rounded-full bg-muted">
                    <Mail
                        aria-hidden="true"
                        className="size-5 text-muted-foreground"
                    />
                </div>
                <div>
                    <div className="font-medium">{invitation.email}</div>
                    <div className="text-sm text-muted-foreground">
                        {roleLabel(t, invitation.role, invitation.role_label)}
                    </div>
                </div>
            </div>

            {canCancel ? (
                <IconButton
                    icon={X}
                    label={t('Cancel invitation for :email', {
                        email: invitation.email,
                    })}
                    data-test="invitation-cancel-button"
                    onClick={() => onCancel(invitation)}
                />
            ) : null}
        </li>
    );
}

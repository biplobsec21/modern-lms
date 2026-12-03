import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import type { DashboardInvitation } from '@/types';

type PendingInvitationCardProps = {
    invitation: DashboardInvitation;
    processing: boolean;
    onAccept: () => void;
    onDecline: () => void;
};

/** One invitation in the pending-invitations dialog, with accept/decline. */
export function PendingInvitationCard({
    invitation,
    processing,
    onAccept,
    onDecline,
}: PendingInvitationCardProps) {
    const { t } = useTranslation();

    return (
        <div
            data-test="pending-invitation-row"
            className="rounded-lg border p-4"
        >
            <div className="space-y-1">
                <p className="font-medium">{invitation.organization.name}</p>
                <p className="text-sm text-muted-foreground">
                    {t(':name invited you to join this organization.', {
                        name: invitation.inviterName,
                    })}
                </p>
            </div>

            <div className="mt-4 flex justify-end gap-2">
                <Button
                    variant="secondary"
                    data-test="pending-invitation-decline"
                    disabled={processing}
                    onClick={onDecline}
                >
                    {t('Decline')}
                </Button>

                <Button
                    data-test="pending-invitation-accept"
                    disabled={processing}
                    onClick={onAccept}
                >
                    {t('Accept')}
                </Button>
            </div>
        </div>
    );
}

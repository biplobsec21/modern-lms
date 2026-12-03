import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import type { PendingInvitation } from '@/types';

type PendingInvitationCardProps = {
    invitation: PendingInvitation;
    processing: boolean;
    onAccept: () => void;
    onDecline: () => void;
};

/**
 * One invitation waiting for the signed-in user: organization, inviter,
 * offered role and expiry, with accept/decline.
 */
export function PendingInvitationCard({
    invitation,
    processing,
    onAccept,
    onDecline,
}: PendingInvitationCardProps) {
    const { t, locale } = useTranslation();
    const dateFormat = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    return (
        <div
            data-test="pending-invitation-row"
            className="rounded-lg border p-3"
        >
            <div className="space-y-0.5">
                <p className="font-medium">{invitation.organization.name}</p>
                <p className="text-sm text-muted-foreground">
                    {t(':name invited you to join this organization.', {
                        name: invitation.inviterName,
                    })}
                </p>
                {invitation.role || invitation.expiresAt ? (
                    <p className="text-xs text-muted-foreground">
                        {invitation.role
                            ? t('Role: :role', { role: invitation.role })
                            : null}
                        {invitation.role && invitation.expiresAt ? (
                            <span aria-hidden="true"> · </span>
                        ) : null}
                        {invitation.expiresAt
                            ? t('Expires on :date', {
                                  date: dateFormat.format(
                                      new Date(invitation.expiresAt),
                                  ),
                              })
                            : null}
                    </p>
                ) : null}
            </div>

            <div className="mt-3 flex justify-end gap-2">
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

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { PendingInvitationsList } from '@/features/organizations/components/pending-invitations-list';
import { useTranslation } from '@/hooks/use-translation';
import type { PendingInvitation } from '@/types';

type PendingInvitationsModalProps = {
    invitations: PendingInvitation[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Lists the invitations waiting for the signed-in user to accept or decline. */
export function PendingInvitationsModal({
    invitations,
    open,
    onOpenChange,
}: PendingInvitationsModalProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent data-test="pending-invitations-modal">
                <DialogHeader>
                    <DialogTitle>{t('Pending invitations')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'Accept or decline the organizations you have been invited to join.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                <PendingInvitationsList
                    invitations={invitations}
                    onLastDeclined={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

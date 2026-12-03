import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { Button } from '@/components/ui/button';
import { InviteMemberModal } from '@/features/organizations/components/invite-member-modal';
import { OrganizationMemberRow } from '@/features/organizations/components/organization-member-row';
import { ReinstateMemberModal } from '@/features/organizations/components/reinstate-member-modal';
import { RemoveMemberModal } from '@/features/organizations/components/remove-member-modal';
import { SuspendMemberModal } from '@/features/organizations/components/suspend-member-modal';
import { useTranslation } from '@/hooks/use-translation';
import type {
    OrganizationMember,
    OrganizationSummary,
    RoleOption,
} from '@/types';

type OrganizationMembersListProps = {
    organization: OrganizationSummary;
    members: OrganizationMember[];
    canInvite: boolean;
    /** Roles the signed-in user may offer in an invitation. */
    availableRoles: RoleOption[];
};

type MemberAction = 'suspend' | 'reinstate' | 'remove';

/**
 * "Members" section (active and suspended members) with the invite,
 * suspend, reinstate and remove dialogs.
 */
export function OrganizationMembersList({
    organization,
    members,
    canInvite,
    availableRoles,
}: OrganizationMembersListProps) {
    const { t } = useTranslation();
    const [inviteOpen, setInviteOpen] = useState(false);
    // The member stays selected after a dialog closes, so its text does not
    // change while the closing animation runs.
    const [action, setAction] = useState<MemberAction | null>(null);
    const [selected, setSelected] = useState<OrganizationMember | null>(null);

    const openDialog = (next: MemberAction) => (member: OrganizationMember) => {
        setSelected(member);
        setAction(next);
    };

    const dialogProps = (dialog: MemberAction) => ({
        organization,
        member: selected,
        open: action === dialog,
        onOpenChange: (open: boolean) => setAction(open ? dialog : null),
    });

    return (
        <section className="space-y-4">
            <div className="flex items-center justify-between">
                <Heading
                    variant="small"
                    title={t('Members')}
                    description={
                        canInvite
                            ? t('Manage who belongs to this organization')
                            : ''
                    }
                />

                {canInvite ? (
                    <Button
                        data-test="invite-member-button"
                        onClick={() => setInviteOpen(true)}
                    >
                        <UserPlus aria-hidden="true" /> {t('Invite member')}
                    </Button>
                ) : null}
            </div>

            <ul className="space-y-2">
                {members.map((member) => (
                    <OrganizationMemberRow
                        key={member.publicId}
                        member={member}
                        onSuspend={openDialog('suspend')}
                        onReinstate={openDialog('reinstate')}
                        onRemove={openDialog('remove')}
                    />
                ))}
            </ul>

            {canInvite ? (
                <InviteMemberModal
                    organization={organization}
                    availableRoles={availableRoles}
                    open={inviteOpen}
                    onOpenChange={setInviteOpen}
                />
            ) : null}

            <SuspendMemberModal {...dialogProps('suspend')} />
            <ReinstateMemberModal {...dialogProps('reinstate')} />
            <RemoveMemberModal {...dialogProps('remove')} />
        </section>
    );
}

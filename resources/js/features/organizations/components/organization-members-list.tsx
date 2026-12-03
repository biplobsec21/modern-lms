import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import { Heading } from '@/components/common/heading';
import { Button } from '@/components/ui/button';
import { InviteMemberModal } from '@/features/organizations/components/invite-member-modal';
import { OrganizationMemberRow } from '@/features/organizations/components/organization-member-row';
import { RemoveMemberModal } from '@/features/organizations/components/remove-member-modal';
import { useTranslation } from '@/hooks/use-translation';
import type {
    OrganizationMember,
    OrganizationPermissions,
    OrganizationSummary,
    RoleOption,
} from '@/types';

type OrganizationMembersListProps = {
    organization: OrganizationSummary;
    members: OrganizationMember[];
    permissions: OrganizationPermissions;
    availableRoles: RoleOption[];
};

/** "Members" section with the invite and remove-member dialogs. */
export function OrganizationMembersList({
    organization,
    members,
    permissions,
    availableRoles,
}: OrganizationMembersListProps) {
    const { t } = useTranslation();
    const [inviteOpen, setInviteOpen] = useState(false);
    const [removeOpen, setRemoveOpen] = useState(false);
    const [memberToRemove, setMemberToRemove] =
        useState<OrganizationMember | null>(null);

    const confirmRemove = (member: OrganizationMember) => {
        setMemberToRemove(member);
        setRemoveOpen(true);
    };

    return (
        <section className="space-y-6">
            <div className="flex items-center justify-between">
                <Heading
                    variant="small"
                    title={t('Members')}
                    description={
                        permissions.canCreateInvitation
                            ? t('Manage who belongs to this organization')
                            : ''
                    }
                />

                {permissions.canCreateInvitation ? (
                    <Button
                        data-test="invite-member-button"
                        onClick={() => setInviteOpen(true)}
                    >
                        <UserPlus aria-hidden="true" /> {t('Invite member')}
                    </Button>
                ) : null}
            </div>

            <ul className="space-y-3">
                {members.map((member) => (
                    <OrganizationMemberRow
                        key={member.publicId}
                        organization={organization}
                        member={member}
                        availableRoles={availableRoles}
                        canUpdateMember={permissions.canUpdateMember}
                        canRemoveMember={permissions.canRemoveMember}
                        onRemove={confirmRemove}
                    />
                ))}
            </ul>

            {permissions.canCreateInvitation ? (
                <InviteMemberModal
                    organization={organization}
                    availableRoles={availableRoles}
                    open={inviteOpen}
                    onOpenChange={setInviteOpen}
                />
            ) : null}

            <RemoveMemberModal
                organization={organization}
                member={memberToRemove}
                open={removeOpen}
                onOpenChange={setRemoveOpen}
            />
        </section>
    );
}

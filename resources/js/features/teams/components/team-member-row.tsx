import { X } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { MemberRoleMenu } from '@/features/teams/components/member-role-menu';
import { roleLabel } from '@/lib/role-label';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';
import type { RoleOption, Team, TeamMember } from '@/types';

type TeamMemberRowProps = {
    team: Team;
    member: TeamMember;
    availableRoles: RoleOption[];
    canUpdateMember: boolean;
    canRemoveMember: boolean;
    onRemove: (member: TeamMember) => void;
};

/** One member: avatar, name, email, role (editable) and remove action. */
export function TeamMemberRow({
    team,
    member,
    availableRoles,
    canUpdateMember,
    canRemoveMember,
    onRemove,
}: TeamMemberRowProps) {
    const { t } = useTranslation();
    const getInitials = useInitials();
    const isOwner = member.role === 'owner';

    return (
        <li
            data-test="member-row"
            className="flex items-center justify-between rounded-lg border p-4"
        >
            <div className="flex items-center gap-4">
                <Avatar className="size-10">
                    {member.avatar ? (
                        <AvatarImage src={member.avatar} alt="" />
                    ) : null}
                    <AvatarFallback>{getInitials(member.name)}</AvatarFallback>
                </Avatar>
                <div>
                    <div className="font-medium">{member.name}</div>
                    <div className="text-sm text-muted-foreground">
                        {member.email}
                    </div>
                </div>
            </div>

            <div className="flex items-center gap-2">
                {!isOwner && canUpdateMember ? (
                    <MemberRoleMenu
                        team={team}
                        member={member}
                        availableRoles={availableRoles}
                    />
                ) : (
                    <Badge variant="secondary">
                        {roleLabel(t, member.role, member.role_label)}
                    </Badge>
                )}

                {!isOwner && canRemoveMember ? (
                    <IconButton
                        icon={X}
                        label={t('Remove :name', { name: member.name })}
                        data-test="member-remove-button"
                        onClick={() => onRemove(member)}
                    />
                ) : null}
            </div>
        </li>
    );
}

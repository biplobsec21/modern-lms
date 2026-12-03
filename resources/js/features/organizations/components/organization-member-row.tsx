import { X } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { MemberRoleMenu } from '@/features/organizations/components/member-role-menu';
import { roleLabel } from '@/lib/role-label';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';
import type {
    OrganizationMember,
    OrganizationSummary,
    RoleOption,
} from '@/types';

type OrganizationMemberRowProps = {
    organization: OrganizationSummary;
    member: OrganizationMember;
    availableRoles: RoleOption[];
    canUpdateMember: boolean;
    canRemoveMember: boolean;
    onRemove: (member: OrganizationMember) => void;
};

/** One member: initials, name, email, role (editable) and remove action. */
export function OrganizationMemberRow({
    organization,
    member,
    availableRoles,
    canUpdateMember,
    canRemoveMember,
    onRemove,
}: OrganizationMemberRowProps) {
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
                    <AvatarFallback>{getInitials(member.name)}</AvatarFallback>
                </Avatar>
                <div>
                    <div className="font-medium">{member.name}</div>
                    {member.email ? (
                        <div className="text-sm text-muted-foreground">
                            {member.email}
                        </div>
                    ) : null}
                </div>
            </div>

            <div className="flex items-center gap-2">
                {!isOwner && canUpdateMember ? (
                    <MemberRoleMenu
                        organization={organization}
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

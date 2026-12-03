import { X } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { RoleBadges } from '@/components/data/role-badges';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';
import type { OrganizationMember } from '@/types';

type OrganizationMemberRowProps = {
    member: OrganizationMember;
    onRemove: (member: OrganizationMember) => void;
};

/**
 * One member: initials, name, email, roles and the remove action when the
 * server allows it. Roles are granted and revoked on the user's page.
 */
export function OrganizationMemberRow({
    member,
    onRemove,
}: OrganizationMemberRowProps) {
    const { t } = useTranslation();
    const getInitials = useInitials();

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
                <RoleBadges roles={member.roles} />

                {member.canRemove ? (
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

import { UserCheck, UserX, X } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { RoleBadges } from '@/components/data/role-badges';
import { StatusBadge } from '@/components/data/status-badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';
import type { OrganizationMember } from '@/types';

type OrganizationMemberRowProps = {
    member: OrganizationMember;
    onSuspend: (member: OrganizationMember) => void;
    onReinstate: (member: OrganizationMember) => void;
    onRemove: (member: OrganizationMember) => void;
};

/**
 * One member: initials, name, email, status, roles and the suspend,
 * reinstate and remove actions the server allows for this member. Roles are
 * granted and revoked on the user's page.
 */
export function OrganizationMemberRow({
    member,
    onSuspend,
    onReinstate,
    onRemove,
}: OrganizationMemberRowProps) {
    const { t } = useTranslation();
    const getInitials = useInitials();
    const suspended = member.status === 'suspended';

    return (
        <li
            data-test="member-row"
            data-status={member.status}
            className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
        >
            <div className="flex min-w-0 items-center gap-3">
                <Avatar className="size-9">
                    <AvatarFallback>{getInitials(member.name)}</AvatarFallback>
                </Avatar>
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-medium">{member.name}</span>
                        {suspended ? (
                            <StatusBadge tone="danger">
                                {t('Suspended')}
                            </StatusBadge>
                        ) : (
                            <StatusBadge tone="success">
                                {t('Active')}
                            </StatusBadge>
                        )}
                    </div>
                    {member.email ? (
                        <div className="text-sm text-muted-foreground">
                            {member.email}
                        </div>
                    ) : null}
                </div>
            </div>

            <div className="flex items-center gap-2">
                <RoleBadges roles={member.roles} />

                <div className="flex items-center gap-1">
                    {member.canSuspend ? (
                        <IconButton
                            icon={UserX}
                            label={t('Suspend :name', { name: member.name })}
                            data-test="member-suspend-button"
                            onClick={() => onSuspend(member)}
                        />
                    ) : null}

                    {member.canReinstate ? (
                        <IconButton
                            icon={UserCheck}
                            label={t('Reinstate :name', { name: member.name })}
                            data-test="member-reinstate-button"
                            onClick={() => onReinstate(member)}
                        />
                    ) : null}

                    {member.canRemove ? (
                        <IconButton
                            icon={X}
                            label={t('Remove :name', { name: member.name })}
                            data-test="member-remove-button"
                            onClick={() => onRemove(member)}
                        />
                    ) : null}
                </div>
            </div>
        </li>
    );
}

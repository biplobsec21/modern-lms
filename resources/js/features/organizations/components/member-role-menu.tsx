import { router } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { roleLabel } from '@/lib/role-label';
import { useTranslation } from '@/hooks/use-translation';
import { update as updateMember } from '@/routes/organization/members';
import type {
    OrganizationMember,
    OrganizationSummary,
    RoleOption,
} from '@/types';

type MemberRoleMenuProps = {
    organization: OrganizationSummary;
    member: OrganizationMember;
    availableRoles: RoleOption[];
};

/** Shows a member's role and changes it on selection. */
export function MemberRoleMenu({
    organization,
    member,
    availableRoles,
}: MemberRoleMenuProps) {
    const { t } = useTranslation();
    const currentRole = roleLabel(t, member.role, member.role_label);

    const updateMemberRole = (role: RoleOption['value']) => {
        router.visit(updateMember([organization.slug, member.publicId]), {
            data: { role },
            preserveScroll: true,
        });
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="outline"
                    size="sm"
                    data-test="member-role-trigger"
                    aria-label={t(':role: change role for :name', {
                        role: currentRole,
                        name: member.name,
                    })}
                >
                    {currentRole}
                    <ChevronDown
                        aria-hidden="true"
                        className="ms-2 size-4 opacity-50"
                    />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent>
                {availableRoles.map((role) => (
                    <DropdownMenuItem
                        key={role.value}
                        data-test="member-role-option"
                        onSelect={() => updateMemberRole(role.value)}
                    >
                        {roleLabel(t, role.value, role.label)}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import type { RoleOption } from '@/types/roles';

export type RoleBadgesProps = {
    roles: Pick<RoleOption, 'id' | 'name'>[];
};

/** The roles someone holds as small badges, or "No roles". */
export function RoleBadges({ roles }: RoleBadgesProps) {
    const { t } = useTranslation();

    if (roles.length === 0) {
        return (
            <span className="text-xs text-muted-foreground">
                {t('No roles')}
            </span>
        );
    }

    return (
        <span className="inline-flex flex-wrap gap-1">
            {roles.map((role) => (
                <Badge key={role.id} variant="secondary">
                    {role.name}
                </Badge>
            ))}
        </span>
    );
}

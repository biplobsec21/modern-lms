import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';

export type RoleKindBadgeProps = {
    system: boolean;
};

/** "System" for a fixed template, "Custom" for the organization's own role. */
export function RoleKindBadge({ system }: RoleKindBadgeProps) {
    const { t } = useTranslation();

    return (
        <Badge variant={system ? 'secondary' : 'outline'}>
            {system ? t('System') : t('Custom')}
        </Badge>
    );
}

import { StatusBadge } from '@/components/data/status-badge';
import { useTranslation } from '@/hooks/use-translation';

export type FeatureStateBadgeProps = {
    enabled: boolean;
};

/** "On" or "Off", as a dot and a word. */
export function FeatureStateBadge({ enabled }: FeatureStateBadgeProps) {
    const { t } = useTranslation();

    return (
        <StatusBadge tone={enabled ? 'success' : 'neutral'}>
            {enabled ? t('On') : t('Off')}
        </StatusBadge>
    );
}

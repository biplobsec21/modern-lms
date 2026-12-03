import { StatusBadge } from '@/components/data/status-badge';
import type { StatusTone } from '@/components/data/status-badge';
import type { OrganizationStatus } from '@/features/organizations/types';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';

const tones: Record<OrganizationStatus, StatusTone> = {
    active: 'success',
    suspended: 'warning',
    archived: 'neutral',
};

const labels: Record<OrganizationStatus, TranslationKey> = {
    active: 'Active',
    suspended: 'Suspended',
    archived: 'Archived',
};

export type OrganizationStatusBadgeProps = {
    status: OrganizationStatus;
};

/** The organization's status as a dot and a word. Operators change it. */
export function OrganizationStatusBadge({
    status,
}: OrganizationStatusBadgeProps) {
    const { t } = useTranslation();

    return <StatusBadge tone={tones[status]}>{t(labels[status])}</StatusBadge>;
}

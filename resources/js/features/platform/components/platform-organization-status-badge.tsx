import { StatusBadge } from '@/components/data/status-badge';
import type { StatusTone } from '@/components/data/status-badge';
import type { PlatformOrganization } from '@/features/platform/types';

const tones: Record<PlatformOrganization['status'], StatusTone> = {
    active: 'success',
    suspended: 'warning',
    archived: 'neutral',
};

export type PlatformOrganizationStatusBadgeProps = {
    organization: Pick<PlatformOrganization, 'status' | 'statusLabel'>;
};

/** The organization's status as a dot and the server's translated word. */
export function PlatformOrganizationStatusBadge({
    organization,
}: PlatformOrganizationStatusBadgeProps) {
    return (
        <StatusBadge tone={tones[organization.status]} variant="plain">
            {organization.statusLabel}
        </StatusBadge>
    );
}

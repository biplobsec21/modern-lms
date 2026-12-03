import { StatusBadge } from '@/components/data/status-badge';
import type { StatusTone } from '@/components/data/status-badge';
import type { SupportGrantState } from '@/features/support/types';

const tones: Record<SupportGrantState, StatusTone> = {
    pending: 'info',
    active: 'warning',
    lapsed: 'neutral',
    expired: 'neutral',
    denied: 'danger',
    cancelled: 'neutral',
    ended: 'neutral',
};

export type SupportGrantStateBadgeProps = {
    grant: { state: SupportGrantState; stateLabel: string };
};

/**
 * A grant's state as a dot and the server's translated word. Active access
 * uses the warning tone: someone outside the organization can see it.
 */
export function SupportGrantStateBadge({ grant }: SupportGrantStateBadgeProps) {
    return (
        <StatusBadge tone={tones[grant.state]}>{grant.stateLabel}</StatusBadge>
    );
}

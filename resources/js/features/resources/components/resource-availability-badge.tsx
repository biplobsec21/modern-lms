import { StatusBadge } from '@/components/data/status-badge';
import type { StatusTone } from '@/components/data/status-badge';
import type { ResourceAvailability } from '@/features/resources/types';

const TONES: Record<ResourceAvailability, StatusTone> = {
    available: 'success',
    checking: 'info',
    refused: 'danger',
    archived: 'neutral',
};

export type ResourceAvailabilityBadgeProps = {
    availability: ResourceAvailability;
    /** The translated word. Always shown: never colour alone. */
    label: string;
    /** `soft` is a tinted pill; `plain` is for table cells. */
    variant?: 'soft' | 'plain';
};

/**
 * Whether a resource can be used now (RES-04): available, being checked,
 * refused or archived.
 */
export function ResourceAvailabilityBadge({
    availability,
    label,
    variant = 'soft',
}: ResourceAvailabilityBadgeProps) {
    return (
        <span
            className="inline-flex"
            data-test="resource-availability"
            data-availability={availability}
        >
            <StatusBadge tone={TONES[availability]} variant={variant}>
                {label}
            </StatusBadge>
        </span>
    );
}

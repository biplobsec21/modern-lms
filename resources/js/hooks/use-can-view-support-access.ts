import { usePage } from '@inertiajs/react';
import { usePermission } from '@/hooks/use-permission';

/**
 * Whether to show the organization's "Support access" link (PRV-16): owners
 * and holders of "View audit history" see it, but not platform staff looking
 * in under a support grant. Hides the link only; the server authorizes the
 * page again.
 */
export function useCanViewSupportAccess(): boolean {
    const { currentOrganization, supportVisit } = usePage().props;
    const canViewAudit = usePermission('audit:view');

    if (!currentOrganization || supportVisit) {
        return false;
    }

    const isOwner = currentOrganization.roles.some(
        (role) => role.system && role.name === 'owner',
    );

    return isOwner || canViewAudit;
}

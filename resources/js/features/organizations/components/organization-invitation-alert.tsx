import { InfoIcon } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';
import type { OrganizationInvitationContext } from '@/types';

type OrganizationInvitationAlertProps = {
    invitation: OrganizationInvitationContext;
};

/**
 * Tells a signed-out visitor that logging in joins them to the organization.
 * Logging in is the only way: there is no public sign-up.
 */
export function OrganizationInvitationAlert({
    invitation,
}: OrganizationInvitationAlertProps) {
    const { t } = useTranslation();

    return (
        <Alert
            data-test="organization-invitation-alert"
            className="border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-900/50 dark:bg-blue-950/50 dark:text-blue-100 [&>svg]:text-blue-600 dark:[&>svg]:text-blue-400"
        >
            <InfoIcon aria-hidden="true" />
            <AlertDescription className="text-blue-900 dark:text-blue-100">
                {t('Log in to join :organization.', {
                    organization: invitation.organizationName,
                })}
            </AlertDescription>
        </Alert>
    );
}

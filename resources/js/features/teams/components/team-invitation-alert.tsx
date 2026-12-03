import { InfoIcon } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { useTranslation } from '@/hooks/use-translation';
import type { TeamInvitationContext } from '@/types';

type TeamInvitationAlertProps = {
    invitation: TeamInvitationContext;
    /**
     * What the user must do to join. Only "Log in" exists: there is no public
     * sign-up.
     */
    action?: 'Log in';
};

/** Tells a signed-out visitor that logging in joins them to the team. */
export function TeamInvitationAlert({ invitation }: TeamInvitationAlertProps) {
    const { t } = useTranslation();

    return (
        <Alert
            data-test="team-invitation-alert"
            className="border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-900/50 dark:bg-blue-950/50 dark:text-blue-100 [&>svg]:text-blue-600 dark:[&>svg]:text-blue-400"
        >
            <InfoIcon aria-hidden="true" />
            <AlertDescription className="text-blue-900 dark:text-blue-100">
                {t('Log in to join the ":team" team.', {
                    team: invitation.teamName,
                })}
            </AlertDescription>
        </Alert>
    );
}

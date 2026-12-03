import { router } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import { InputError } from '@/components/form/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { store as storeInvitation } from '@/routes/organization/invitations';

export type InviteExistingAccountProps = {
    /** E.164 number from the `existingAccount` flash. */
    mobile: string;
    /** Public id of the role chosen in the create-user form. */
    role: string | undefined;
};

/**
 * Offered on the create-user form when the number already has an account:
 * invites that account with the chosen role instead (design decision 9).
 * The invitation route checks everything again and redirects to the
 * organization settings page with a toast. Its errors are shown here, since
 * they do not belong to the create-user form's own submit.
 */
export function InviteExistingAccount({
    mobile,
    role,
}: InviteExistingAccountProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | undefined>(undefined);

    const invite = () => {
        if (!role) {
            return;
        }

        router.visit(storeInvitation(organization), {
            data: { mobile, role },
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                setError(undefined);
                setProcessing(true);
            },
            onError: (errors) =>
                setError(
                    errors.mobile ?? errors.role ?? Object.values(errors)[0],
                ),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <div
            data-test="existing-account-invite"
            className="grid gap-2 rounded-md border bg-muted/40 p-3 text-sm"
        >
            <p>
                {t(
                    'An account with this number already exists. You can invite it to this organization with the chosen role.',
                )}
            </p>
            <div className="flex flex-wrap items-center gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={!role || processing}
                    aria-busy={processing || undefined}
                    onClick={invite}
                    data-test="existing-account-invite-button"
                >
                    {processing ? <Spinner /> : <UserPlus aria-hidden="true" />}
                    {t('Invite to this organization instead')}
                </Button>
                {!role ? (
                    <span className="text-xs text-muted-foreground">
                        {t('Choose a role first.')}
                    </span>
                ) : null}
            </div>
            <InputError message={error} />
        </div>
    );
}

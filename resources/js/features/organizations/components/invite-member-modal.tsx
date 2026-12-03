import { Form } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { RoleSelect } from '@/components/form/role-select';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { store as storeInvitation } from '@/routes/organization/invitations';
import type { OrganizationSummary, RoleOption } from '@/types';

type InviteMemberModalProps = {
    organization: OrganizationSummary;
    availableRoles: RoleOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Invites someone to the organization by email address, offering one of the
 * roles the signed-in user may grant. The form is re-mounted each time the
 * dialog opens, so it starts empty again.
 */
export function InviteMemberModal({
    organization,
    availableRoles,
    open,
    onOpenChange,
}: InviteMemberModalProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <Form
                    key={String(open)}
                    {...storeInvitation.form(organization.slug)}
                    className="space-y-6"
                    onSuccess={() => onOpenChange(false)}
                    onError={focusFirstError}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>
                                    {t('Invite a member')}
                                </DialogTitle>
                                <DialogDescription>
                                    {t(
                                        'Send an invitation to join this organization.',
                                    )}
                                </DialogDescription>
                            </DialogHeader>

                            <div className="grid gap-4">
                                <Field
                                    name="email"
                                    label={t('Email address')}
                                    error={errors.email}
                                >
                                    <Input
                                        type="email"
                                        autoComplete="off"
                                        data-test="invite-email"
                                        required
                                    />
                                </Field>

                                <Field
                                    id="role"
                                    label={t('Role')}
                                    error={errors.role}
                                >
                                    <RoleSelect
                                        roles={availableRoles}
                                        defaultValue={
                                            availableRoles.length === 1
                                                ? availableRoles[0].id
                                                : undefined
                                        }
                                        dataTest="invite-role"
                                    />
                                </Field>
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary">
                                        {t('Cancel')}
                                    </Button>
                                </DialogClose>

                                <SubmitButton
                                    data-test="invite-submit"
                                    processing={processing}
                                >
                                    {t('Send invitation')}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

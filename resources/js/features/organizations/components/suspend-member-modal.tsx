import { Form } from '@inertiajs/react';
import { Field } from '@/components/form/field';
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
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { suspend as suspendMember } from '@/routes/organization/members';
import type { OrganizationMember, OrganizationSummary } from '@/types';

type SuspendMemberModalProps = {
    organization: OrganizationSummary;
    member: OrganizationMember | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Confirms suspending a member, with an optional reason that the server
 * keeps in the audit log. A suspended member keeps their roles and records
 * and can be reinstated. The form is re-mounted each time the dialog opens.
 */
export function SuspendMemberModal({
    organization,
    member,
    open,
    onOpenChange,
}: SuspendMemberModalProps) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                {member ? (
                    <Form
                        key={`${member.publicId}-${String(open)}`}
                        {...suspendMember.form([
                            organization.slug,
                            member.publicId,
                        ])}
                        options={{ preserveScroll: true }}
                        className="space-y-6"
                        onSuccess={() => onOpenChange(false)}
                        onError={focusFirstError}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>
                                        {t('Suspend member')}
                                    </DialogTitle>
                                    <DialogDescription>
                                        {t(
                                            ':name will lose access to this organization until reinstated. Their roles and records are kept.',
                                            { name: member.name },
                                        )}
                                    </DialogDescription>
                                </DialogHeader>

                                <Field
                                    name="reason"
                                    label={t('Reason (optional)')}
                                    error={errors.reason}
                                    hint={t(
                                        'Saved in the audit log. Up to 500 characters.',
                                    )}
                                >
                                    <Textarea
                                        maxLength={500}
                                        rows={3}
                                        data-test="suspend-member-reason"
                                    />
                                </Field>

                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button variant="secondary">
                                            {t('Cancel')}
                                        </Button>
                                    </DialogClose>

                                    <SubmitButton
                                        variant="destructive"
                                        data-test="suspend-member-confirm"
                                        processing={processing}
                                    >
                                        {t('Suspend member')}
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                ) : null}
            </DialogContent>
        </Dialog>
    );
}

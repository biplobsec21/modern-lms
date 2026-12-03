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
import type { OrganizationSupportGrant } from '@/features/support/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { deny } from '@/routes/organization/support-access';

type DenySupportGrantModalProps = {
    grant: OrganizationSupportGrant | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Turns down a support request with an optional note the requester sees
 * (PRV-16). The form is re-mounted each time the dialog opens.
 */
export function DenySupportGrantModal({
    grant,
    open,
    onOpenChange,
}: DenySupportGrantModalProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                {grant ? (
                    <Form
                        key={`${grant.publicId}-${String(open)}`}
                        {...deny.form([organization, grant.publicId])}
                        options={{ preserveScroll: true }}
                        className="space-y-6"
                        onSuccess={() => onOpenChange(false)}
                        onError={focusFirstError}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>
                                        {t('Deny support access')}
                                    </DialogTitle>
                                    <DialogDescription>
                                        {t(
                                            ':requester will not get access. They can send a new request.',
                                            { requester: grant.requester },
                                        )}
                                    </DialogDescription>
                                </DialogHeader>

                                <Field
                                    name="note"
                                    label={t('Note (optional)')}
                                    error={errors.note}
                                    hint={t(
                                        'The requester sees this. Up to 500 characters.',
                                    )}
                                >
                                    <Textarea
                                        maxLength={500}
                                        rows={3}
                                        data-test="deny-support-grant-note"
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
                                        data-test="deny-support-grant-confirm"
                                        processing={processing}
                                    >
                                        {t('Deny')}
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                ) : (
                    <DialogHeader>
                        <DialogTitle>{t('Deny support access')}</DialogTitle>
                    </DialogHeader>
                )}
            </DialogContent>
        </Dialog>
    );
}

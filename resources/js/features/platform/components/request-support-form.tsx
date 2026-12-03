import { Form } from '@inertiajs/react';
import { Field } from '@/components/form/field';
import { InputError } from '@/components/form/input-error';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import {
    DialogClose,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
    DEFAULT_SUPPORT_HOURS,
    MAX_SUPPORT_HOURS,
    MIN_SUPPORT_HOURS,
    MIN_SUPPORT_REASON_LENGTH,
} from '@/features/platform/lib/support-hours';
import type { PlatformOrganization } from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { store as storeSupport } from '@/routes/platform/support';

export type RequestSupportFormProps = {
    organization: PlatformOrganization;
    onDone: () => void;
};

/**
 * Reason and duration of a support access request. Nothing inside the
 * organization is visible until one of its owners approves.
 */
export function RequestSupportForm({
    organization,
    onDone,
}: RequestSupportFormProps) {
    const { t } = useTranslation();

    return (
        <Form
            {...storeSupport.form()}
            className="space-y-6"
            onSuccess={onDone}
            onError={focusFirstError}
        >
            {({ errors, processing }) => (
                <>
                    <DialogHeader>
                        <DialogTitle>{t('Request support access')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                'The owners of :organization are asked to approve read-only access. Every page you open is recorded in their audit history.',
                                { organization: organization.name },
                            )}
                        </DialogDescription>
                    </DialogHeader>

                    <input
                        type="hidden"
                        name="organization"
                        value={organization.publicId}
                    />

                    <div className="grid gap-4">
                        <InputError
                            message={errors.organization}
                            data-test="request-support-organization-error"
                        />

                        <Field
                            name="reason"
                            label={t('Reason')}
                            error={errors.reason}
                            hint={t(
                                'The owners see this. At least :count characters.',
                                { count: MIN_SUPPORT_REASON_LENGTH },
                            )}
                        >
                            <Textarea
                                required
                                minLength={MIN_SUPPORT_REASON_LENGTH}
                                maxLength={1000}
                                rows={3}
                                data-test="request-support-reason"
                            />
                        </Field>

                        <Field
                            name="hours"
                            label={t('Hours of access')}
                            error={errors.hours}
                            hint={t(
                                'From :min to :max hours, counted from approval.',
                                {
                                    min: MIN_SUPPORT_HOURS,
                                    max: MAX_SUPPORT_HOURS,
                                },
                            )}
                            className="sm:max-w-40"
                        >
                            <Input
                                type="number"
                                required
                                inputMode="numeric"
                                min={MIN_SUPPORT_HOURS}
                                max={MAX_SUPPORT_HOURS}
                                step={1}
                                defaultValue={DEFAULT_SUPPORT_HOURS}
                                data-test="request-support-hours"
                            />
                        </Field>
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">{t('Cancel')}</Button>
                        </DialogClose>

                        <SubmitButton
                            data-test="request-support-confirm"
                            processing={processing}
                        >
                            {t('Send request')}
                        </SubmitButton>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

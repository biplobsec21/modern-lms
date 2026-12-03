import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import {
    DialogClose,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import {
    allowedStatusTargets,
    statusNeedsReason,
} from '@/features/platform/lib/status-transitions';
import type {
    PlatformOrganization,
    PlatformOrganizationStatus,
    PlatformStatusOption,
} from '@/features/platform/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { update as updateStatus } from '@/routes/platform/organizations/status';

export type ChangeOrganizationStatusFormProps = {
    organization: PlatformOrganization;
    statuses: PlatformStatusOption[];
    onDone: () => void;
};

/**
 * The status change itself: the allowed new statuses and, for suspending or
 * archiving, the required reason. Rendered inside the dialog.
 */
export function ChangeOrganizationStatusForm({
    organization,
    statuses,
    onDone,
}: ChangeOrganizationStatusFormProps) {
    const { t } = useTranslation();
    const targets = allowedStatusTargets(organization.status);
    const [target, setTarget] = useState<PlatformOrganizationStatus>(
        targets[0],
    );
    const needsReason = statusNeedsReason(target);
    const labelOf = (value: PlatformOrganizationStatus) =>
        statuses.find((status) => status.value === value)?.label ?? value;

    return (
        <Form
            {...updateStatus.form(organization.publicId)}
            options={{ preserveScroll: true }}
            transform={(data) =>
                needsReason ? data : { ...data, reason: null }
            }
            className="space-y-6"
            onSuccess={onDone}
            onError={focusFirstError}
        >
            {({ errors, processing }) => (
                <>
                    <DialogHeader>
                        <DialogTitle>{t('Change status')}</DialogTitle>
                        <DialogDescription>
                            {t(':organization is currently :status.', {
                                organization: organization.name,
                                status: organization.statusLabel.toLowerCase(),
                            })}{' '}
                            {target === 'active'
                                ? t(
                                      'Reactivating lets its members sign in and work again.',
                                  )
                                : t(
                                      'Its members cannot use it until it is reactivated, and any support access ends. Records are kept.',
                                  )}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-4">
                        <Field
                            name="status"
                            label={t('New status')}
                            error={errors.status}
                        >
                            <NativeSelect
                                value={target}
                                onChange={(event) =>
                                    setTarget(
                                        event.target
                                            .value as PlatformOrganizationStatus,
                                    )
                                }
                                data-test="organization-status-select"
                            >
                                {targets.map((value) => (
                                    <option key={value} value={value}>
                                        {labelOf(value)}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>

                        {needsReason ? (
                            <Field
                                name="reason"
                                label={t('Reason')}
                                error={errors.reason}
                                hint={t(
                                    'Saved in the audit log. Between 3 and 1000 characters.',
                                )}
                            >
                                <Textarea
                                    required
                                    minLength={3}
                                    maxLength={1000}
                                    rows={3}
                                    data-test="organization-status-reason"
                                />
                            </Field>
                        ) : null}
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">{t('Cancel')}</Button>
                        </DialogClose>

                        <SubmitButton
                            variant={
                                target === 'active' ? 'default' : 'destructive'
                            }
                            data-test="organization-status-confirm"
                            processing={processing}
                        >
                            {target === 'suspended'
                                ? t('Suspend organization')
                                : target === 'archived'
                                  ? t('Archive organization')
                                  : t('Reactivate organization')}
                        </SubmitButton>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

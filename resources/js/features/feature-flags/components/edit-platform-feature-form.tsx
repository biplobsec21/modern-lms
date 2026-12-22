import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DialogClose,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { PlatformFeatureRow } from '@/features/feature-flags/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { update } from '@/routes/platform/features';

export type EditPlatformFeatureFormProps = {
    feature: PlatformFeatureRow;
    onDone: () => void;
};

/**
 * The platform default and lock of one optional module (ORG-11). Rendered
 * inside the dialog. Both values are sent as booleans. The server asks for
 * the password again when it was not confirmed recently, then returns to
 * the features page.
 */
export function EditPlatformFeatureForm({
    feature,
    onDone,
}: EditPlatformFeatureFormProps) {
    const { t } = useTranslation();
    const [enabled, setEnabled] = useState(feature.enabled);
    const [locked, setLocked] = useState(feature.locked);

    return (
        <Form
            {...update.form(feature.key)}
            options={{ preserveScroll: true }}
            transform={() => ({ enabled, locked })}
            className="space-y-6"
            onSuccess={onDone}
            onError={focusFirstError}
        >
            {({ errors, processing }) => (
                <>
                    <DialogHeader>
                        <DialogTitle>
                            {t('Edit :feature', { feature: feature.label })}
                        </DialogTitle>
                        <DialogDescription>{feature.summary}</DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-4">
                        <Field
                            name="enabled"
                            label={t('Platform default')}
                            error={errors.enabled}
                        >
                            <NativeSelect
                                value={enabled ? 'on' : 'off'}
                                onChange={(event) =>
                                    setEnabled(event.target.value === 'on')
                                }
                                data-test="platform-feature-enabled"
                            >
                                <option value="on">{t('On')}</option>
                                <option value="off">{t('Off')}</option>
                            </NativeSelect>
                        </Field>

                        {/* The checkbox sits before its label; the hint and
                            error line up under the label. */}
                        <Field
                            name="locked"
                            label={t('Locked')}
                            error={errors.locked}
                            hint={t(
                                'Organizations cannot change a locked feature.',
                            )}
                            className="grid-cols-[auto_1fr] items-center gap-x-2 [&>[data-slot=checkbox]]:order-first [&>p]:col-start-2"
                        >
                            <Checkbox
                                checked={locked}
                                onCheckedChange={(checked) =>
                                    setLocked(checked === true)
                                }
                                data-test="platform-feature-locked"
                            />
                        </Field>

                        <p
                            role="status"
                            className="text-xs text-muted-foreground"
                            data-test="platform-feature-reach"
                        >
                            {locked
                                ? t(
                                      'Applies to every organization, whatever it chose.',
                                  )
                                : t(
                                      'Applies to every organization that has not chosen for itself.',
                                  )}
                        </p>
                    </div>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">{t('Cancel')}</Button>
                        </DialogClose>

                        <SubmitButton
                            data-test="platform-feature-save"
                            processing={processing}
                        >
                            {t('Save')}
                        </SubmitButton>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

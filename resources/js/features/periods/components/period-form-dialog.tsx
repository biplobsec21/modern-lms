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
import { Input } from '@/components/ui/input';
import type { AcademicPeriod } from '@/features/periods/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { store, update } from '@/routes/organization/periods';

export type PeriodFormDialogProps = {
    /** The period to edit, or null to create a new one. */
    period: AcademicPeriod | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * Creates or edits a period: its name and its start, end and grade close
 * dates. The server checks the date order and that the name is unused. The
 * form is re-mounted each time the dialog opens, so it starts fresh.
 */
export function PeriodFormDialog({
    period,
    open,
    onOpenChange,
}: PeriodFormDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const action = period
        ? update.form([organization, period.id])
        : store.form(organization);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <Form
                    key={`${String(open)}-${period?.id ?? 'new'}`}
                    {...action}
                    className="space-y-6"
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    onError={focusFirstError}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>
                                    {period
                                        ? t('Edit period')
                                        : t('New period')}
                                </DialogTitle>
                                <DialogDescription>
                                    {t(
                                        'Grades can be entered until the grade close date.',
                                    )}
                                </DialogDescription>
                            </DialogHeader>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    name="name"
                                    label={t('Name')}
                                    error={errors.name}
                                    hint={t('For example, 2027 Intake 1.')}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        data-test="period-name"
                                        defaultValue={period?.name ?? ''}
                                        maxLength={120}
                                        required
                                        autoFocus
                                    />
                                </Field>

                                <Field
                                    name="starts_on"
                                    label={t('Starts on')}
                                    error={errors.starts_on}
                                >
                                    <Input
                                        type="date"
                                        data-test="period-starts-on"
                                        defaultValue={period?.startsOn ?? ''}
                                        required
                                    />
                                </Field>

                                <Field
                                    name="ends_on"
                                    label={t('Ends on')}
                                    error={errors.ends_on}
                                >
                                    <Input
                                        type="date"
                                        data-test="period-ends-on"
                                        defaultValue={period?.endsOn ?? ''}
                                        required
                                    />
                                </Field>

                                <Field
                                    name="grades_close_on"
                                    label={t('Grades close on')}
                                    error={errors.grades_close_on}
                                    hint={t('On or after the end date.')}
                                >
                                    <Input
                                        type="date"
                                        data-test="period-grades-close-on"
                                        defaultValue={
                                            period?.gradesCloseOn ?? ''
                                        }
                                        required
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
                                    data-test="period-submit"
                                    processing={processing}
                                >
                                    {period ? t('Save') : t('Create period')}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

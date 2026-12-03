import { Form } from '@inertiajs/react';
import { useState } from 'react';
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
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { destroy } from '@/routes/teams';
import type { Team } from '@/types';

type DeleteTeamModalProps = {
    team: Team;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/** Confirms deleting a team by typing its exact name. */
export function DeleteTeamModal({
    team,
    open,
    onOpenChange,
}: DeleteTeamModalProps) {
    const { t } = useTranslation();
    const [confirmationName, setConfirmationName] = useState('');

    const canDeleteTeam = confirmationName === team.name;

    const handleOpenChange = (nextOpen: boolean) => {
        onOpenChange(nextOpen);

        if (!nextOpen) {
            setConfirmationName('');
        }
    };

    return (
        <Dialog open={open} onOpenChange={handleOpenChange}>
            <DialogContent>
                <Form
                    key={String(open)}
                    {...destroy.form(team.slug)}
                    className="space-y-6"
                    onSuccess={() => handleOpenChange(false)}
                    onError={focusFirstError}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>{t('Are you sure?')}</DialogTitle>
                                <DialogDescription>
                                    {t(
                                        'This action cannot be undone. This will permanently delete the team ":name".',
                                        { name: team.name },
                                    )}
                                </DialogDescription>
                            </DialogHeader>

                            <Field
                                id="confirmation-name"
                                name="name"
                                label={t('Type ":name" to confirm', {
                                    name: team.name,
                                })}
                                error={errors.name}
                                className="py-4"
                            >
                                <Input
                                    data-test="delete-team-name"
                                    value={confirmationName}
                                    onChange={(event) =>
                                        setConfirmationName(event.target.value)
                                    }
                                    placeholder={t('Enter team name')}
                                    autoComplete="off"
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
                                    data-test="delete-team-confirm"
                                    processing={processing}
                                    disabled={!canDeleteTeam}
                                >
                                    {t('Delete team')}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

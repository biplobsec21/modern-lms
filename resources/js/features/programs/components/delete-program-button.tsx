import { router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { Button } from '@/components/ui/button';
import type { ProgramDetails } from '@/features/programs/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/organization/programs';

export type DeleteProgramButtonProps = {
    program: Pick<ProgramDetails, 'id' | 'title'>;
};

/**
 * "Delete program" with its confirmation. Show it only when the server says
 * the program may be deleted; the server checks again and then goes back to
 * the list.
 */
export function DeleteProgramButton({ program }: DeleteProgramButtonProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const deleteProgram = () => {
        router.visit(destroy([organization, program.id]), {
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => setOpen(false),
        });
    };

    return (
        <>
            <Button
                type="button"
                variant="outline"
                data-test="delete-program"
                onClick={() => setOpen(true)}
            >
                <Trash2 aria-hidden="true" />
                {t('Delete program')}
            </Button>

            <ConfirmDialog
                open={open}
                onOpenChange={setOpen}
                title={t('Delete program')}
                description={t('Delete the program :title? Its courses stay.', {
                    title: program.title,
                })}
                cancelLabel={t('Keep program')}
                confirmLabel={t('Delete program')}
                confirmTestId="delete-program-confirm"
                processing={processing}
                onConfirm={deleteProgram}
            />
        </>
    );
}

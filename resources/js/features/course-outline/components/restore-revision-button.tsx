import { Form } from '@inertiajs/react';
import { RotateCcw } from 'lucide-react';
import { useRef, useState } from 'react';
import { EditConflictNotice } from '@/components/form/edit-conflict-notice';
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
import type { LessonRevisionSummary } from '@/features/course-outline/types';
import { useLoadedVersion } from '@/hooks/use-loaded-version';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { restore } from '@/routes/organization/courses/lessons/revisions';

export type RestoreRevisionButtonProps = {
    /** The course's public id. */
    courseId: string;
    /** The lesson's public id. */
    lessonId: string;
    revision: Pick<LessonRevisionSummary, 'id' | 'number'>;
    /** The change counter of the lesson as it is now, from the page props. */
    lockVersion: number;
};

/**
 * "Restore this revision" with its confirmation (CRS-15; openspec:
 * lesson-revisions). Show it only when the server says the revision may be
 * restored. Restoring is a save of the lesson, so the form sends the
 * lesson's change counter as this page loaded it: when someone changed the
 * lesson meanwhile the server refuses, and the dialog says so and offers to
 * reload. Otherwise the server goes to the lesson page with a toast, or
 * stays here and says in a toast why not.
 */
export function RestoreRevisionButton({
    courseId,
    lessonId,
    revision,
    lockVersion,
}: RestoreRevisionButtonProps) {
    const { t, locale } = useTranslation();
    const organization = useOrganizationSlug();
    const [open, setOpen] = useState(false);
    const button = useRef<HTMLButtonElement>(null);
    // The counter this page loaded: it does not follow the props a refused
    // restore brings.
    const { version } = useLoadedVersion(lockVersion);
    const number = new Intl.NumberFormat(locale).format(revision.number);

    return (
        <>
            <Button
                ref={button}
                type="button"
                data-test="restore-revision"
                onClick={() => setOpen(true)}
            >
                <RotateCcw aria-hidden="true" />
                {t('Restore this revision')}
            </Button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent
                    data-test="restore-revision-dialog"
                    onCloseAutoFocus={(event) => {
                        // The dialog has no trigger of its own (A11Y-13).
                        if (button.current) {
                            event.preventDefault();
                            button.current.focus();
                        }
                    }}
                >
                    <Form
                        {...restore.form([
                            organization,
                            courseId,
                            lessonId,
                            revision.id,
                        ])}
                        className="space-y-6"
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        onError={focusFirstError}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogHeader>
                                    <DialogTitle>
                                        {t('Restore this revision')}
                                    </DialogTitle>
                                    <DialogDescription>
                                        {t(
                                            'Restore revision :number? The lesson gets this content as a new revision. Nothing is deleted.',
                                            { number },
                                        )}
                                    </DialogDescription>
                                </DialogHeader>

                                <input
                                    type="hidden"
                                    name="lock_version"
                                    value={version}
                                />

                                {errors.lock_version ? (
                                    <EditConflictNotice
                                        message={errors.lock_version}
                                        processing={processing}
                                        compact
                                    />
                                ) : null}

                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button variant="secondary">
                                            {t('Cancel')}
                                        </Button>
                                    </DialogClose>

                                    <SubmitButton
                                        processing={processing}
                                        // Refused once, it would be refused
                                        // again until the page is reloaded.
                                        disabled={Boolean(errors.lock_version)}
                                        data-test="restore-revision-confirm"
                                    >
                                        {t('Restore')}
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

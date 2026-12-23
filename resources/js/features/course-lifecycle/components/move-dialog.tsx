import { Form } from '@inertiajs/react';
import { useRef } from 'react';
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
import {
    PUBLICATION_BLOCKERS_ID,
    PublicationReport,
} from '@/features/course-lifecycle/components/publication-report';
import {
    COURSE_MOVES,
    MOVE_NOTE_MAX_LENGTH,
} from '@/features/course-lifecycle/lib/course-moves';
import type {
    CourseMoveName,
    PublicationReportData,
} from '@/features/course-lifecycle/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';

export type MoveDialogProps = {
    course: { id: string; title: string };
    /** The move this dialog is for. Its texts come from `COURSE_MOVES`. */
    move: CourseMoveName;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /**
     * The control that opened the dialog. The dialog has no trigger of its
     * own, so focus is sent back there when it closes (A11Y-13).
     */
    returnFocusTo?: () => HTMLElement | null;
    /**
     * The publication report, for the moves that show it. Undefined until
     * the server has answered; null when this viewer gets none.
     */
    publication?: PublicationReportData | null;
    publicationLoading?: boolean;
    /** The server said the course is not ready: ask for the report again. */
    onNotReady?: () => void;
};

/**
 * The one dialog behind every step in the life of a course (CRS-08): what
 * the step does, its note or reason when it takes one, and for publishing
 * and submitting the publication report, which switches the step off while
 * something must be fixed first. The form is re-mounted each time the
 * dialog opens. The server decides again whether the step is allowed and
 * answers with a toast and the fresh course page.
 */
export function MoveDialog({
    course,
    move,
    open,
    onOpenChange,
    returnFocusTo,
    publication,
    publicationLoading = false,
    onNotReady,
}: MoveDialogProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const config = COURSE_MOVES[move];
    const blocked =
        config.report &&
        !publicationLoading &&
        publication !== null &&
        publication !== undefined &&
        !publication.ready;
    const waiting = config.report && publicationLoading;
    // Set when the server refuses because the course is not ready. The
    // report is asked for again once that request has finished, so the new
    // one does not interrupt it.
    const notReady = useRef(false);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                data-test="move-dialog"
                data-move={move}
                onCloseAutoFocus={(event) => {
                    const opener = returnFocusTo?.();

                    if (opener) {
                        event.preventDefault();
                        opener.focus();
                    }
                }}
            >
                <Form
                    key={`${move}-${String(open)}`}
                    {...config.form([organization, course.id])}
                    className="space-y-6"
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    onError={(errors) => {
                        focusFirstError(errors);
                        notReady.current = Boolean(errors.course);
                    }}
                    onFinish={() => {
                        if (notReady.current) {
                            notReady.current = false;
                            onNotReady?.();
                        }
                    }}
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogHeader>
                                <DialogTitle>{t(config.title)}</DialogTitle>
                                <DialogDescription>
                                    {t(config.description, {
                                        title: course.title,
                                    })}
                                </DialogDescription>
                            </DialogHeader>

                            {errors.course ? (
                                <p
                                    role="alert"
                                    tabIndex={-1}
                                    data-field-name="course"
                                    data-test="move-error"
                                    className="text-sm text-danger"
                                >
                                    {errors.course}
                                </p>
                            ) : null}

                            {config.report ? (
                                <PublicationReport
                                    report={publication}
                                    loading={publicationLoading}
                                />
                            ) : null}

                            {config.note ? (
                                <Field
                                    id="move-note"
                                    name="note"
                                    label={t(config.note.label)}
                                    error={errors.note}
                                    hint={t(config.note.hint)}
                                >
                                    <Textarea
                                        rows={3}
                                        maxLength={MOVE_NOTE_MAX_LENGTH}
                                        aria-required={
                                            config.note.required || undefined
                                        }
                                        data-test="move-note"
                                    />
                                </Field>
                            ) : null}

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary">
                                        {t('Cancel')}
                                    </Button>
                                </DialogClose>

                                <SubmitButton
                                    variant={
                                        config.destructive
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    processing={processing}
                                    disabled={blocked || waiting}
                                    aria-describedby={
                                        blocked
                                            ? PUBLICATION_BLOCKERS_ID
                                            : undefined
                                    }
                                    data-test="move-confirm"
                                >
                                    {t(config.action)}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

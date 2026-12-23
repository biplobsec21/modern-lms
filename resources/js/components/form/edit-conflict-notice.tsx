import { router } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { MouseEvent } from 'react';
import { flushSync } from 'react-dom';
import { toast } from 'sonner';
import { focusMainContent } from '@/components/a11y/main-content';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { EditConflictChoice } from '@/components/form/edit-conflict-choice';
import { Button } from '@/components/ui/button';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { LastChange } from '@/types/edit-lock';

/** What the person may choose when the record really changed. */
export type EditConflictChoices = {
    /** The counter the form sends: `useLoadedVersion().version`. */
    loaded: number;
    /** The record's counter in the page props now. */
    latest: number;
    /** The page that shows the latest saved state. Opens in a new tab. */
    latestHref: string;
    /** What becomes of the other person's change when it is saved over. */
    saveOverNote: string;
    /** `useLoadedVersion().adopt`. */
    onAdopt: (latest: number) => void;
};

export type EditConflictNoticeProps = {
    /** The server's message, `errors.lock_version`, already translated. */
    message: string;
    /** Who last saved the record and when, from the page props. */
    lastChange?: LastChange | null;
    /**
     * The three choices of a form. Leave out where there is nothing to keep
     * or to save over (restoring a revision): only "Reload" is offered.
     */
    choices?: EditConflictChoices;
    /** Inside a dialog: less padding, the choices under each other. */
    compact?: boolean;
    /** The form is being sent. */
    processing?: boolean;
};

/**
 * Shown at the top of a form whose save was refused because the record was
 * changed since the form was opened (openspec: edit-conflicts; A11Y-13). It
 * says when and, where known, by whom, and offers three things: open the
 * latest in a new tab, load the latest and lose what was entered, or save
 * what was entered over the latest. It is an alert and takes focus when it
 * appears; `focusFirstError` finds it again when a save is refused once
 * more. Use it through `EditLockField`.
 *
 * "Save mine over it" only works against the state this notice describes:
 * it sends the counter the page props hold now, so if the record changed
 * again the server refuses again and the notice shows the new facts.
 *
 * When the counters do not differ, the form itself was out of date (it
 * sent no counter): only "Reload" is offered.
 */
export function EditConflictNotice({
    message,
    lastChange,
    choices,
    compact = false,
    processing = false,
}: EditConflictNoticeProps) {
    const { t } = useTranslation();
    const { dateTime } = useDateFormat();
    const box = useRef<HTMLDivElement>(null);
    const loadButton = useRef<HTMLButtonElement>(null);
    const [confirming, setConfirming] = useState(false);
    const [loading, setLoading] = useState(false);
    // Once the counter is adopted it equals the latest, while the notice
    // still stands until the server has answered.
    const [savingOver, setSavingOver] = useState(false);
    const conflict =
        choices !== undefined &&
        (choices.latest !== choices.loaded || savingOver);

    useEffect(() => {
        box.current?.focus();
    }, []);

    /** A fresh visit to this address: the page starts again from what is saved. */
    const reload = (announce: boolean) => {
        router.visit(window.location.href, {
            replace: true,
            preserveState: false,
            preserveScroll: false,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
            onSuccess: () => {
                if (announce) {
                    toast.success(t('The latest saved state is loaded.'));
                }

                // The control that had focus is gone with the old page.
                window.setTimeout(focusMainContent, 0);
            },
        });
    };

    const saveOver = (event: MouseEvent<HTMLButtonElement>) => {
        const form = event.currentTarget.form;

        if (!choices || !form || !form.reportValidity()) {
            return;
        }

        // The form is read when it is submitted, so the new counter has to
        // be in its hidden field first.
        flushSync(() => {
            setSavingOver(true);
            choices.onAdopt(choices.latest);
        });
        form.requestSubmit();
    };

    return (
        <div
            ref={box}
            role="alert"
            tabIndex={-1}
            data-field-name="lock_version"
            data-test="edit-conflict-notice"
            data-conflict={conflict ? 'true' : 'false'}
            className={cn(
                'grid gap-3 rounded-lg border border-warning/40 bg-warning-soft text-sm text-warning',
                compact ? 'p-3' : 'p-card',
            )}
        >
            <div className="flex items-start gap-2.5">
                <TriangleAlert
                    aria-hidden="true"
                    className="size-4 shrink-0 translate-y-0.5"
                />
                <div className="grid min-w-0 gap-1">
                    <p className="font-semibold">{message}</p>
                    {lastChange ? (
                        <p data-test="conflict-last-change">
                            {lastChange.by === null
                                ? t('It was changed on :date.', {
                                      date: dateTime(lastChange.at),
                                  })
                                : t('It was changed on :date by :name.', {
                                      date: dateTime(lastChange.at),
                                      name: lastChange.by,
                                  })}
                        </p>
                    ) : null}
                    {conflict ? (
                        <p>
                            {t(
                                'What you entered is still in this form. Choose what to do:',
                            )}
                        </p>
                    ) : null}
                </div>
            </div>

            {conflict ? (
                <ul
                    className={cn(
                        'grid gap-3',
                        !compact && 'sm:grid-cols-3 sm:gap-4',
                    )}
                >
                    <EditConflictChoice
                        description={t(
                            'See what is saved now. This form stays as it is.',
                        )}
                    >
                        <Button asChild variant="outline" size="sm">
                            <a
                                href={choices.latestHref}
                                target="_blank"
                                rel="noopener"
                                className="text-foreground"
                                data-test="conflict-open-latest"
                            >
                                {t('Open the latest in a new tab')}
                                <span className="sr-only">
                                    {' '}
                                    {t('(opens in a new tab)')}
                                </span>
                            </a>
                        </Button>
                    </EditConflictChoice>

                    <EditConflictChoice
                        description={t('Your own changes will be lost.')}
                    >
                        <Button
                            ref={loadButton}
                            type="button"
                            variant="outline"
                            size="sm"
                            className="text-foreground"
                            disabled={processing || loading}
                            data-test="conflict-load-latest"
                            onClick={() => setConfirming(true)}
                        >
                            {t('Load the latest')}
                        </Button>
                    </EditConflictChoice>

                    <EditConflictChoice
                        description={
                            <>
                                {t(
                                    'What you entered replaces what is saved now.',
                                )}{' '}
                                {choices.saveOverNote}
                            </>
                        }
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="text-foreground"
                            disabled={processing || loading}
                            data-test="conflict-save-over"
                            onClick={saveOver}
                        >
                            {t('Save mine over it')}
                        </Button>
                    </EditConflictChoice>
                </ul>
            ) : (
                <div className="grid justify-items-start gap-1">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="text-foreground"
                        disabled={processing || loading}
                        aria-busy={loading || undefined}
                        data-test="conflict-reload"
                        onClick={() => reload(false)}
                    >
                        {t('Reload')}
                    </Button>
                    {choices ? (
                        <p className="text-xs leading-snug">
                            {t('Your own changes will be lost.')}
                        </p>
                    ) : null}
                </div>
            )}

            <ConfirmDialog
                open={confirming}
                onOpenChange={setConfirming}
                title={t('Load the latest?')}
                description={t(
                    'The form starts again from what is saved now. Your own changes will be lost.',
                )}
                cancelLabel={t('Keep editing')}
                confirmLabel={t('Load the latest')}
                confirmTestId="conflict-load-latest-confirm"
                processing={loading}
                onConfirm={() => reload(true)}
                returnFocusTo={() => loadButton.current}
            />
        </div>
    );
}

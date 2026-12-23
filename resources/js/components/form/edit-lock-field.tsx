import { EditConflictNotice } from '@/components/form/edit-conflict-notice';
import { useLoadedVersion } from '@/hooks/use-loaded-version';
import type { LastChange } from '@/types/edit-lock';

export type EditLockFieldProps = {
    /** The record's change counter in the page props. */
    lockVersion: number;
    /** Who last saved the record and when, from the page props. */
    lastChange: LastChange | null;
    /** The server's refusal, `errors.lock_version`. */
    error?: string;
    /** The page that shows the latest saved state (a URL). */
    latestHref: string;
    /** What becomes of the other person's change when it is saved over. */
    saveOverNote: string;
    /** The form is being sent. */
    processing?: boolean;
    /** Inside a dialog. */
    compact?: boolean;
};

/**
 * What a form needs to take part in edit-conflict detection (openspec:
 * edit-conflicts): the hidden `lock_version` field, which keeps the counter
 * the form was opened with whatever the page props say later, and the
 * notice with its three choices once the server has refused a save.
 *
 * Put it first inside the `<Form>` of an edit form (a create form has no
 * counter and leaves it out), and pass the record from the live page props:
 *
 *     <EditLockField
 *         lockVersion={lesson.lockVersion}
 *         lastChange={lesson.lastChange}
 *         error={errors.lock_version}
 *         latestHref={show.url([organization, courseId, lesson.id])}
 *         saveOverNote={t("Their version stays in the lesson's revisions.")}
 *         processing={processing}
 *     />
 */
export function EditLockField({
    lockVersion,
    lastChange,
    error,
    latestHref,
    saveOverNote,
    processing,
    compact,
}: EditLockFieldProps) {
    const { version, adopt } = useLoadedVersion(lockVersion);

    return (
        <>
            <input type="hidden" name="lock_version" value={version} />
            {error ? (
                <EditConflictNotice
                    message={error}
                    lastChange={lastChange}
                    choices={{
                        loaded: version,
                        latest: lockVersion,
                        latestHref,
                        saveOverNote,
                        onAdopt: adopt,
                    }}
                    processing={processing}
                    compact={compact}
                />
            ) : null}
        </>
    );
}

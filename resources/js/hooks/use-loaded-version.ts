import { useState } from 'react';

export type LoadedVersion = {
    /** The change counter the form sends as `lock_version`. */
    version: number;
    /**
     * Take a newer counter: the person chose to save over the state the
     * page props now hold.
     */
    adopt: (latest: number) => void;
};

/**
 * The change counter of a record as the form first loaded it (openspec:
 * edit-conflicts).
 *
 * After a refused save the page props hold the latest record, with a larger
 * counter. The form must not follow them: it keeps sending the counter it
 * loaded, so an ordinary "Save" is refused again, and only `adopt()`, the
 * person's own choice to save over the latest, changes it.
 *
 *     const { version, adopt } = useLoadedVersion(lesson.lockVersion);
 *     <input type="hidden" name="lock_version" value={version} />
 *
 * Forms use it through `components/form/edit-lock-field.tsx`.
 */
export function useLoadedVersion(lockVersion: number): LoadedVersion {
    // The prop is read once; later values are ignored on purpose.
    const [version, setVersion] = useState(lockVersion);

    return { version, adopt: setVersion };
}

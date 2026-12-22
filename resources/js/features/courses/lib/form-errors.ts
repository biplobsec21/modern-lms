type Errors = Partial<Record<string, string>>;

/**
 * The validation message for a list field: the list itself (`tags`) or its
 * first bad entry (`tags.0`, ...).
 */
export function listError(errors: Errors, name: string): string | undefined {
    if (errors[name]) {
        return errors[name];
    }

    const key = Object.keys(errors).find((error) =>
        error.startsWith(`${name}.`),
    );

    return key ? errors[key] : undefined;
}

/** Lists whose entries are not controls of their own: the list takes focus. */
const LIST_FIELDS = ['tags', 'prerequisites', 'instructors'];

/**
 * The course form's errors keyed by the name of the control to focus, for
 * `focusFirstError`: the duration is entered as hours and minutes, and an
 * error on one tag, prerequisite or instructor belongs to its list.
 */
export function focusableErrors(errors: Errors): Errors {
    const focusable: Errors = { ...errors };

    if (errors.duration_minutes) {
        focusable.duration_hours = errors.duration_minutes;
    }

    for (const name of LIST_FIELDS) {
        const message = listError(errors, name);

        if (message) {
            focusable[name] = message;
        }
    }

    return focusable;
}

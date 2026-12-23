type Errors = Partial<Record<string, string>>;

/**
 * The validation message for the tags: the list itself (`tags`) or its
 * first bad entry (`tags.0`, ...).
 */
export function tagsError(errors: Errors): string | undefined {
    if (errors.tags) {
        return errors.tags;
    }

    const key = Object.keys(errors).find((name) => name.startsWith('tags.'));

    return key ? errors[key] : undefined;
}

/**
 * A resource form's errors keyed by the name of the control to focus, for
 * `focusFirstError`: an error on one tag belongs to the tag input.
 */
export function focusableErrors(errors: Errors): Errors {
    const tags = tagsError(errors);

    return tags ? { ...errors, tags } : errors;
}

/**
 * The validation message for the permissions list: the list itself
 * (`permissions`) or the first bad entry (`permissions.0`, ...).
 */
export function firstPermissionError(
    errors: Partial<Record<string, string>>,
): string | undefined {
    if (errors.permissions) {
        return errors.permissions;
    }

    const key = Object.keys(errors).find((name) =>
        name.startsWith('permissions.'),
    );

    return key ? errors[key] : undefined;
}

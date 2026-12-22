/**
 * The validation message for the program's course list: the list itself
 * (`courses`) or the first bad row (`courses.0.id`, ...).
 */
export function courseListError(
    errors: Partial<Record<string, string>>,
): string | undefined {
    if (errors.courses) {
        return errors.courses;
    }

    const key = Object.keys(errors).find((name) => name.startsWith('courses.'));

    return key ? errors[key] : undefined;
}

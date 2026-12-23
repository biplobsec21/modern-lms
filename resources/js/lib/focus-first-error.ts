/**
 * After a failed submit, move focus to the first field (in page order) that
 * has an error, so keyboard and screen reader users land on what to fix.
 * Use as a `<Form onError={focusFirstError}>` callback.
 *
 * A control that submits through a hidden input (the rich-text editor) marks
 * the element to focus with `data-field-name="<name>"`.
 *
 * Runs on the next task, after the form has re-rendered with the error, so
 * the field is announced together with its message.
 */
export function focusFirstError(errors: Record<string, string | undefined>) {
    const names = Object.keys(errors).filter((name) => errors[name]);

    window.setTimeout(() => {
        const fields = names
            .flatMap((name) => [
                ...Array.from(document.getElementsByName(name)),
                ...Array.from(
                    document.querySelectorAll<HTMLElement>(
                        `[data-field-name="${CSS.escape(name)}"]`,
                    ),
                ),
            ])
            .filter(
                (element) =>
                    !(
                        element instanceof HTMLInputElement &&
                        element.type === 'hidden'
                    ) && !element.hasAttribute('disabled'),
            )
            .sort((a, b) =>
                a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING
                    ? -1
                    : 1,
            );

        fields[0]?.focus();
    }, 0);
}

import { cn } from '@/lib/utils';

export type EditorPlaceholderProps = {
    /** The form field the document is sent as. */
    name?: string;
    /** The document as the form field holds it: JSON text, or nothing. */
    value: string;
    /** What to say in the box, e.g. "Loading the editor…". */
    message: string;
    /** The editor could not be loaded: the message is an error. */
    failed?: boolean;
};

/**
 * A box the size of the editor, shown while the editor is being downloaded
 * and when it could not be. It keeps the form field filled with the
 * document as it was saved, so that submitting the form before the editor
 * is there does not wipe the content.
 */
export function EditorPlaceholder({
    name,
    value,
    message,
    failed = false,
}: EditorPlaceholderProps) {
    return (
        <div
            className="flex min-h-64 items-center justify-center rounded-md border border-input p-4"
            data-test="rich-text-editor-placeholder"
        >
            {name ? (
                <input type="hidden" name={name} value={value} readOnly />
            ) : null}
            <p
                role={failed ? 'alert' : 'status'}
                className={cn(
                    'text-sm',
                    failed ? 'text-danger' : 'text-muted-foreground',
                )}
            >
                {message}
            </p>
        </div>
    );
}

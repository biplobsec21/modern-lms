type StatusMessageProps = {
    /** A message from the server (already translated), e.g. "Your password has been reset." */
    message?: string | null;
};

/** A one-line success message above an auth form, announced politely. */
export function StatusMessage({ message }: StatusMessageProps) {
    if (!message) {
        return null;
    }

    return (
        <p
            role="status"
            className="mb-4 text-center text-sm font-medium text-success"
        >
            {message}
        </p>
    );
}

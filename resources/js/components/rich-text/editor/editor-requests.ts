/*
 * How parts of the editor that are not React components (keyboard
 * shortcuts) and parts rendered inside the text (the edit button on an
 * image or a formula) ask the editor to open something. The editor listens;
 * everything else only sends.
 */

export type EditorRequest =
    /** Open the link dialog for the selection. */
    | { type: 'link' }
    /** Change the description of the image at this position. */
    | { type: 'image'; pos: number }
    /** Change the formula at this position. */
    | { type: 'formula'; pos: number }
    /** Move focus to the toolbar. */
    | { type: 'toolbar' };

export class EditorRequests {
    private listener: ((request: EditorRequest) => void) | null = null;

    /** Sets who answers requests; returns how to stop listening. */
    listen(listener: (request: EditorRequest) => void): () => void {
        this.listener = listener;

        return () => {
            if (this.listener === listener) {
                this.listener = null;
            }
        };
    }

    send(request: EditorRequest): void {
        this.listener?.(request);
    }
}

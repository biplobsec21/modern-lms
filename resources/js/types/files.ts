/**
 * Where an upload stands while it is not yet in use (SEC-08). Clean files
 * are not listed: they are in use a moment after their check.
 */
export type UploadState = 'pending' | 'infected' | 'rejected';

/** The newest upload for one purpose that is not in use yet. */
export type PendingUpload = {
    state: UploadState;
    /** The file name as the user chose it. */
    name: string;
};

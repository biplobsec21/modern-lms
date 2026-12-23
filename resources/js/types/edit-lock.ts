/*
 * Records that several people can edit carry a change counter, and their
 * forms send it back as `lock_version` (openspec: edit-conflicts). See
 * "Edit conflicts" in docs/frontend-conventions.md.
 */

/**
 * Who last saved such a record and when (an ISO 8601 string). `by` is null
 * when nobody is named: the person's account is gone, the record is older
 * than the history, or the record keeps no author (a module).
 */
export type LastChange = { by: string | null; at: string };

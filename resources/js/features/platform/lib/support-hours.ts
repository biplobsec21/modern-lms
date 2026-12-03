/**
 * Support access duration limits (`SupportGrant::MAX_HOURS`). The
 * organization list does not send the maximum, so it is mirrored here; the
 * server validates the value again.
 */
export const MIN_SUPPORT_HOURS = 1;
export const MAX_SUPPORT_HOURS = 24;
export const DEFAULT_SUPPORT_HOURS = 4;

/** The shortest reason the server accepts. */
export const MIN_SUPPORT_REASON_LENGTH = 10;

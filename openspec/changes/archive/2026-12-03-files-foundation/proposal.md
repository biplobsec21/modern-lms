# Proposal: Files foundation

## Why

Nothing in the platform can accept a file yet. Branding (ORG-09, ORG-13), course resources (Phase 2) and evidence uploads (Phase 9) all need one safe way to store files. That means private storage, metadata kept apart from the bytes, a malware scan with quarantine, and downloads only after authorization (RES-06 to RES-09, SEC-08, TEN-08). This is Phase 1 sub-task 1.8. The first real use is the organization logo, which is a small part of branding.

## What Changes

- **Stored files (new).** Every upload becomes an organization-owned record holding:
  - the storage disk and generated key;
  - the original name, the detected media type, the size and a SHA-256 checksum;
  - who uploaded it, what it is for, and its scan state.

  The bytes go to a private disk under the organization's own folder (TEN-08). They never get a public URL.
- **Upload checks.** Each kind of file ("purpose") declares its allowed types and maximum size. A file is refused when:
  - its type, detected from the content, is not allowed or does not match its extension;
  - it is too large;
  - it is a stated-refused type: SVG, HTML, executables, macro-enabled documents and archives.
- **Quarantine and scan.** A new file is stored as "pending" and can't be downloaded by anyone, its uploader included. A background job, which runs with the file's organization:
  - checks the size, type and checksum again;
  - re-encodes images, which also drops their metadata;
  - scans the file for malware.

  The file then becomes clean, infected or rejected. Infected and rejected files lose their bytes, keep their record, and are audited. A scanner outage leaves the file pending and the job retries. Scanning goes through an interface:
  - a ClamAV driver for deployed environments;
  - a local stand-in that treats only the standard EICAR test string as infected.
- **Downloads.** A clean file is served only through an organization route that checks sign-in, active membership and the file's own permission. The link is an expiring signed URL, valid for 5 minutes (SEC-08). Responses set `X-Content-Type-Options: nosniff` and default to `Content-Disposition: attachment`. Inline display is limited to an allow-list (RES-15).
- **Cleanup.** A daily command:
  - deletes clean files that were never put to use, 24 hours after upload;
  - deletes the bytes of files still unchecked after 7 days, marking them rejected;
  - deletes the records of infected and rejected files 30 days after the outcome.
- **Organization logo (first use).** Holders of "update organization" can upload or remove a PNG, JPEG or WebP logo on the settings page.
  - A new logo replaces the old one only once its scan is clean; until then the page shows it as being checked.
  - The clean logo appears in the sidebar and the organization switcher for the organization's members.
  - Logo changes are recorded as profile updates (`organization.updated`).

**Out of scope:**
- resumable direct-to-storage uploads (RES-14);
- a separate file-serving origin (RES-15); for now the headers give that protection;
- view-only delivery (RES-13), rights metadata (RES-12) and accessibility checks of documents (RES-16), which belong to Phase 2 resources;
- archives and their depth limits, until a feature needs them;
- the rest of branding: colours, favicon, sign-in page, email and certificate templates (ORG-13).

## Capabilities

### New Capabilities
- `file-storage`: how files are uploaded, checked, quarantined, scanned, stored, downloaded and cleaned up, and how they stay within their organization (RES-06 to RES-09, RES-15 in part, SEC-08, TEN-08).

### Modified Capabilities
- `organizations`:
  - "Organization settings page": the profile also covers the logo;
  - a new "Organization logo" requirement covers who may set it, when a new logo takes effect, and where it is shown.

## Impact

- **Database:**
  - a new organization-owned `media_files` table;
  - `organizations.logo_media_file_id`, with a composite foreign key that keeps the logo inside its organization.
- **Storage:**
  - a dedicated private `files` disk (local in development, S3-compatible with server-side encryption when deployed);
  - Laravel's built-in serving of the local disk is turned off, so the only way to the bytes is the application route.
- **Backend:**
  - a `FileScanner` contract with ClamAV and local drivers;
  - upload and scan Actions, a scan job using `RunsWithOrganization`, a media file policy and a download controller;
  - `lms:files:prune` on the scheduler;
  - `ApplyOrganizationLogo` and `RemoveOrganizationLogo` audit logo changes as `organization.updated`;
  - `UserOrganization` gains `logoUrl`.
- **Configuration:** each purpose's allowed types and inline flag are declared in code (`FilePurpose`); `lms.files` holds the size limits, the scanner driver, the signed-URL lifetime and the retention periods. New `.env.example` keys cover ClamAV.
- **Frontend:**
  - a logo field on the organization profile card, with upload, remove and a "being checked" state;
  - the logo in the sidebar brand and the organization switcher;
  - en and bn strings.
- **Tests:**
  - upload refusals;
  - the quarantine blocking downloads, for the uploader too;
  - every scan outcome, with the local scanner and a fake;
  - signed-URL expiry and tampering;
  - refused members and other organizations;
  - the isolation sweep for the new routes;
  - cleanup;
  - logo audit entries.
- **Deploy:**
  - run the migration;
  - set `FILES_DISK` and the ClamAV host or socket;
  - keep a queue worker running.

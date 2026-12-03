# Design: Files foundation

## Context

See proposal.md for the motivation. The current state that shapes the approach:

- **Storage.** The default `local` disk (`storage/app/private`) has Laravel's `serve` option on, which publishes temporary signed URLs at `/storage/...`. Nothing stores files yet.
- **Organization keys.** `OrganizationKeys::storagePath($folder, $extension)` already builds `organizations/{public_id}/{folder}/{ulid}.{ext}` (TEN-08). The tenancy architecture test fails on any other way of naming a tenant path.
- **Jobs.**
  - A job working on organization data implements `OrganizationScopedJob` and uses `RunsWithOrganization`, which captures the organization and restores it on the worker.
  - Queues run on the `database` connection, with `herd composer dev` running a worker.
  - Tests run jobs synchronously (`phpunit.xml`).
- **Cross-organization housekeeping** goes through an allow-listed class in `app/Support/Tenancy`, as `InvitationCodes::deleteExpired()` does, and is scheduled in `routes/console.php`.
- **Audit.** `AuditLog::record()` takes an optional actor; without one, the entry is a system entry. `SecurityLog` mirrors chosen entries to the security log.
- **Libraries.** PHP has `fileinfo`, `gd` and `imagick`. No ClamAV runs locally.
- **Profile edits.** The organization profile is edited by `UpdateOrganizationProfile` through a PATCH form; the shared `currentOrganization` comes from `UserOrganization`.

## Goals / Non-Goals

**Goals:**
- One path for every future upload: purpose, then checks, then a stored record, then the background check, then a purpose-specific "on clean" step.
- The bytes are reachable only through one authorized, signed route.
- Deployed environments can't run with the local stand-in scanner.

**Non-Goals:**
- Direct-to-storage or resumable uploads.
- A CDN or separate file origin.
- Antivirus signature management, which is ClamAV's own concern.
- Versioning a file's content: a replacement is a new file.

## Decisions

### 1. `media_files` table

- **Columns:**
  - `id`, `public_id` (ULID), `organization_id` (FK, restrict);
  - `uploaded_by` (FK users, null on delete);
  - `purpose` (string, a `FilePurpose` value);
  - `disk`, `path` (unique);
  - `original_name` (string 255, cleaned of control characters and path parts);
  - `extension`, `mime_type`, `size` (unsigned big int), `checksum` (SHA-256 hex, char 64);
  - `scan_state` (`pending`, `clean`, `infected` or `rejected`), `scan_detail` (detection name or rejection reason, nullable), `checked_at`;
  - `attached_at` (nullable: when something started using the file);
  - timestamps.
- **Keys:** unique `(organization_id, id)` for composite references, and an index on `(scan_state, created_at)` for the cleanup.
- **Model:** `MediaFile`, using `BelongsToOrganization` and `HasPublicId`, with `public_id` as route key. A `scopeClean()` and `isDownloadable()` (clean, and the bytes exist) are the only release checks.
- **Alternative considered:** polymorphic `attachable_type/id` columns. They were rejected because each consumer (logo now, resources later) references the file with its own composite foreign key, which keeps the organization check in the database.

### 2. A dedicated private `files` disk

- `config/filesystems.php` gains a `files` disk with root `storage/app/private/files` and `serve => false`.
- `FILES_DISK` lets a deployment point it at S3 instead, with `ServerSideEncryption` set (SEC-10). `league/flysystem-aws-s3-v3` is added as a dependency for that.
- The `local` disk also gets `serve => false`, so there is no second route to private bytes.
- Paths come from `OrganizationKeys::storagePath($purpose->folder(), $extension)`.

### 3. Purposes are code, limits are configuration

- **`FilePurpose` enum:** a single case for now, `OrganizationLogo`. It declares:
  - its folder;
  - its allowed types, as a map of extension to media type: `png`, `jpg`/`jpeg`, `webp`;
  - whether its images are re-encoded (yes), and the maximum dimension (4096 px);
  - its "on clean" handler;
  - who may download it (decision 7).
- **Configuration:** `config('lms.files')` holds each purpose's size limit (`organization_logo` 2 MB), the signed-URL lifetime (300 s), the scanner driver, the ClamAV connection settings and the retention periods.
- **Refused for every purpose (SEC-08 stated policy):** a constant `UploadPolicy::REFUSED` lists SVG, HTML/XHTML, JavaScript, executables (PE, ELF, Mach-O, shell scripts), macro-enabled Office types and archives (zip, rar, 7z, tar, gz). It is checked before the purpose's own list, so adding a type to a purpose can't re-allow one of these by accident.
- **Alternative considered:** purposes in configuration only. Rejected, because the "on clean" handler and the download rule are behaviour, which belongs in code.

### 4. Upload: validate, store pending, check after commit

The `StoreUpload` Action (`app/Actions/Files`) takes `(User $uploader, Organization, FilePurpose, UploadedFile)`:

1. The Domain rule `UploadRules` refuses, as `UploadRefused` exceptions mapped to a field error, when:
   - the file is larger than the limit;
   - the type detected from the bytes by `finfo` is refused or not in the purpose's list;
   - the extension does not map to that detected type.
   The form request only checks that a file is present; the type and size rules live in the Domain rule, so non-HTTP callers get them too.
2. It computes the SHA-256 checksum and stores the bytes under a generated path.
3. It creates the record as `pending` in a transaction.
4. It dispatches `CheckStoredFile` after commit.

### 5. The background check

`CheckStoredFile` (an `OrganizationScopedJob` using `RunsWithOrganization`) runs the `CheckFile` Action. It has 8 tries with backoff `[30, 60, 120, 300, 600, 900, 1800, 3600]` seconds, and is unique per file. The Action:

1. Locks the record and does nothing unless it is `pending`.
2. Copies the bytes to a temporary local file. It rejects the file when it is missing, its size or checksum differs from the record, or the detected type no longer matches.
3. Scans the original bytes with `FileScanner::scan($path)`. The result is one of:
   - `ScanResult::clean()`;
   - `ScanResult::infected($signature)`;
   - an exception, `ScannerUnavailable`.
4. For a purpose with image re-encoding:
   - it checks the dimensions with `getimagesize` before decoding, and rejects images over the limit;
   - it decodes and re-encodes in the same format with GD, which drops EXIF and other metadata;
   - it writes the result back and updates the size and checksum.
5. Clean: it sets `clean`, then dispatches `StoredFileCleaned`, after commit, to the purpose's handler.
6. Infected or rejected: it deletes the bytes and sets the state and detail. It records `file.infected` or `file.rejected` as a system audit entry, with the file as subject (labelled by original name) and metadata holding the uploader's public id and the reason. Infected entries also go to `SecurityLog`.
7. `ScannerUnavailable`: the job releases itself with the next backoff. After the last try the file stays `pending`, and the 7-day cleanup rule eventually rejects it.

Scanning happens before re-encoding, so what is scanned is exactly what was uploaded.

### 6. Scanner drivers

The `App\Contracts\FileScanner` contract is bound by `FileScannerManager` from `lms.files.scanner`:

- **`clamav`:** talks to `clamd` over TCP (`CLAMAV_HOST`/`CLAMAV_PORT`) or a unix socket (`CLAMAV_SOCKET`) with the `INSTREAM` command, in 64 KB chunks. Replies: `OK` is clean; `<name> FOUND` is infected; a connection failure, timeout or `ERROR` throws `ScannerUnavailable`. It is written directly against the documented protocol, so it needs no new library.
- **`local`:** infected only when the file contains the EICAR test string, clean otherwise.
- **`fake` (tests):** `FileScanner::fake()`-style helpers can queue results, including "unavailable".

`AssertFileScannerIsSafe` runs at boot, like the demo-mode guard: the application refuses to start in production when the driver is not `clamav`.

### 7. Downloads through one signed, authorized route

- **Route:** `GET {organization}/files/{file}` (`organization.files.show`) in `routes/organization.php`, with the `signed` middleware after `auth` and `ResolveOrganization`.
  - A non-member gets 404 from `ResolveOrganization` before the signature is looked at.
  - `{file}` binds by `public_id` within the organization, so another organization's file is 404.
  - A missing, altered or expired signature is 403.
- **Policy:** `MediaFilePolicy::download` requires the file to be in this organization and downloadable, plus the purpose's own rule. For `OrganizationLogo`, that is any active member of the organization.
- **Response:** `FileResponse` streams from the disk with:
  - `X-Content-Type-Options: nosniff`;
  - `Content-Security-Policy: default-src 'none'; sandbox`;
  - `Cache-Control: private, max-age=<seconds left on the link>`;
  - `Content-Disposition: inline` only for types on the inline allow-list (`png`, `jpeg`, `webp`), and `attachment` with the original name for everything else.
- **Links:** `FileUrls::download(MediaFile)` makes them with `URL::temporarySignedRoute`.
  - The expiry is counted from the start of the current minute plus 5 minutes. A link is therefore valid for between 4 and 5 minutes, never longer than the 5 minutes the spec allows, and the same link is issued for the whole minute, so browsers can cache the logo across pages.
  - The URL carries only the organization slug, the file's public id, the expiry and the signature.

**Alternative considered:** a plain authorized route without a signature. Rejected, because SEC-08 asks for signed links with a stated lifetime, and a copied link should stop working.

### 8. Organization logo

- **Schema:**
  - `organizations.logo_media_file_id` is nullable;
  - a composite FK `(id, logo_media_file_id)` references `media_files (organization_id, id)` with restrict, so a logo can only be a file of the same organization;
  - the circular dependency is created in the logo migration, after `media_files` exists.
- **Routes:**
  - `POST settings/organization/logo` (`organization.logo.store`) is a multipart upload. A separate route keeps the profile PATCH form plain.
  - `DELETE settings/organization/logo` (`organization.logo.destroy`).
  - Both authorize with `OrganizationPolicy::update`.
- **Applying:** the logo purpose's "on clean" handler runs the `ApplyOrganizationLogo` Action, which:
  1. locks the organization;
  2. ignores files that are not the newest logo upload, so an older upload finishing late never wins;
  3. sets `logo_media_file_id` and the file's `attached_at`;
  4. records `organization.updated` with `logo: {from: <old public id|null>, to: <new public id>}`, with the uploader as actor;
  5. deletes the previous logo's bytes and record after commit.
- **Removing:** `RemoveOrganizationLogo` clears the column, records `organization.updated` with `logo: {from: <id>, to: null}` and deletes the file after commit.
- **Settings page props:**
  - `profile.logo` is `{url, name}` or null;
  - `logoUpload` is `{state: pending|infected|rejected, name}` or null. It describes the newest logo upload of the last 24 hours that has not been applied.

  While `logoUpload.state` is `pending`, the page polls every 3 seconds, reloading only `profile` and `logoUpload`.
- **Navigation:** `UserOrganization` gains `logoUrl` (a signed link or null). The sidebar brand and the organization switcher show the logo, or the current initials mark when there is none.

### 9. Cleanup

`FileRetention` (in `app/Support/Tenancy`, on the cross-organization allow-list) is run daily by `lms:files:prune`. It works in chunks and selects each file's organization before acting:

- clean files with `attached_at` null and older than 24 hours: bytes and record deleted;
- pending files older than 7 days: bytes deleted, marked `rejected` with the reason "Check did not finish";
- infected or rejected files whose `checked_at` is older than 30 days: record deleted.

Nothing references an unattached file, so deleting it never breaks a foreign key. Attached files are skipped by the `attached_at` condition.

### 10. Frontend

- **Shared file pieces** (outside `features/`, because features never import each other):
  - `components/form/file-field.tsx` and `file-input.tsx`: a styled file input through `field.tsx`, showing the selected name and the limit;
  - `components/data/upload-status.tsx`, `hooks/use-upload-state.ts` and `types/files.ts`, which map the scan states to labels.
- **`features/organizations/`:**
  - `OrganizationLogoField` on the profile card: preview, upload, remove, the "being checked" state with polling, and the refused message;
  - `OrganizationMark`, which shows the logo or initials and is used by the sidebar brand and the switcher.
- **Strings:** en and bn for the states, errors and limits.

## Risks / Trade-offs

- **[Decompression bombs in images]** → The dimensions are checked with `getimagesize` before decoding, along with the 2 MB size limit and PHP's memory limit in the worker.
- **[ClamAV down for a long time]** → Files stay pending and are never released, and the job retries for about 2 hours. The 7-day cleanup rejects files whose check never finished. An operator alert on queue failures arrives with 1.10.
- **[Signed logo URLs change every minute]** → With the expiry counted from the start of the minute, URLs are stable within that minute, so the browser cache works across page loads and a logo is downloaded at most once a minute while someone is navigating.
- **[Large uploads through PHP]** → This is acceptable for 2 MB logos. Direct-to-storage uploads (RES-14) are needed before large course resources.
- **[Re-encoding changes the bytes the uploader sent]** → It is intended (SEC-08). The stored checksum is updated, and the original's checksum is kept in the audit metadata only for refused files.
- **[Circular foreign keys between organizations and media_files]** → Rows are created in order (the organization first, then the file, then the reference). Deleting an organization is not possible today. The migration's `down()` drops the constraint first.

## Migration Plan

1. Deploy and run `php artisan migrate`. This creates `media_files` and adds `organizations.logo_media_file_id`.
2. Set `FILES_DISK` (S3 with encryption, or a private local path), `FILE_SCANNER=clamav` and the ClamAV host/port or socket. The app refuses to boot in production without the ClamAV driver.
3. Make sure a queue worker and the scheduler are running.
4. **Rollback:** `migrate:rollback` drops the logo column and the table. Stored bytes under `organizations/*/logos` stay on the disk and can be deleted by hand.

## Open Questions

- The ClamAV deployment shape (a sidecar container or a managed service) is decided with the infrastructure in Phase 7. The driver supports both a socket and TCP.

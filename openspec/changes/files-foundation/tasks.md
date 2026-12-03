# Tasks

## 1. Stored file records and storage

- [x] 1.1 Add the `media_files` migration with the columns, unique `(organization_id, id)`, unique `path` and the `(scan_state, created_at)` index (design decision 1). Add the `MediaFile` model (`BelongsToOrganization`, `HasPublicId`, `public_id` route key, `scopeClean()`, `isDownloadable()`), a `ScanState` enum and `MediaFileFactory` with `pending`/`clean`/`infected`/`rejected` states. Verify:
  - `tests/Migrations/MediaFilesTableTest.php` (with `beforeEach(migrate:fresh)`) covers the up and down migrations and the keys;
  - `SchemaIsolationTest` and `CompositeForeignKeyTest` still pass with the new organization-owned table;
  - Larastan passes on the model.
- [x] 1.2 Add the `files` disk with `serve => false`, set `serve => false` on `local`, read `FILES_DISK`, and add `league/flysystem-aws-s3-v3` (design decision 2). Add the `lms.files` config section: purpose size limits, signed-URL lifetime 300 s, scanner driver, ClamAV host/port/socket/timeout, and retention periods (24 h, 7 days, 30 days). Add the keys to `.env.example`. Verify with a test that a request to `/storage/...` for a stored file is 404 and that `herd composer install` resolves.
- [x] 1.3 Add the `FilePurpose` enum (`OrganizationLogo`: folder `logos`, types png/jpg/jpeg/webp, re-encode on, 4096 px, inline on) and `UploadPolicy::REFUSED` (design decision 3). Add the `UploadRules` Domain rule with the `UploadRefused` exception: size limit, `finfo` type against the refused list and then the purpose's list, and extension matching the detected type. Verify with `tests/Unit/Domain/Files/UploadRulesTest.php`:
  - each "Upload checks" scenario (too large, HTML renamed to `.png`, SVG);
  - one case per refused group (executable, macro document, archive);
  - a valid PNG, JPEG and WebP accepted.

## 2. Scanning

- [x] 2.1 Add the `FileScanner` contract, `ScanResult`, `ScannerUnavailable`, the `local` driver (EICAR only), the `clamav` driver (INSTREAM over TCP or socket, 64 KB chunks, timeout) and a test fake with queued results, bound by `FileScannerManager` from `lms.files.scanner` (design decision 6). Verify with unit tests:
  - the local driver flags the EICAR string and passes other files;
  - the ClamAV driver, against a small in-test socket server, maps `OK`, `<name> FOUND`, `ERROR`, a refused connection and a timeout correctly.
- [x] 2.2 Add `AssertFileScannerIsSafe`, run at boot next to `AssertDemoModeIsSafe`, refusing to start in production unless the driver is `clamav`. Verify with a test that production with `local` throws, and production with `clamav` and any non-production environment with `local` boot normally.

## 3. Upload and background check

- [x] 3.1 Add the `StoreUpload` Action (design decision 4): Domain checks, SHA-256 checksum, bytes stored at `OrganizationKeys::storagePath()`, a `pending` record with the cleaned original name, `CheckStoredFile` dispatched after commit. Verify with `tests/Feature/Files/StoreUploadTest.php`:
  - the "Upload recorded" scenario (record fields, generated path under the organization prefix);
  - a refused file leaves no bytes and no record;
  - the job is dispatched only after the transaction commits.
- [x] 3.2 Add the `CheckStoredFile` job (`OrganizationScopedJob`, `RunsWithOrganization`, 8 tries with the stated backoff, unique per file) and the `CheckFile` Action (design decision 5): lock, recheck size, checksum and type, scan the original, check dimensions and re-encode images with GD, update size and checksum, set the outcome, delete the bytes of refused files, and dispatch `StoredFileCleaned` after commit. Verify with `tests/Feature/Files/CheckFileTest.php`, using the fake scanner and the local driver:
  - "Clean file released": the stored JPEG has lost its EXIF block;
  - "Infected file": the state, the detection name and the deleted bytes;
  - "Scanner unavailable": the file is still pending and the job is released;
  - rejection for a changed checksum, missing bytes and oversize dimensions;
  - a non-pending file is left alone;
  - the job runs with the file's organization selected (added to `JobsTest`).
- [x] 3.3 Add the `Files` `AuditActionGroup` and the `file.infected` and `file.rejected` `AuditAction` cases, with en and bn labels. Map `MediaFile` in `AuditSubject` as `'file'`, labelled by original name. `CheckFile` records the system entries with the uploader's public id and the reason in the metadata, and mirrors infected entries to `SecurityLog`. Verify with the "Infected upload audited" scenario: one audit entry and one security log line, and no file content in either. Run `lms:audit:verify`, which must report intact.

## 4. Downloads

- [x] 4.1 Add `MediaFilePolicy::download` (same organization, downloadable, and the purpose's rule: any active member for a logo). Add `FileUrls::download()` with the rounded expiry, `FileResponse` with the stated headers, and the `organization.files.show` route with `signed`, plus its controller (design decision 7). Verify with `tests/Feature/Files/DownloadTest.php`:
  - "Member downloads a clean file": headers `nosniff`, CSP `sandbox`, inline for PNG, and attachment with the original name for a non-allow-listed type (set up through a test-only purpose or the response class directly);
  - "Pending file withheld" for the uploader, and the same for infected and rejected files;
  - "Expired or altered link" (403);
  - "Link used by someone else" (404 for an outsider and for a suspended member);
  - the same link is issued throughout one 5-minute window.
- [x] 4.2 Add the route and a clean-file fixture to the isolation `Support.php`. Make sure `RouteIsolationTest` covers `organization.files.show`. Add the "Another organization's file" scenario, with and without a valid signature, to the isolation group. Verify with `herd php artisan test --group=isolation`.

## 5. Cleanup

- [x] 5.1 Add `FileRetention` in `app/Support/Tenancy` (on the cross-organization allow-list in `tests/Arch/TenancyTest.php`) and the `lms:files:prune` command, scheduled daily in `routes/console.php` (design decision 9). Verify with `tests/Feature/Files/FileRetentionTest.php`:
  - the "Abandoned upload", "Attached file kept" and "Stuck in the check" scenarios;
  - infected and rejected records removed after 30 days and kept before then;
  - files of two organizations each handled with their own organization selected;
  - the schedule lists the command.

## 6. Organization logo

- [x] 6.1 Add the migration for `organizations.logo_media_file_id`, with the composite FK to `media_files (organization_id, id)` and a `down()` that drops the constraint first (design decision 8). Add the `logoFile` relation on `Organization`. Verify:
  - a migration test that the rollback works;
  - a `CompositeForeignKeyTest` case where pointing an organization's logo at another organization's file fails in the database.
- [x] 6.2 Add `ApplyOrganizationLogo` (the logo purpose's "on clean" handler: lock, newest-upload check, swap, `attached_at`, `organization.updated` audit with the `logo` from/to public ids and the uploader as actor, old file deleted after commit) and `RemoveOrganizationLogo`. Add `SaveOrganizationLogoRequest` and `OrganizationLogoController` (`store` and `destroy` on `settings/organization/logo`, authorized by `OrganizationPolicy::update`, mapping `UploadRefused` to a `logo` field error). Verify with `tests/Feature/Organizations/OrganizationLogoTest.php`:
  - every "Organization logo" scenario: logo uploaded, still being checked (the previous logo kept), infected, removed, and member without permission refused for both upload and removal;
  - an older upload finishing after a newer one does not replace it;
  - the audit entries;
  - the old logo's bytes are gone after a swap.
- [x] 6.3 Send `profile.logo` and `logoUpload` from `OrganizationController::edit`, and add `logoUrl` to `UserOrganization` (signed link or null). Verify:
  - the settings page HTTP test covers each `logoUpload` state and null after 24 hours;
  - `PagePropsIsolationTest` shows `logoUrl` contains only the slug, public id and signature, never a storage path or numeric id;
  - `logoUrl` is null for an organization without a clean logo.

## 7. Frontend

- [x] 7.1 Build the shared file pieces (`components/form/file-field.tsx` through `components/form/field.tsx`, `components/data/upload-status.tsx`, `hooks/use-upload-state.ts`, `types/files.ts`), plus `OrganizationLogoField` on the profile card, with a preview, upload, remove, a "being checked" state polling every 3 s with a partial reload of `profile` and `logoUpload`, and the refused message. Add the en and bn strings and keep their key counts equal. Verify with `npm run check`, `npm run types:check` and `npm run build`.
- [x] 7.2 Add `OrganizationMark` (the logo or initials) and use it in the sidebar brand and the organization switcher. Verify with `npm run types:check` and `npm run build`, and in the running app (task 8.2).

## 8. Documentation and verification

- [x] 8.1 Document the files foundation in `docs/architecture.md`:
  - purposes, the upload and check flow, the scanner drivers and the production guard;
  - the download route and its headers;
  - cleanup;
  - how a later feature adds a purpose.

  Add the deploy settings (`FILES_DISK`, `FILE_SCANNER`, ClamAV, queue worker, scheduler) to `README.md`. Verify that the documented `.env.example` keys exist and that `herd php artisan schedule:list` shows `lms:files:prune`.
- [x] 8.2 Check the running app, signing in myself with a throwaway training manager on a subdomain:
  - upload a PNG logo, see "being checked", then see the logo in the sidebar and switcher once the queue worker has run;
  - upload the EICAR test file renamed `.png`, which is refused before storage by the type check; then an image carrying the EICAR string, which is checked and marked infected;
  - a teacher sees the logo but has no upload control and gets 403 at the upload route;
  - the download link stops working after it expires.

  Then remove the throwaway users, reset the logo through `RemoveOrganizationLogo`, and run `lms:audit:verify`.
- [x] 8.3 Run the relevant tests (`tests/Feature/Files`, `tests/Unit/Domain/Files`, `tests/Feature/Organizations`, the migration tests, `--group=isolation`, `tests/Arch`), Pint and Larastan on the changed files, and `npm run check`. All of them must pass.

## Workflow follow-up

- Commit, merge and push when the owner asks.
- Archive the change and sync `file-storage` and `organizations` into the main specs.

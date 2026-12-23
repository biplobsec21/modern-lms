# Design

## Context

See `proposal.md` for why. What already exists and shapes the approach:

- **Files foundation (1.8).** `StoreUpload` validates an upload against its `FilePurpose`, creates a pending `media_files` row and queues the check. `CheckFile` verifies, scans and releases or refuses it. `MediaFilePolicy::download` decides who gets a clean file, through one signed route. The cleanup removes clean files whose `attached_at` is empty after 24 hours and never touches a file that has it set.
- **Two purposes so far**, both images. `FilePurpose::allowedTypes()` maps one extension to one media type, and `CheckFile` re-encodes every file of a purpose whose `reencodesImages()` is true.
- **Upload policy.** `UploadPolicy` refuses archives, macro-enabled office types and executables for every purpose. Word, Excel and PowerPoint files are ZIP containers, and the detector (`finfo`) names them by their office type when it recognizes them.
- **Tags.** `tags` holds an organization's tags; `CourseRecords::syncTags()` resolves labels to tags without creating duplicates.
- **Edit conflicts (2.4).** `EditLock`, the `CarriesLockVersion` request trait and `EditLockField` protect a record with a `lock_version` column.
- **Limits of the local setup.** PHP under Herd accepts 2 MB uploads by default.

## Goals / Non-Goals

**Goals:**

- A resource's versions can be referred to later (by a lesson attachment, by a published course version) without copying anything: a version row never changes its file or address.
- A new file format is one more entry in the purpose, not a new code path.
- Office documents with macros are refused at upload, with a field error, and again by the background check.

**Non-Goals:**

- Attachments, and any rule about a resource that is in use. Nothing refers to a resource yet, so deleting needs no "in use" check in this change.
- Reading text out of documents for search, previews, or thumbnails.
- Uploads larger than one request can carry (RES-14).

## Decisions

### 1. Two tables: the resource and its versions

`resources` is the library entry. `resource_versions` is one row per file, address or edition it has had.

`resources`:

| Column | Notes |
|---|---|
| `public_id`, `organization_id` | as every organization-owned table, with unique `(organization_id, id)` |
| `kind` | `file`, `link` or `reference`; never changes |
| `type` | what the list filters by (decision 6); follows the current version |
| `title`, `author`, `description`, `language`, `audience`, `rights_note` | the details that describe the resource whatever its version |
| `current_version_id` | set when the first version is written |
| `added_by` | the user who added it; emptied if that user is ever removed |
| `archived_at` | empty unless archived |
| `lock_version` | change counter, starts at 1 |

`resource_versions`:

| Column | Notes |
|---|---|
| `resource_id`, `number` | unique together; numbers start at 1 |
| `label`, `published_on`, `identifier` | version label, publication date, ISBN or catalog number |
| `media_file_id` | the file, for a file resource |
| `file_name`, `file_extension`, `file_size` | copied from the upload, so the history reads the same whatever happens to the file record |
| `url` | the address, for a link |
| `note` | what changed; empty for version 1 |
| `created_by`, `created_at` | who added the version and when |

The ISBN or catalog number sits on the version because a new edition has a new ISBN.

**Why not one table with a "superseded by" pointer between resources:** a lesson would then point at a resource that later stops being the current one, and every reader would have to walk the chain. With versions, "the resource" keeps its identity and its address, and a later reader chooses between "the current version" and "this version".

**Why the label, date and number of the current version can be corrected** (spec: "Changing details"): a typing mistake in "3rd edition" should not need a new upload. `UpdateResource` is the only writer of those three columns and only for the current version. The file, the address and the number are written once, by `AddResource` or `SupersedeResource`.

Foreign keys use `foreignForOrganization`. The key from `resources.current_version_id` to `resource_versions` is added after both tables exist and is named by hand if the generated name passes 64 characters.

### 2. One purpose for resource files, with a list of types per extension

`FilePurpose::Resource`, folder `resources`, limit `lms.files.limits.resource` = 25 MB, never inline, clean handler `NoCleanFileAction` (a resource uses its file by reference).

`allowedTypes()` changes shape from one type per extension to a list of types per extension, because the detector reports a CSV file as `text/csv` or `text/plain` depending on its content. `UploadRules::check()` accepts a file when its detected type is in its extension's list. The two image purposes keep one type each.

The accepted formats:

| Extension | Detected type |
|---|---|
| `pdf` | `application/pdf` |
| `docx` | `application/vnd.openxmlformats-officedocument.wordprocessingml.document` |
| `xlsx` | `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` |
| `pptx` | `application/vnd.openxmlformats-officedocument.presentationml.presentation` |
| `txt` | `text/plain` |
| `csv` | `text/csv`, `text/plain` |
| `png`, `jpg`, `jpeg`, `webp` | as for lesson images |

The first build task confirms these against real sample files on PHP 8.4, locally and in CI, and the table in the code is what that finds. A file the detector calls `application/zip` or `application/octet-stream` is refused: failing closed is right here, and the message names the accepted formats.

**Not accepted, and why:** the older `.doc`, `.xls` and `.ppt` (macros cannot be told apart from content without parsing the format), OpenDocument and EPUB (more containers to inspect, little demand), audio and video (large; video comes by address in 2.6, large uploads with RES-14).

### 3. Looking inside office documents

`App\Domain\Files\OfficeDocument::problem(string $path, string $extension): ?string` opens the container with PHP's `ZipArchive` (the extension is installed) and returns why the file is refused, or nothing:

- it has no `[Content_Types].xml`, or that part does not declare the main part of the format the extension states (a `.docx` must declare a word-processing document, not a macro-enabled one and not a spreadsheet);
- it contains `vbaProject.bin` anywhere, or a part under `activeX/`, or a content type that names a macro-enabled or ActiveX part;
- it has more than 2,000 parts, or its parts expand to more than 200 MB in total, read from the container's own table without extracting anything.

`UploadRules::check()` calls it for the three office types, so the same rule runs at upload (a field error, nothing stored) and in `CheckFile::verify()` (which already calls `check()` again on the stored bytes).

Embedded objects (a chart's workbook inside a presentation, an equation) are allowed. Refusing them would refuse a large share of ordinary teaching documents, and the malware scanner unpacks office files.

A PDF is not inspected beyond its type. It is never displayed by the application, only downloaded, and the scanner reads it.

**Alternative considered:** accept office files on the detector's word alone. Rejected: the detector does not tell a macro-enabled document from a plain one when the file name lies, and the upload policy promises that macro-enabled documents are refused.

### 4. Re-encoding by type, not only by purpose

`CheckFile` re-encodes when the purpose asks for it **and** the stored type is an image. A resource purpose answers "yes", so its images lose their metadata like every other image, and its documents are left as they are.

### 5. Adding a resource is one request

The form posts the details and, for a file, the file together. `AddResource` runs in one transaction:

1. checks the details for the kind (decision 8);
2. for a file, calls `StoreUpload` (which writes the bytes and queues the check only after the transaction commits) and sets the file's `attached_at`, so the cleanup keeps it;
3. writes the resource and version 1, then `current_version_id`;
4. links the tags;
5. writes the audit entry.

If the details are refused, nothing is stored and the person chooses the file again. That is the cost of one request; an upload-first flow like the lesson editor's would need a place to keep a file that has no resource yet.

Inertia reports upload progress, and the form shows it.

### 6. Type and availability are columns or simple joins

`App\Enums\ResourceType`: `pdf`, `document` (docx, txt), `spreadsheet` (xlsx, csv), `presentation`, `image`, `link`, `reference`. It is stored on the resource and set from the current version, so the type filter is a plain `where`.

Availability is not stored. It is read from `archived_at` and the scan state of the current version's file:

| Availability | When |
|---|---|
| Archived | `archived_at` is set |
| Being checked | the current file is pending |
| Refused | the current file is infected or rejected |
| Available | otherwise (a clean file, a link, a catalog reference) |

The filter joins `resource_versions` and `media_files` on the current version. `App\Domain\Resources\ResourceAvailability` holds the rule; the query scope and the page data both use it.

The search uses the escaped `LIKE` the course list uses, over `title`, `author` and the current version's `identifier`. The list is ordered by title, then id, 25 to a page. An index on `(organization_id, title)` serves it.

### 7. Who may do what

`App\Enums\Permission` gains `resource:view`, `resource:author` and `resource:manage`, in the Curriculum group, with the role defaults the spec states. None of the three is part of a support visit (decision 13).

`LibraryResourcePolicy`:

- `viewAny`, `view`: `resource:view`.
- `create`: `resource:author`.
- `update`, `supersede`, `archive`, `restore`, `delete`: `resource:manage`, or `resource:author` on a resource the person added.

`MediaFilePolicy::download` gains the arm for `FilePurpose::Resource`: the person holds `resource:view` in the organization and a version of a resource refers to the file. The attachments change widens this arm to people who may read a lesson that uses the file.

Archived resources refuse `update` and `supersede` in the Actions (`ResourceArchived`), after the policy.

### 8. Rules of a resource live in one domain class

`App\Domain\Resources\ResourceRules` checks what the form requests also check, so an Action called without a request is still safe:

- lengths and the language list;
- tag limits, by calling the limits courses use (`CourseRules::MAX_TAGS`, `MAX_TAG_LENGTH`);
- a file needs a rights note;
- a catalog reference needs an identifier;
- a link's address passes `LinkAddress::isWeb()` and is at most 2,000 characters;
- superseding needs a note.

The server never requests a link's address, so the request-forgery controls of SEC-07 do not come into play.

The tag lookup in `CourseRecords::syncTags()` moves to `App\Support\Tags\TagNames::resolve(array $labels): list<int>`, used by courses and resources. `resource_tags` is the link table.

### 9. Edit conflicts

`UpdateResource` and `SupersedeResource` call `EditLock::assertCurrent()` after re-reading the resource under a row lock, and `EditLock::bump()` when they changed something. Their form requests use `CarriesLockVersion`. Archiving and restoring bump the counter and need none: they are single-purpose actions that cannot overwrite anyone's text.

The notice shows when the resource last changed (`updated_at`), without a name, as it does for a module. Naming the person would need a record of who changed the details, and the audit trail is the place for that.

### 10. Routes, Actions and page data

In `routes/organization.php`, all under `/{organization}/resources`:

| Route | Action or page |
|---|---|
| `GET /` | `resources/index` |
| `GET /create` | `resources/create` (the kind is a query value) |
| `POST /` | `AddResource` |
| `GET /{resource}` | `resources/show` |
| `GET /{resource}/edit` | `resources/edit` |
| `PUT /{resource}` | `UpdateResource` |
| `GET /{resource}/versions/create` | `resources/versions/create` |
| `POST /{resource}/versions` | `SupersedeResource` |
| `POST /{resource}/archive`, `POST /{resource}/restore` | `ArchiveResource`, `RestoreResource` |
| `DELETE /{resource}` | `DeleteResource` |

Page data builders: `ResourceList` (rows and filter options), `ResourceDetails` (details, current version, history, `lockVersion`, `changedAt`, `can`). A download address is included for a version only when its file is clean, and is made by `FileUrls`.

Audit actions: `resource.created`, `resource.updated`, `resource.superseded`, `resource.archived`, `resource.restored`, `resource.deleted`.

`DeleteResource` deletes the tag links, clears `current_version_id`, deletes the versions and the resource, and empties `attached_at` on their files, which hands them to the cleanup.

### 11. Frontend

`resources/js/features/resources/` holds the types and components: the table, the filters, the form (fields that depend on the kind), the rights notice, the details card, the versions card, the supersede form, and the archive, restore and delete buttons. Pages stay thin. Every field goes through `components/form/field.tsx`; the file field is the existing `components/form/file-field.tsx`. The edit and supersede forms use `EditLockField`. The navigation entry "Resources" follows `resource:view`.

### 12. Demo data

`DemoUserSeeder` adds two resources to the demo organization: a link, and a catalog reference with two versions. Seeding twice changes nothing.

It adds no file. The plan was a short text file stored through `StoreUpload`, but storing a file needs its organization selected, and the architecture test allows only a request or a job to select one. A demo user uploads a file to see that part.

### 13. What the build changed

- **The model is `LibraryResource`.** `Resource` is also the name of a PHP type, and the formatter rewrites it in doc comments (`@property-read resource $resource`), which static analysis then rejects. The table, the routes, the route parameter and the permissions keep "resource".
- **An office file that the detector calls an archive is opened, not refused.** Measured on PHP 8.4: `finfo` reports a `.docx` by its office type only when `[Content_Types].xml` is stored before `_rels/.rels`, and reports `application/zip` otherwise. Refusing those would refuse real documents from tools that write the parts in another order. So for a `.docx`, `.xlsx` or `.pptx` whose detected type is the office type or `application/zip`, `OfficeDocument::problem()` decides, and the stored type is the office type. An archive under any other name is refused as before.
- **Availability is an enum** (`App\Enums\ResourceAvailability`), with the list filter as a scope on the model, in place of a domain class.
- **The library permissions are not part of a support visit**, like the course permissions. Decision 7 said the opposite before the existing rule was read.
- **`can.change` on the resource page** tells the page that the viewer is one of the people who may change the resource, so only they are shown why a file was refused.
- **A form larger than the server accepts no longer opens an error page.** Found in the browser with a 3 MB file against Herd's 2 MB limit: the request is stopped before any controller and before the session starts, so no field error can be flashed, and Inertia opened its error overlay. The server now answers an Inertia request with the same `413` message it gives a background request, and `useTooLargeToast` (mounted with the toasts) shows it and leaves the form as it was. This covers every Inertia form, not only the library's.
- **The resource page reloads itself while a file is being checked**, every three seconds, so "being checked" turns into a download without a reload. The logo upload does the same.
- **The tag input moved to `components/form/`**, because the conventions forbid one feature importing from another and resources need it as courses do.
- **The rights-note message says "how your organization may use it"**, not "how it is licensed": the library's own text does not use that word (RES-10).

## Risks / Trade-offs

- [The detector's answer for a format differs between PHP builds] → The first task records what it reports for real sample files locally and in CI; the unit tests build their own sample files, so a difference fails a test and not a teacher's upload.
- [A legitimate office file is refused] → The message names the accepted formats and says the file may contain macros; saving it as PDF is the way out.
- [Hosting accepts less than 25 MB] → PHP drops the upload and the form reports the limit. The README states the three settings to raise; the limit is one configuration value.
- [Deleting a resource is allowed even though lessons will later refer to resources] → Nothing refers to one yet. The attachments change adds the "in use" rule together with the reference.
- [Both this change and the accounts work add permissions, navigation entries and strings] → Additions on different lines of the same files; the second to merge keeps both sides. The generated permission-matrix tests show a missed case.
- [The accounts work adds a second factor to privileged users in tests] → These tests sign in through the same helpers as the existing course tests, so they change with them.

## Migration Plan

1. Deploy and migrate: three new tables, no data to convert.
2. Run `lms:sync-permissions` so existing organizations' roles get the three permissions.
3. Raise the upload limits on the server before announcing the library.
4. Rollback: the down migration drops the three tables and empties `attached_at` on the files that were uploaded as resources, so the cleanup removes them. The `resource` file purpose stays in the code until it has, because the remaining file records still name it.

## Open Questions

- Whether 25 MB and this list of formats suit the first organizations. Both are one place in the code and configuration.

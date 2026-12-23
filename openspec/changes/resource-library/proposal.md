# Proposal

## Why

Teachers can write lessons, but an organization has nowhere to keep the documents, links and book references it teaches from. Sub-task 2.5 of `docs/project-delivery-phases.md` asks for a resource library (RES-01 to RES-06, RES-10). This change builds the library. Attaching its resources to lessons is the second half of 2.5 and follows as its own change, because it also has to pin resources into published course versions.

## What Changes

- **A resource library for each organization**, reached from "Resources" in the navigation.
- **Three kinds of resource** (RES-01): an uploaded file, a web link, and a catalog reference (a book or other item that is found by its ISBN or catalog number, with no file).
- **Details on every resource** (RES-02): title, author or source, description, language, tags, who it is for, a rights note, and per version a version label, a publication date and an ISBN or catalog number.
- **Accepted file formats and size** (RES-06): PDF, Word (.docx), Excel (.xlsx), PowerPoint (.pptx), plain text, CSV, and PNG, JPEG and WebP images, up to 25 MB. Office documents are opened and refused when they contain macros. Every file goes through the existing check (quarantine, malware scan) before anyone can download it, and is always sent as a download, never shown in the page.
- **Search and filters** (RES-04): search by title, author and ISBN or catalog number; filter by type, language, tag, availability and "added by me".
- **Superseding** (RES-05): a resource gets a new version (a new file, a new address, or a new edition) with a note on what changed. Earlier versions stay listed with who added them and when, and staff can still download their files.
- **Rights** (RES-10): the upload form says that uploading a file gives no right to share it, a rights note is required for an uploaded file, and nothing in the library calls a resource free to share.
- **Three permissions:** "View the resource library", "Add resources" (add, and change the ones you added) and "Manage resources" (change any).
- **Archiving, restoring and deleting** a resource, with every change audited.
- **Edit conflicts:** the details form and the supersede form use the change counter added in 2.4, so two people cannot overwrite each other.

Not in this change:

- **Attaching resources to lessons**, and the "course" filter of RES-04 that depends on it. That is the next change.
- **Attaching to programs, courses, modules, batches and sessions** (the rest of RES-03). Batches and sessions do not exist yet (Phase 3).
- **Embedded provider references** (the fourth kind in RES-01). They are video embeds and arrive with sub-task 2.6.
- **RES-12 to RES-16** (licence expiry, view-only delivery, resumable uploads, a separate file origin, document accessibility checks). They are outside sub-task 2.5.
- **An organization-wide rights policy text.** It would be an organization setting, and organization settings are being changed by the accounts work.

## Capabilities

### New Capabilities
- `resource-library`: the organization's library of files, links and catalog references: who may see and change it, what a resource holds, which files are accepted, how resources are found, superseded, archived and deleted, and what is said about rights.

### Modified Capabilities

None. The upload checks, quarantine, signed downloads and cleanup of `file-storage` apply to resource files as they stand.

## Impact

- **Database:** new tables `resources`, `resource_versions` and `resource_tags`. No existing table changes.
- **Backend:**
  - a new file purpose (`resource`) with its formats, limit and download rule;
  - a check inside office documents;
  - image re-encoding decided by a file's type instead of by its purpose alone;
  - Actions, a policy, form requests and page data for resources;
  - three permissions and their role defaults;
  - six audit actions;
  - the tag lookup that courses use, shared with resources.
- **Frontend:** `resources/js/features/resources/`, five pages under `pages/resources/`, a navigation entry, and strings in English and Bangla.
- **Operations:** the web server and PHP must accept 25 MB uploads (`upload_max_filesize`, `post_max_size`, and the server's body limit). Local Herd defaults are lower and are documented in the README.
- **Seeder:** three demo resources, one of each kind.
- **Tests:** Action, HTTP and domain tests, authorization-denied cases, and the isolation suite's fixtures for the new routes and tables.
- **Docs:** `docs/architecture.md`, `README.md`, and a note in `docs/project-delivery-phases.md` that 2.5 is delivered in two changes.
- **Accounts work in progress (Phase 1.3):** no shared tables, routes or pages. Both changes add cases to the permission list, entries to the navigation and strings to the language files, so whichever merges second resolves those by keeping both sides.

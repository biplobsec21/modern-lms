# Proposal

## Why

A lesson's body is plain text today, so a teacher cannot write a heading, a list, a table, a formula or show a picture. Phase 2 sub-task 2.3 gives lessons formatted content that is safe to store and show (CRS-06, CRS-21) and helps the author keep it accessible while writing (A11Y-09). It comes now because lifecycle and versioning (2.4) should version the real content format, not plain text that is about to be replaced.

## What Changes

- **Rich text as a structured document.** Formatted text is stored as a structured document, never as HTML. Only a fixed list of parts is allowed: paragraphs, headings (levels 2 to 4), lists, quotations, code blocks, tables with header cells, images, formulas, links, and bold, italic, code, subscript, superscript and "language of this text".
- **Cleaned when saved and again when shown.** Anything not on the list is removed on save. The same cleaning runs every time a document is read, and the page builds its elements from the document parts, so stored content is never interpreted as markup.
- **An editor with a keyboard-operable toolbar**, replacing the plain text box on the lesson form. Pasted content keeps only what is allowed.
- **Images in lessons.** An editor uploads PNG, JPEG or WebP images through the existing file foundation: quarantined, scanned, re-encoded, shown only after they are clean, and only to people who may view the course. Inserting an image asks for alternative text or a "decorative" mark.
- **Formulas.** Written as LaTeX, stored as LaTeX, shown as MathML, never as a picture of an equation (CRS-21).
- **Accessibility check while authoring.** A panel beside the editor lists problems as the author writes: images without alternative text, link text such as "click here", skipped or empty headings, tables without header cells, formulas that cannot be read. The same report is shown to editors on the lesson page. It never blocks saving.
- **Existing lesson text is kept.** Each lesson body written so far becomes a document with one paragraph per line.
- **BREAKING (internal):** `lessons.body` changes from text to a JSON document, and the `body` page prop changes from a string to a document. Nothing outside this repository reads either.

Not in this change:

- **Lesson attachments.** The phase list names them under 2.3, but RES-03 makes lesson attachments library resources. Building a separate upload list here would be built twice, so attachments arrive with the resource library (2.5), which also owns document formats (RES-06).
- Video embeds and transcripts (2.6), templates (2.7), revision history and edit locking (2.4), importing HTML (Phase 8).
- Rich text anywhere other than the lesson body. Instructor guidance, descriptions and summaries stay plain text.

## Capabilities

### New Capabilities

- `rich-text`: the structured document used for formatted text: what it may contain, how it is cleaned when saved and when shown, its limits, how links, tables, formulas and language marks behave, how it is edited, and the accessibility check run on it (CRS-21, A11Y-09).
- `lesson-content`: what a lesson's body holds and who can put it there and see it: the rich-text body, the images inside it from upload to cleanup, and the accessibility report shown to the lesson's editors (CRS-06).

### Modified Capabilities

- `course-outline`: the "Lessons" requirement says a lesson has a plain-text body; it becomes a rich-text body.

## Impact

- **Database:** `lessons.body` becomes a JSON column (existing text converted, reversible). One new organization-owned table linking lessons to the image files they use, with composite foreign keys.
- **Backend:** a new `App\Domain\RichText` (allowed parts, cleaner, limits, accessibility check); a new file purpose for lesson images with its size limit and download rule; the lesson Actions clean the body and keep the image links; new JSON endpoints for image upload, image status and the draft accessibility check; the lesson page props carry the document, its image links and its report.
- **Frontend:** a shared rich-text editor and a separate lightweight viewer under `resources/js/components/rich-text/`; the lesson form and lesson page use them. The editor is loaded only on the create and edit pages.
- **New frontend dependencies:** Tiptap 3 (`@tiptap/core`, `@tiptap/react`, `@tiptap/pm`, `@tiptap/starter-kit`, `@tiptap/extension-heading`, `@tiptap/extension-table`, `@tiptap/extension-subscript`, `@tiptap/extension-superscript`) and `katex` for formulas. No new PHP dependency.
- **Shared files with the in-flight `accounts-and-authentication` change:** both add a case to `FilePurpose`, a rule to `MediaFilePolicy`, a limit in `config/lms.php`, routes and language strings. All are additions in different places; neither changes the other's tables, specs or behaviour.
- **Local environment:** PHP on this machine accepts uploads up to 2 MB. Lesson images allow 5 MB, so the Herd upload limit has to be raised to try large images locally. A request over the server limit gets a clear "too large" message either way.
- **Docs:** `docs/architecture.md`, `docs/frontend-conventions.md`, and a note in `docs/project-delivery-phases.md` that attachments moved to 2.5.

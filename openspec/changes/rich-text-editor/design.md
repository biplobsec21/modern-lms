# Design

## Context

See `proposal.md` for the motivation. What the approach has to fit:

- **Lessons today.** `lessons.body` is a nullable `TEXT` column, validated as a string of at most 20,000 characters, edited in a `<textarea>` inside an Inertia `<Form>` and shown by `lesson-body-card.tsx` as text with line breaks. The audit entry records the body only as "changed" (`OutlineRecords::LESSON_LONG`).
- **Files foundation.** `StoreUpload` checks an upload and stores it as pending; `CheckStoredFile` scans it, re-encodes images and makes it clean; `MediaFilePolicy::download` decides who may fetch it; `FileUrls::download` issues signed links that live 4 to 5 minutes; `lms:files:prune` deletes clean files whose `attached_at` is empty after 24 hours. Nobody, the uploader included, can fetch a file that is not clean. The only purpose so far is the organization logo.
- **Who may do what.** `CoursePolicy::update` decides who edits a course's outline; `CoursePolicy::view` decides who reads lessons. Learners cannot read lessons yet (that is 2.8).
- **Rules in force.** Business rules in Actions and Domain classes; tenant tables carry composite foreign keys; no raw `DB::table()` on tenant tables in app code; URLs and props use `public_id`; every form field goes through `components/form/field.tsx`; strings live in `lang/en.json` and `lang/bn.json`.
- **Spec guidance.** OPS-08 recommends a ProseMirror-based editor that stores JSON, rendered on the server through an allow-list.
- **No JavaScript test runner** exists in the project. Frontend behaviour is checked in the browser.
- **Other work in flight.** `accounts-and-authentication` (3 of 38 tasks) will add a profile-photo file purpose. It does not touch lessons, courses or rich text.

## Goals / Non-Goals

**Goals:**

- One definition of what a document may contain, enforced on the server, that later consumers (question text, announcements) can reuse.
- No path by which stored content is interpreted as markup.
- A reader's page that does not download the editor.
- Accessibility rules written once.

**Non-Goals:**

- HTML output on the server (emails, PDF, export). Nothing needs it yet; it can be added on the same document when something does.
- Cleaning imported HTML with `symfony/html-sanitizer` (OPS-08). That belongs to imports in Phase 8. Pasted HTML never reaches the server: the editor turns it into a document first.
- Collaborative editing, comments, track changes.
- Client-side image resizing or cropping.
- Keeping images for old versions of a lesson. Revision history is 2.4; see the risk below.

## Decisions

### 1. Tiptap 3 as the editor, its JSON as the stored format

Tiptap is the maintained React binding for ProseMirror, which OPS-08 names. The document is the editor's JSON: `{ type: 'doc', content: [...] }`, where each part has a `type`, optional `attrs`, optional `marks` and optional `content`.

All Tiptap packages are pinned to the same 3.x version. Every package the code imports is declared in `package.json`, including `@tiptap/core` and `@tiptap/pm` (the course builder taught this: an undeclared package that another one brings along breaks on the next update).

`StarterKit` is configured down to the allowed list: strike and underline off (underline is mistaken for a link), link without auto-open while editing and without turning a typed address into a link (its text would be its own address, which the accessibility check reports). The heading is `@tiptap/extension-heading` extended with its own paste rules, because the kit's heading cannot be told to store a pasted level 1 as level 2 and levels 5 and 6 as level 4.

The editor adds no shortcut for the link dialog: Mod-K, the usual one, already opens the application's search. Alt-F10 moves from the text to the toolbar, and Enter on a selected image or formula opens its dialog.

*Alternatives:* Lexical (not ProseMirror, weaker table support); storing sanitised HTML (CRS-21 asks for a structured document, and HTML makes every render a sanitising problem); Markdown (no tables with header semantics, no language marks, formulas need extensions anyway).

### 2. The allow-list and the cleaner are our own Domain code

`App\Domain\RichText`:

- `DocumentSchema`: the allowed part types, the marks, and for each the allowed attributes with a rule per attribute (heading `level` 2 to 4; link `href`; language `code`; image `file`, `alt`, `decorative`, `width`, `height`; formula `latex`; table cells take no attributes).
- `DocumentCleaner::clean(array $input): ?array`: returns a document that holds only allowed things, or `null` when nothing is left. Unknown parts go with their content, unknown marks go and the text stays, heading levels are clamped, links with a bad address lose the link mark, spans are dropped, a part in a place it may not be (a table row outside a table) is dropped.
- `DocumentRules`: the limits (100,000 characters, 3,000 parts, depth 20, 20 columns, 100 rows, 1,000 characters of LaTeX, 300 of alternative text). Over a limit throws `DocumentTooLarge`; input that is not a document throws `InvalidDocument`. Limits refuse; they never trim.
- `DocumentText`: the plain text of a document, and `fromPlainText()` (one paragraph per line) for the migration and the seeder.
- `DocumentImages`: the file identifiers a document refers to.

The web address rule that `OutlineRules::assertLink` already has moves to `App\Domain\RichText\LinkAddress`, and `assertLink` calls it, so the rule exists once. Links in a document also accept `mailto:`. (`App\Domain\Support` is the support-access domain, not a shared folder, so the rule does not go there.)

*Why not `ueberdosis/tiptap-php`:* its schema step passes unknown part types through unchanged, it has no rule per attribute, and its strength is turning a document into HTML, which we do not need. A cleaner of about 300 lines with a unit test per rule is easier to trust than a library configured to behave like one.

### 3. Cleaned on write in the Action, cleaned on read in the Data class

`CreateLesson` and `UpdateLesson` call the cleaner and store its result. `LessonDetails` calls it again before the body becomes a prop. The second pass is what makes a later tightening of the list take effect on old content without a data migration, and it covers anything written past the Action.

The page never receives markup. The viewer (decision 8) maps each part type to a React element and ignores types it does not know, which is a third, independent allow-list in the browser.

### 4. `lessons.body` becomes a JSON column in one migration

Steps: add `body_document` (`json`, nullable); convert each lesson that has text with `DocumentText::fromPlainText()`; drop `body`; rename `body_document` to `body`. `down()` does the reverse with `DocumentText::of()`, so formatting is lost on rollback and text is not.

The name stays `body`, so the model, the audit snapshot and the tests keep their vocabulary. `Lesson` casts it to an array. The migration reads and writes rows with the query builder, which is allowed in `database/` (the code scan covers app code), chunked by id.

`json` is `LONGTEXT` with a validity check on MariaDB 11.4 and a native type on MySQL 8.4. MySQL reorders object keys; nothing depends on key order.

The audit snapshot holds the body's canonical JSON string, so "changed" is still detected and still recorded without the content.

### 5. Images are parts that point to a stored file, never to an address

An image part holds `file` (the media file's `public_id`), `alt`, `decorative`, and `width` and `height` as the browser measured them at insert time (used only to reserve space; the cleaner accepts whole numbers from 1 to 10,000).

A new table records which lesson uses which file:

`lesson_images (id, organization_id, lesson_id, media_file_id, created_at, updated_at)`, unique `(lesson_id, media_file_id)`, unique `(organization_id, id)`, with `foreignForOrganization('lesson_id', 'lessons')` and `foreignForOrganization('media_file_id', 'media_files')`. Model `LessonImage` uses `BelongsToOrganization`.

The table exists because the download rule needs "which lessons use this file" and JSON cannot be searched portably. It is many-to-many on purpose: copying lessons (2.7) and versions (2.4) will point more than one lesson at the same file.

`App\Support\Courses\LessonImages` (Support, like `OutlineRecords`, so the audit architecture test is not asked to exempt it):

- `resolve(User $actor, Organization $organization, ?Lesson $lesson, array $document)`: the `MediaFile` for every identifier in the document. Each must have the purpose `LessonImage`, must not be infected or rejected, and must be already linked to this lesson, or uploaded by the actor, or linked to a lesson of a course the actor may view. Anything else throws `LessonImageNotUsable`, which the controller maps to a field error on `body`. More than 30 throws `OutlineLimitExceeded`.
- `sync(Lesson $lesson, Collection $files)`: inserts missing links, deletes dropped ones, sets `attached_at` on newly linked files, and clears `attached_at` on files that no lesson links any more.
- `release(Collection $lessons)`: the same clearing for `DeleteLesson`, `DeleteModule` and `DeleteCourse`, called before the lessons go.

Clearing `attached_at` hands the file to the existing cleanup; no new deletion code.

*Alternative:* storing a URL in the image part. Refused: links expire, the address would leak storage layout, and an external address would let a lesson load content from anywhere.

### 6. A new file purpose

`FilePurpose::LessonImage`: folder `lesson-images`; PNG, JPEG, WebP; limit `lms.files.limits.lesson_image` = 5 MB; re-encoded; at most 4,096 pixels; inline display allowed; clean handler `App\Support\Files\NoCleanFileAction` (a lesson uses the file by reference, so nothing happens when it turns clean).

`MediaFilePolicy::download` for this purpose: the uploader, while no lesson links the file; otherwise anyone who passes `CoursePolicy::view` for the course of at least one lesson that links it.

The in-flight accounts change adds its own case to the same `match` blocks. The two cases do not interact; whichever merges second keeps both.

### 7. Three JSON endpoints beside the lesson routes

All under `/{organization}/courses/{course}/`, called with Inertia's `useHttp` (already used by the two-factor setup):

| Route | Who | Does |
|---|---|---|
| `POST lesson-images` | `CoursePolicy::update` | `StoreUpload` with the new purpose. Answers `{ id, state: "pending" }`, or 422 with the translated reason. |
| `GET lesson-images?ids[]=` | `CoursePolicy::view` | For up to 30 ids: `ready` with a fresh link, `pending`, `refused`, or `unavailable` for anything the caller may not see or that does not exist. One answer shape for "not yours" and "not there". |
| `POST lessons/check` | `CoursePolicy::update` | Cleans a draft document and returns the accessibility report (decision 9). Throttled. |

The editor polls the status route every 2 seconds, slowing to 10, while it holds pending images, and stops after 2 minutes with "still being checked". It asks again when an `<img>` fails to load, which is how an expired link is refreshed during a long editing session.

A request larger than the server accepts never reaches Laravel's validation. The upload answers 413 with the same "too large" message, and the editor checks size and pixel dimensions before sending so the common case never leaves the browser.

The lesson page props gain `images`: a map from file identifier to `{ state, url }`, built once per page by `LessonDetails` for the files the viewer may see.

### 8. Viewer and editor are separate components

`resources/js/components/rich-text/`:

- `rich-text-view.tsx` and one small component per part type. No Tiptap import. Links get `target="_blank"`, `rel="noopener noreferrer"` and a visually hidden "(opens in a new tab)", as the external-link lesson already does. Language marks become `<span lang dir>`. Tables render `<th scope="col">` in a header row and `<th scope="row">` for a header cell elsewhere.
- `rich-text-editor.tsx`, loaded with `React.lazy` from the lesson form, so only the create and edit pages download Tiptap. It writes the document as JSON text into a hidden form field; `SaveLessonRequest` decodes it. That keeps the Inertia `<Form>` as it is.
- `toolbar/`: `role="toolbar"`, one tab stop, arrow keys between controls, `aria-pressed` on toggles, built from the existing `ui/` buttons and dialogs. A control that does not apply is `aria-disabled`, not `disabled`, so the arrow keys still reach it and the tab stop stays put. Dialogs return focus to the editor on close (the course builder's `returnFocusTo` pattern).
- Image and formula are custom Tiptap nodes with React node views, so their JSON shape is ours and matches decision 2 exactly.

The editor's list of extensions and `DocumentSchema` describe the same thing in two languages. To catch drift, one document that uses every allowed part and mark is exported from the editor during the build and committed as `tests/Fixtures/RichText/every-part.json`; a PHP test asserts that the cleaner keeps every part, every mark and all the text of it, and that cleaning the result again changes nothing. (The editor's raw export carries default attributes the server does not store, such as a cell's span of 1, so "unchanged" would be the wrong test.)

### 9. The accessibility check is PHP, used live through an endpoint

`App\Domain\RichText\AccessibilityCheck::run(array $document): list<Issue>`. An `Issue` has a `code`, the path to the part (a list of indexes) and a short excerpt. The rules are those in the spec. Generic link phrases are a list per language in `config/lms.php` (English and Bangla to start).

One implementation serves three places: the draft endpoint while typing (the editor waits 1.5 seconds after the last change and drops answers to older requests), and the lesson page and edit page for the stored body. For those two, `LessonDetails` adds an issue for each image whose file was refused.

Messages are translated on the server. The panel is a list of buttons; choosing one selects the part at the issue's path. A polite live region announces the count when it changes.

*Alternative:* writing the rules in TypeScript for instant feedback. Refused: the rules would exist twice, and the report on the lesson page needs them on the server regardless. A short delay is acceptable for a check that runs after a pause.

### 10. Formulas: LaTeX in, MathML out, with KaTeX

There are two formula parts, because a part is either inside a line or a block of its own: `formula` (in a line of text) and `formulaBlock` (on its own line). Each holds `latex`. The browser renders it with `katex.renderToString(latex, { output: 'mathml', throwOnError: true, trust: false, strict: 'ignore', maxExpand: 1000 })`. MathML output needs no KaTeX stylesheet or fonts. With `trust: false`, commands such as `\href`, `\url`, `\includegraphics` and `\htmlClass` do nothing. A parse error is caught and the source is shown marked as unreadable.

`katex` is imported only by the formula component, behind `React.lazy`, so a lesson without formulas never downloads it.

The KaTeX output string is the one place where the page sets inner HTML, inside one component, from a string the library generated and escaped. Nothing from the document reaches it except through KaTeX's parser.

The official `@tiptap/extension-mathematics` is not used: its declared KaTeX range (up to 0.18) is behind the current release (0.19), and its JSON shape would be its own instead of the one in decision 2. A formula part is a small custom node, like the image.

The accessibility check cannot run KaTeX on the server. "A formula that cannot be read" is reported for empty source and unbalanced braces on the server; a parse failure seen by the editor is added to the panel in the browser.

### 11. No new permission, feature flag or audit action

Editing a body is editing a lesson, already covered by `CoursePolicy::update` and recorded as `lesson.updated` with the body as "changed". Uploads are recorded by the files foundation when they are refused. Rich text is part of core authoring, so it has no flag.

### 12. Demo data and local setup

The demo lessons had no bodies. One of them, "Workshop rules", gets a heading, a list, a table and formulas so the viewer has something to show. No demo image: that would need bytes in the repository and a scan during seeding.

`README.md` gains a line on raising Herd's upload limit above 2 MB to try large images.

## Risks / Trade-offs

- [The editor and the server disagree on what is allowed] → The fixture test in decision 8, and the server always has the last word: content the editor allows and the server does not is removed on save, which the author sees after saving.
- [An author's content is removed silently on save] → Only parts the editor cannot produce are removed, so it happens to crafted requests, not to ordinary editing. Limits and unusable images refuse with a field error instead.
- [MathML rendering depends on the browser and its fonts] → All current browsers implement MathML Core. Quality differs slightly; correctness and screen reader access do not. Checked in the browser task.
- [Bundle size: Tiptap and ProseMirror add roughly 150 KB compressed] → Loaded only on the lesson create and edit pages; the reader's page gets only the small viewer.
- [Signed image links expire after 5 minutes] → Images already displayed stay displayed. The editor refreshes a link when an image fails to load. The lesson page gets fresh links on every visit.
- [2.4 will add revision history, and an image removed from the current body may still be needed by an old revision] → The link table is many-to-many, so 2.4 can link revisions too. Until then an image removed from a lesson is cleaned up after a day, which is the documented behaviour.
- [A check takes a moment, so an author who saves immediately sees "being checked"] → The lesson page says so in place of the image and shows it on the next visit once clean.
- [Local uploads above 2 MB fail until Herd's limit is raised] → Clear message from the editor before sending, and from the server; documented.
- [Paths in the accessibility report point at the wrong part if the document changed since the check] → Answers to superseded requests are dropped, and a path that no longer resolves leaves the cursor where it is.

## Migration Plan

1. Deploy the code and run the migration. It converts existing lesson bodies in place; on this project that is demo and test content only.
2. Rollback: `migrate:rollback` turns each document back into plain text (formatting, images and formulas are lost, text is kept) and drops `lesson_images`; lesson image files become unused and are cleaned up.
3. The `lms.files.limits.lesson_image` value needs the web server and PHP upload limits to be at least as large in each environment.

## Open Questions

- Whether instructor guidance should also become rich text. It can use the same editor later without changing the document format.
- Which generic link phrases to list for Bangla beyond the first few. The list is configuration and can grow.

# Tasks

## 1. Document rules

- [x] 1.1 Add `App\Domain\RichText` with `DocumentSchema`, `DocumentCleaner`, `DocumentRules`, `DocumentText`, `DocumentImages`, `LinkAddress`, `InvalidDocument` and `DocumentTooLarge` (design decision 2). Make `OutlineRules::assertLink` use `LinkAddress` for its web address rule.
  Verify with `tests/Unit/Domain/RichText/DocumentCleanerTest.php` and `DocumentRulesTest.php`:
  - every scenario of "Documents are cleaned when saved", "Headings", "Links", "Tables", "Language of parts" and "Images in a document" in `specs/rich-text/spec.md`;
  - a document made only of allowed parts comes back unchanged, and an empty one comes back as `null`;
  - each limit (characters, parts, depth, columns, rows, LaTeX length, alternative text length) is refused one over and accepted at the limit;
  - `fromPlainText()` gives one paragraph per line and `of()` gives the text back;
  - `tests/Unit/Domain/Courses/OutlineRulesTest.php` still passes.
- [x] 1.2 Add `App\Domain\RichText\AccessibilityCheck` and `Issue`, the generic link phrases in `config/lms.php`, and the issue messages in both language files (design decision 9).
  Verify with `tests/Unit/Domain/RichText/AccessibilityCheckTest.php`:
  - every scenario of "Accessibility check", one test per rule, each asserting the code and the path;
  - a file name as alternative text, an empty heading, a link whose text is its own address and an empty formula are each reported;
  - a Bangla generic phrase is reported;
  - every issue code has a message in `lang/en.json` and `lang/bn.json`.

## 2. Storage

- [x] 2.1 Add the migration that turns `lessons.body` into a JSON document (design decision 4), the array cast on `Lesson`, the factory state, the audit snapshot as canonical JSON, and the demo lesson bodies (design decision 12).
  Verify:
  - `herd php artisan migrate`, `migrate:rollback --step=1` and `migrate` run clean on `dev_lms`, and a lesson's text survives the round trip;
  - a test covers both scenarios of "Existing lesson text is kept";
  - `tests/Feature/Demo/DemoUserSeederTest.php` passes and one demo lesson holds a heading, a list, a table and a formula;
  - `tests/Feature/CourseOutline` passes with bodies written as documents.
- [x] 2.2 Add `lesson_images` with its model and factory, `FilePurpose::LessonImage`, its limit, `NoCleanFileAction`, and the download rule in `MediaFilePolicy` (design decisions 5 and 6).
  Verify:
  - `herd php artisan test tests/Feature/Tenancy/SchemaIsolationTest.php` passes;
  - a test finds the database refusing a link between a lesson and a file of different organizations;
  - policy tests cover every scenario of "Who sees lesson images", including the uploader of an unlinked file, another editor, a member without course view and another organization;
  - the existing file tests in `tests/Feature/Files` pass.

## 3. Lesson Actions and endpoints

- [x] 3.1 Add `App\Support\Courses\LessonImages` and `LessonImageNotUsable`; make `CreateLesson` and `UpdateLesson` clean the body, resolve its images and keep the links; make `DeleteLesson`, `DeleteModule` and `DeleteCourse` release images (design decisions 3 and 5).
  Verify with `tests/Feature/LessonContent/LessonBodyActionsTest.php`:
  - scenarios "Crafted request", "Body too long", "Own upload", "Copied from another lesson", "Another organization's image" and "Unknown image";
  - a 31st image is refused;
  - all three scenarios of "Images no longer used", ending with `lms:files:prune` deleting the unused file and keeping the shared one;
  - one `lesson.updated` entry says the body changed and holds none of its content; saving the same body again records nothing;
  - `herd php artisan test tests/Arch` passes without a new exception.
- [x] 3.2 Add the upload, status and draft-check endpoints with their requests and routes, decode the body in `SaveLessonRequest`, and add `body`, `images` and `issues` to `LessonDetails` (design decisions 7 and 9). Regenerate the Wayfinder helpers.
  Verify with `tests/Feature/LessonContent/LessonImageHttpTest.php` and `LessonContentHttpTest.php`:
  - every scenario of "Uploading lesson images" (the pending-then-clean one with `FakeFileScanner`) and "Images that are not clean";
  - the status route answers `unavailable` both for another editor's unlinked upload and for an id that does not exist;
  - an assessor and a learner are refused on upload and on the draft check; a learner is refused on status;
  - both scenarios of "Accessibility report for a lesson": the editor's props hold the issues and the assessor's do not;
  - the lesson page props hold a cleaned body even when the stored body holds a part that is not allowed.
- [x] 3.3 Add the new routes, table and file purpose to the isolation fixtures in `tests/Feature/Tenancy`.
  Verify `herd php artisan test --group=isolation` passes, with the three new routes in the sweep and a lesson image of the other organization answered "not found".

## 4. Viewer

- [x] 4.1 Add the document types and `components/rich-text/rich-text-view.tsx` with one component per part, the lazy formula component with `katex`, and the image component with its three states (design decisions 8 and 10). Use it in `lesson-body-card.tsx`. Add the strings to both language files.
  Verify:
  - `npm run types:check` and `npm run check` pass;
  - in the browser, the demo lesson shows its heading, list, table with column headers and formula as MathML, and a document whose paragraph is `<script>alert(1)</script>` shows those characters;
  - the built lesson page chunk contains no Tiptap code, and `katex` is in a chunk of its own.

## 5. Editor

- [x] 5.1 Add the Tiptap packages and `components/rich-text/rich-text-editor.tsx` with the keyboard-operable toolbar for marks, headings, lists, quotation, code block, rule, link, table and language (design decisions 1 and 8). Load it lazily from the lesson form through a hidden field.
  Verify in the browser, using the keyboard only:
  - both scenarios of "Editing by keyboard";
  - the scenario of "Pasted content keeps only what is allowed";
  - a new table starts with header cells; a link dialog refuses a `javascript:` address;
  - a lesson saved from the form shows the same content on the lesson page.
- [x] 5.2 Add the image node, the upload dialog that asks for alternative text or "decorative", the size and dimension check before sending, and the status polling (design decisions 5 and 7).
  Verify in the browser:
  - both scenarios of "Alternative text is asked for";
  - scenario "Image uploaded": the placeholder becomes the image without a reload;
  - an SVG and an oversized image are each refused with the reason shown;
  - an assessor's lesson page shows the saved image with its alternative text.
- [x] 5.3 Add the formula node and its dialog with a live preview and an error for source that cannot be read (design decision 10).
  Verify in the browser that an inline and a block formula are inserted, edited by keyboard and shown as MathML after saving, and that unreadable source shows the error in the dialog.
- [x] 5.4 Add the accessibility panel beside the editor, fed by the draft-check endpoint, and the stored report on the lesson page and edit page (design decision 9).
  Verify in the browser all three scenarios of "The check runs while authoring", and that the lesson page shows the report to an editor and not to an assessor.
- [x] 5.5 Export a document that uses every allowed part and mark from the editor to `tests/Fixtures/RichText/every-part.json` and add the test that the cleaner keeps every part, mark and all the text of it (design decision 8).
  Verify `herd php artisan test tests/Unit/Domain/RichText` passes.

## 6. Documentation and final checks

- [x] 6.1 Describe rich text in `docs/architecture.md` (the document, the cleaner, the two cleaning points, lesson images, how a new consumer uses it) and in `docs/frontend-conventions.md` (viewer and editor, lazy loading, the one place inner HTML is set). Note in `docs/project-delivery-phases.md` that lesson attachments moved to 2.5, and in `README.md` the local upload limit.
  Verify each file names the classes and paths as they exist in the code.
- [x] 6.2 Run the final checks.
  Verify:
  - `herd php vendor/bin/pint --dirty --test` and Larastan on `app database routes` pass;
  - `herd php artisan test tests/Unit/Domain tests/Feature/LessonContent tests/Feature/CourseOutline tests/Feature/Courses tests/Feature/Files tests/Feature/Demo tests/Feature/Tenancy tests/Arch` passes;
  - `npm run check`, `npm run types:check` and `npm run build` pass;
  - `lang/en.json` and `lang/bn.json` have the same keys;
  - `openspec validate rich-text-editor --strict` passes;
  - throwaway accounts and test lessons made for the browser checks are removed from `dev_lms` and `herd php artisan lms:audit:verify` reports the histories intact.

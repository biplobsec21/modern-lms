# Frontend conventions

Stack: Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui (`resources/js/components/ui`), Wayfinder routes. Target: WCAG 2.2 AA for learners with varying digital literacy.

## Adding a page

1. Create `resources/js/pages/<area>/<name>.tsx` and render it with `Inertia::render('<area>/<name>')`.
2. The layout is chosen by page name in `resources/js/app.tsx` (`auth/*`, `no-organization` and `organizations/unavailable` → auth layout, `settings/*`, `organizations/settings`, `organizations/support-access`, `organizations/features` and `organizations/periods/*` → app + settings layout, everything else → app layout). Do not set a layout component on the page; pass layout props only (`Page.layout = { breadcrumbs: [...] }`).
3. Start the page with `<Head title={t('...')} />` and one `<h1>` (see `pages/dashboard.tsx`).
4. Link with Wayfinder route helpers (`@/routes/...`), never hard-coded URLs.
5. Before pushing: `npm run check`, `npm run types:check`, `npm run build`.

## Accessibility rules for every page

- **One `<h1>`** that names the page (use `className="sr-only"` if the design has no visible title). Headings below it go in order, no skipped levels.
- **One `<main>`**, and it comes from the layout (`<MainContent>` in `components/a11y/main-content.tsx`, id `main-content`). Pages never render their own `<main>`. A new layout must render exactly one `<MainContent>` and keep navigation, headers and breadcrumbs outside it.
- **A unique `<Head title>`**. It is what gets announced on navigation.
- **Every control has a label**: `<Label htmlFor>` for inputs, `aria-label` or `sr-only` text for icon-only buttons. A placeholder is not a label. Connect errors and hints with `aria-describedby` and set `aria-invalid`. Show field errors with `<InputError>`: it announces itself (`role="alert"`) when a failed submit makes it appear.
- **No colour-only status**. Pair colour with text or an icon that has a text alternative (e.g. "Overdue", not just red).
- **Use real elements**: `<button>` for actions, `<Link>`/`<a>` for navigation. No click handlers on `<div>`.
- **Keep focus visible**. A global `:focus-visible` outline lives in `resources/css/app.css` (unlayered, so `outline-none` cannot remove it). Do not override it.
- **Motion**: `prefers-reduced-motion` is honoured globally in `app.css`. Do not add motion that conveys meaning on its own.
- Text contrast at least 4.5:1, pointer targets at least 24×24 CSS px, layouts usable at 320px wide and 200% zoom.

### Automatic behaviour (do not re-implement)

`<NavigationAccessibility>` is mounted once in `app.tsx` and provides:

- **Skip link**: "Skip to main content" is the first focusable element on every page.
- **Route announcement**: after a page change the new `document.title` is announced through a polite live region.
- **Focus**: after a page change, focus moves to `#main-content` (without scrolling, so Inertia's scroll reset/restoration still applies).

"Page change" means the Inertia `navigate` event with a different component or path. Partial reloads, form submissions that stay on the page, validation errors and query-string-only changes (filters, pagination) do **not** move focus or announce. For those, announce results yourself (a `role="status"` region or a toast). Focus is also left alone when the new page opens a dialog or the URL targets an in-page `#anchor`.

## Interface strings and translation

Two kinds of text, never mixed:

- **Interface strings** (buttons, labels, headings we write): translated with `t()`.
- **Organization-authored content** (course titles, lessons, announcements): comes from the database through page props and is rendered as-is. Never pass it to `t()` and never put it in `lang/`.

How it works: `lang/<locale>.json` holds Laravel JSON translations keyed by the English text. `HandleInertiaRequests` shares `locale`, `direction` (`ltr`/`rtl`) and `translations` (active locale merged over the fallback locale, sent as an Inertia "once" prop so it is not re-sent on each visit). `app.blade.php` sets `<html lang dir>`.

```tsx
import { useTranslation } from '@/hooks/use-translation';

const { t, locale, direction } = useTranslation();
t('Skip to main content');
t('Navigated to :title', { title });
```

Outside React components (e.g. `Page.layout = (props) => ...`) use `translate(props.translations, 'Key')` from `@/lib/i18n`.

### Adding a string

1. Add the English text as key **and** value to `lang/en.json` (keep keys sorted). `TranslationKey` is derived from this file, so `t()` with an unknown key fails `npm run types:check`.
2. Add the translation to every other `lang/<locale>.json`. A missing translation falls back to English.
3. Use `:name` placeholders for variables; never build sentences by concatenating translated fragments.
4. The same keys work in PHP: `__('Skip to main content')`.

### Adding a locale

Create `lang/<locale>.json`. If the language is right-to-left, check it is listed in `RTL_LANGUAGES` in `HandleInertiaRequests`. Use logical Tailwind utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`) in new components so RTL works. Choosing the locale per user/organization is not built yet; the app uses `config('app.locale')`.

## Theme tokens and density

The look follows `docs/design/reference-dashboard.webp`: pale grey canvas, white bordered cards, green accent, compact text. Everything is driven by tokens in `resources/css/app.css`; pages and components never hard-code colours or sizes.

| Group | Tokens / utilities | Use |
|---|---|---|
| Font | `--font-sans` (Plus Jakarta Sans, Hind Siliguri for Bengali) | Self-hosted through the Vite fonts plugin in `vite.config.ts` |
| Type scale | `text-xs` 12px, `text-sm` 13px (body), `text-base` 14px, `text-lg` 16px, `text-xl` 18px, `text-2xl` 22px, `text-3xl` 28px | `text-xs` is the floor |
| Density | `h-control` 32px, `h-control-sm` 28px, `h-control-lg` 36px, `h-row` 40px, `p-card` 16px, `p-gutter` 20px | Control heights, table rows, card padding, page gutter |
| Radius | `--radius` 12px → `rounded-sm/md/lg/xl` | Cards `rounded-xl`, controls `rounded-md` or `rounded-lg` |
| Surfaces | `background`, `card`, `popover`, `muted`, `secondary`, `accent`, `border`, `input` | Canvas, cards, quiet fills, borders |
| Brand | `primary` + `primary-foreground`, `accent-strong` | Lime button fill with dark text; dark green for links, active states, data |
| Status | `success`, `warning`, `danger`, `info` and their `*-soft` backgrounds | Text and dots use the strong colour; chips use the soft background |
| Sidebar | `sidebar`, `sidebar-foreground`, `sidebar-accent`, `sidebar-primary`, `sidebar-border` | App shell |
| Charts | `chart-1` … `chart-5` | Data colours |

Accessibility floors (these win over the design reference):

- Text is never smaller than 12px (`text-xs`).
- Pointer targets are at least 24×24 CSS px, including padding.
- Body text contrast is at least 4.5:1; large text, icons and control borders at least 3:1. `npm run check:contrast` verifies every token pair in light and dark; add a pair to `scripts/check-contrast.mjs` when you add a colour token.
- Never put white text on `primary`; always use `text-primary-foreground`.
- Status is shown with a dot **and** a word, never colour alone.
- The page must work at 200% browser zoom.

## Component architecture

Views are built from small components with one job each. Pages compose; they do not hold reusable markup or business rules (those stay on the server).

```
resources/js/
  app.tsx                 Inertia entry: layout by page name, global providers
  pages/<area>/<name>.tsx Route entry only: typed props, <Head>, layout props, composition
  layouts/                Page frames (app, auth, settings)
  components/
    ui/                   shadcn primitives (vendored, restyled). No app logic.
    form/                 Field, MobileInput, PasswordInput, SubmitButton, InputError, EditLockField
    rich-text/            RichTextView (read-only), LazyRichTextEditor; view/, editor/, toolbar/
    data/                 Display of data: PageHeader, DataTable, StatCard, StatusBadge, Figure
    app/                  App shell: sidebar, header, navigation, breadcrumbs, user menu
    common/               Small app-wide pieces: Heading, TextLink, AlertError
    a11y/                 Skip link, main landmark, route announcer
  features/<domain>/      Everything specific to one domain (auth, otp, account, users, organizations, dashboard)
    components/           Domain components (forms, cards, dialogs, sections of a page)
    hooks/                Domain hooks
    lib/                  Pure helpers (formatting, mapping)
    types.ts              Domain types (prop shapes sent by the server)
  hooks/                  Cross-cutting hooks (translation, appearance, current organization slug)
  lib/                    Cross-cutting helpers (cn, i18n)
  types/                  Shared types (shared page props, auth user, navigation)
  routes/, actions/       Generated by Wayfinder. Never edit.
```

Rules:

1. **Thin pages.** A page file reads its props, sets `<Head>` and layout props, and arranges components. When a page grows a second form, a card with its own state or a block that repeats, move it to `features/<domain>/components/`. As a guide, keep a page under about 150 lines.
2. **Dependency direction.** `pages` and `layouts` → `features` → `components` / `hooks` / `lib` / `types`. A feature never imports from another feature or from `pages`; `components/` never imports from `features/` (a shell component that needs a feature piece takes it as a prop instead of importing it). Something two features need moves down to `components/`, `hooks/` or `lib/` (e.g. `components/form/role-select.tsx` and `types/roles.ts`, used by the users and organizations features).
3. **One component per file**, kebab-case file names, named exports (`export function UserForm`). Only pages and layouts use a default export, because Inertia and `app.tsx` load them that way. No barrel `index.ts` files: import from the file itself.
4. **Typed props** with a `type ...Props` next to the component. Server prop shapes live in the feature's `types.ts` (or `types/` when shared by every page).
5. **Forms** use Inertia's `<Form>` component with Wayfinder's `.form()` helpers, and every field goes through `<Field>` (below). No hand-written `aria-describedby` / `aria-invalid` / error ids in pages.
6. **State** stays local. Lift it only as far as the nearest common parent; server data comes from page props, not from client caches.
7. **No positive `tabIndex`.** Order controls in the DOM in the order they should be reached.
8. **Every visible string through `t()`**, also inside components (`aria-label`s included).

### Form fields

```tsx
<Form {...store.form()} className="grid gap-4">
    {({ errors, processing }) => (
        <>
            <Field name="mobile" label={t('Mobile number')} error={errors.mobile}>
                <MobileInput required autoFocus />
            </Field>
            <Field
                name="password"
                label={t('Password')}
                error={errors.password}
                labelAction={<TextLink href={request()}>{t('Forgot password?')}</TextLink>}
            >
                <PasswordInput required autoComplete="current-password" />
            </Field>
            <SubmitButton processing={processing}>{t('Log in')}</SubmitButton>
        </>
    )}
</Form>
```

`Field` gives the control its `id`, `name`, `aria-invalid` and `aria-describedby` (hint, error and any extra `describedBy` ids), renders the label, hint and an announced error. A custom control used inside `Field` must accept and forward those props.

The label gets the id `<control id>-label`. A control that is not a form element (the rich-text editor's text box) cannot be named through `htmlFor`, so it points at that id with `aria-labelledby`. A control that submits through a hidden input marks the element to focus after a failed submit with `data-field-name="<name>"`; `focusFirstError` looks for it.

## Shared components

Build pages from these before writing new markup:

| Component | Path | Use |
|---|---|---|
| `PageHeader` | `components/data/page-header.tsx` | The page's single `<h1>`, description and actions |
| `StatCard` | `components/data/stat-card.tsx` | A labelled figure with hint, status and icon |
| `Figure` | `components/data/figure.tsx` | Large number with a muted minor part, read as one number |
| `StatusBadge` | `components/data/status-badge.tsx` | Dot + label status (`soft` pill or `plain`); pass `icon` in place of the dot when two statuses share a tone |
| `DataTable` | `components/data/data-table.tsx` | Compact table with toolbar, row actions, empty and loading states. `emptyAction` puts a control under the empty text ("Clear filters") |
| `Field` | `components/form/field.tsx` | Label, control, hint and announced error with the aria wiring |
| `MobileInput` / `PasswordInput` | `components/form/` | Mobile number and password controls |
| `Combobox` | `components/form/combobox.tsx` | Searchable select for long lists (time zones); submits through a hidden input |
| `useDateFormat` | `hooks/use-date-format.ts` | The only way to show dates: `dateTime`, `date`, `time` in the organization's time zone, `day` for `YYYY-MM-DD` values |
| `useFeature` | `hooks/use-feature.ts` | Whether an optional module is on in the current organization (`useFeature('ai-features')`), for showing its links and controls. The server refuses the module's routes on its own (ORG-11) |
| `SubmitButton` | `components/form/submit-button.tsx` | Submit with spinner and double-submit guard |
| Drag and drop | `@dnd-kit/react`, `@dnd-kit/helpers` | The only drag-and-drop library, used by the course builder. Every drag must also be possible with buttons (A11Y-05), and a drop and a button press must go through the same code path: compute the new order, set state, save the whole order |
| `RichTextView` | `components/rich-text/rich-text-view.tsx` | Shows a rich-text document read-only. No editor code; see "Rich text" below |
| `LazyRichTextEditor` | `components/rich-text/rich-text-editor-lazy.tsx` | The rich-text editor as a form field, downloaded when first shown; submits through a hidden input. See "Rich text" below |
| Rich-text editor | `@tiptap/core`, `@tiptap/react`, `@tiptap/pm`, `@tiptap/starter-kit`, `@tiptap/extension-heading`, `@tiptap/extension-table`, `@tiptap/extension-subscript`, `@tiptap/extension-superscript`, `katex` | The only editor library (Tiptap 3 on ProseMirror) and the only formula renderer. Every Tiptap package is pinned to the same exact version and every package the code imports is declared in `package.json`: add a package there before importing it, and move all of them together when upgrading |
| `OutcomeListEditor` | `components/form/outcome-list-editor.tsx` | An ordered list of outcome statements with add, remove and move up/down buttons; keeps each row's `id`. Used by the course and program forms |
| `TagInput` | `components/form/tag-input.tsx` | Tags as removable chips with a text input; the form keeps the list in state and submits it itself. Used by the course and resource forms |
| `Pagination` / `PaginationLink` | `components/data/` | Result range (live region) and previous/next links for a Laravel paginator (`PaginationMeta` in `types/pagination.ts`) |
| `SectionCard` | `components/data/section-card.tsx` | A page section: card with an `<h2>`, description and content |
| `DetailItem` | `components/data/detail-item.tsx` | One term/value pair inside a `<dl>` |
| `IconButton` | `components/common/icon-button.tsx` | Icon-only button or link with tooltip; the label is its accessible name |
| `ConfirmDialog` | `components/common/confirm-dialog.tsx` | Yes/no dialog for destructive actions. It has no trigger of its own: pass `returnFocusTo` so focus goes back to the control that opened it |
| `EditLockField` | `components/form/edit-lock-field.tsx` | The hidden `lock_version` field and the conflict notice of an edit form. See "Edit conflicts" below |
| `focusFirstError` | `lib/focus-first-error.ts` | `<Form onError={focusFirstError}>`: focus the first invalid field after a failed submit |

`resources/js/pages/dashboard.tsx` is the reference page. Sidebar entries are defined in `components/app/use-app-nav-sections.ts` as sections of `NavItem`s; an item with `items` becomes an expandable group. A page can put buttons in the top bar with `Page.layout = { breadcrumbs, actions }`.

New spacing token names (`--spacing-*`) must also be added to the `extendTailwindMerge` list in `resources/js/lib/utils.ts`, otherwise `cn()` cannot override them.

### Rich text

Formatted text (a lesson's body today; question text and announcements later) is a structured document, never markup. The server decides what it may hold (`App\Domain\RichText\DocumentSchema`, see "Rich text" in `docs/architecture.md`); the browser has two components for it in `resources/js/components/rich-text/`, and they are kept apart on purpose.

**Viewer: `rich-text-view.tsx`.** `<RichTextView document={body} images={images} />` turns each part it knows into a React element (`view/*`) and skips the rest, so text is always React text. It imports nothing from Tiptap. Use it on every page that only shows a document.

**Editor: `rich-text-editor.tsx`, used through `rich-text-editor-lazy.tsx`.** The editor pulls in Tiptap and ProseMirror (about 170 kB compressed), so no page imports it directly: `LazyRichTextEditor` loads it with `React.lazy` and shows a box of the same size until it is there. Check after `npm run build` that only `rich-text-editor-*.js` holds Tiptap and that pages which only read a document do not load it.

```tsx
<Field name="body" label={t('Body')} error={errors.body}>
    <LazyRichTextEditor
        defaultValue={lesson?.body ?? null}
        images={lesson?.images}
        languages={editor.languages}
        image={{ ...editor.image, upload, status }}
        onChange={documentChanged}
        controls={controls}
    />
</Field>
```

- It works inside a plain Inertia `<Form>`: the document is mirrored, as JSON text, into a hidden input named by `<Field>`, and is an empty string when there is nothing to read. The server decodes it with `App\Support\RichText\DocumentInput`. While the editor is loading, the placeholder keeps that input filled with the saved document.
- `image.upload(file)` and `image.status(ids)` belong to the feature, because the routes do: write them with `useHttp` and the feature's Wayfinder helpers (`features/course-outline/hooks/use-lesson-images.ts` is the example) and never let them reject. The limits (`maxBytes`, `maxDimension`, `maxCount`, `types`, `typesLabel`) come from the server as page props.
- `onChange(document)` is called after every change with the document as it would be stored. `controls.current.selectPath(path)` moves the selection to a part of the document, which is how a list of accessibility issues leads to the part each one is about (`features/course-outline/components/lesson-body-field.tsx` and `hooks/use-lesson-check.ts`).

Rules for working on it:

- **One list of parts.** `editor/extensions.ts` and `DocumentSchema` describe the same document. A new part or mark is added to both, to the viewer (`view/block-nodes.tsx`, `view/inline-node.tsx` or `view/mark-view.tsx`) and to `editor/stored-document.ts`, which leaves out the attributes the server does not keep. `tests/Fixtures/RichText/every-part.json` is exported from the editor and checked by a PHP test.
- **Same look in both.** The classes of every element live in `view/classes.ts`; the viewer and the editor both take them from there.
- **Inner HTML is set in one place:** `view/formula.tsx`, with the MathML string KaTeX generated. Nothing else uses `dangerouslySetInnerHTML`, the editor included: an image is a node that names a stored file (never an address) and a formula is drawn by the same viewer component.
- **KaTeX is imported by one file,** `view/render-formula.ts`, and only reached lazily: through `view/formula-view.tsx` (`React.lazy`) to show a formula, and through `formula-check.ts` (`import()`) to find out whether one can be parsed. A page without formulas never downloads it.
- **Read the editor's state through `useEditorState`** (`toolbar/use-toolbar-state.ts`). The editor object never changes identity, so a component that asked it something while rendering (`editor.isActive('bold')`) would keep its first answer, with or without the React Compiler. Asking it inside event handlers is fine. No file needs the `'use no memo'` directive.
- **Toolbar controls** are `toolbar/toolbar-button.tsx` or `toolbar/toolbar-menu.tsx`, which carry the keyboard behaviour: the toolbar is one tab stop, the arrow keys, Home and End move inside it, Escape returns to the text, and a control that does not apply is `aria-disabled`, not `disabled`, so it stays reachable. Give a new control a `name`; its `data-test` hook is `rt-<name>`.
- **Dialogs** use `editor/editor-dialog.tsx`, which returns focus to the text when they close. Their forms call `event.stopPropagation()` on submit: a dialog is drawn outside the page's form but is still inside it for React, and the submit would otherwise reach that form. Apply a change without focusing the editor (`editor.chain()...run()`, no `.focus()`); the dialog does the focusing when it has closed.

### Course lifecycle

`features/course-lifecycle/` shows where a course stands (status, review, versions, history) and offers its steps. The rules that carry over to similar features:

- **The server lists the steps.** `lifecycle.moves` holds exactly the moves this viewer may make now; the card renders one button per entry and nothing else. Never work out from the status or a permission which step to offer.
- **One dialog for every step.** `components/move-dialog.tsx` is the only dialog; what differs per step (form route, texts, whether it takes a note or reason, whether it shows the publication report) is one entry in `lib/course-moves.ts`. A new step is a new entry there, not a new dialog.
- **Optional props are asked for when needed.** The publication report is an Inertia optional prop: `hooks/use-publication-report.ts` reloads it (`router.reload({ only: ['publication'] })`) each time a dialog that shows it opens, and the dialog shows a loading state until the answer is in.
- **Focus after a dialog** goes back to the button that opened it, or to the card when that button is no longer offered (after publishing, "Publish" is gone).
- **A piece another feature needs is passed in by the page.** The course list (`features/courses`) shows the status badge through `CoursesTable`'s `renderStatus` prop, and the version pages reuse `OutlineCard` with its `lessonHref` prop; no feature imports another.

### Resource library

`features/resources/` is the library of files, links and catalog references (openspec: `resource-library`). What a later feature that shows or uploads resources must keep:

- **The rights notice goes beside every file field.** A form that uploads a resource file uses `components/resource-file-field.tsx`, which puts `RightsNotice` next to the field and the upload's progress under it (RES-10).
- **Only the rights note speaks about rights.** No interface text calls a resource free, open or licensed. Show `rightsNote` as written, or "No rights note was given."
- **A download is a plain `<a href>`**, never an Inertia `<Link>`: `downloadUrl` is a signed, expiring link to a route that sends the file as an attachment. It is only there while the file's check has passed; otherwise show where the check stands (`components/version-content.tsx`).
- **An address is a link only when `isWebAddress` (`lib/web-address.ts`) says so**, and then opens in a new tab with `rel="noopener noreferrer"` and "(opens in a new tab)" for screen readers.

### Edit conflicts

A record that several people can edit (a course's details, a module, a lesson) carries a change counter, `lockVersion` in its props. Its edit form sends the counter back as `lock_version`, and the server refuses the save when the record has changed since (openspec: `edit-conflicts`). The refusal comes back as a redirect with `errors.lock_version`, and the page props are refreshed at the same time, so they now hold the latest record: a larger `lockVersion`, and who changed it and when (`lastChange`, or `changedAt` for a module).

Three pieces, each with one job:

- **`hooks/use-loaded-version.ts`**: `useLoadedVersion(record.lockVersion)` returns `{ version, adopt }`. `version` is the counter of the first render and does not follow later props; `adopt(latest)` replaces it.
- **`components/form/edit-conflict-notice.tsx`**: the alert at the top of the form. It shows the server's message, when the record was changed and by whom when that is known, and three choices: "Open the latest in a new tab" (a link), "Load the latest" (asks first, then a fresh visit to the same address, which re-mounts the page) and "Save mine over it" (`adopt()` with the counter the props hold now, then the form is submitted again). When the counters do not differ the form itself was out of date, and it offers "Reload" only; so does a use without choices (restoring a revision).
- **`components/form/edit-lock-field.tsx`**: `EditLockField` puts the two together: the hidden `<input name="lock_version">` and, once `errors.lock_version` is set, the notice. Forms use this one.

The rules, which are the whole point:

1. **The form keeps the counter it loaded.** After a refused save the props hold a newer counter; the form must go on sending the old one, so that pressing "Save" again is refused again. Only "Save mine over it" takes the newer counter, and only the one the notice is describing: if the record changes once more, the server refuses once more and the notice shows the new facts. Never write `value={record.lockVersion}`.
2. **Nothing the person entered is lost or replaced.** The form is not re-mounted by the refusal (do not key it on anything the refreshed props change), and its fields do not follow the refreshed props either. React writes a changed `defaultValue` into an input the person has not touched, so a form takes its starting values from the record it was opened with, kept in state (`const [opened] = useState(lesson)`), and passes the live record only to `EditLockField`. What the person may not change and the form sends back as it stands (a course's owner or instructors) is the exception: that comes from the live props.
3. **The notice is announced, focused and leaves no trace.** It is a `role="alert"`, takes focus when it appears, and carries `data-field-name="lock_version"`, so `focusFirstError` finds it again when a second save is refused. "Save mine over it" is never the primary button. After a successful save the error is gone and so is the notice.

To give another edit form the same protection:

```tsx
const [opened] = useState(question); // what the fields start from

<Form {...update.form([organization, question.id])} onError={focusFirstError}>
    {({ errors, processing }) => (
        <>
            <EditLockField
                lockVersion={question.lockVersion}
                lastChange={question.lastChange}
                error={errors.lock_version}
                latestHref={show.url([organization, question.id])}
                saveOverNote={t("The other person's change cannot be brought back from here.")}
                processing={processing}
            />
            <Field name="title" label={t('Title')} error={errors.title}>
                <Input defaultValue={opened.title} />
            </Field>
        </>
    )}
</Form>
```

- Put it first inside the `<Form>`; in a dialog add `compact` (`features/course-outline/components/module-form.tsx`). A create form has no counter and leaves it out.
- `saveOverNote` says what becomes of the other person's change: lessons keep revisions ("Their version stays in the lesson's revisions."), a module and a course's details do not.
- A dialog that selected its record when it opened must be given the record as the props have it now, not the copy it selected (`outline-builder.tsx` looks the module up again), or the notice has nothing new to show.
- The types: `lockVersion: number` and `lastChange: LastChange | null` (`types/edit-lock.ts`) on the record's prop shape.
- On the server the form request uses `CarriesLockVersion` and the controller turns `EditConflict` into the field error; see "Edit conflicts and lesson revisions" in `docs/architecture.md`.

A lesson's revision page restores with the same counter (`features/course-outline/components/restore-revision-button.tsx`): it has nothing typed to keep, so it uses the hook and the notice directly, and a refused restore offers "Reload".

### Locally modified shadcn components

These files in `components/ui/` differ from upstream; re-running `shadcn add` for them would undo the theme: `alert`, `badge`, `breadcrumb`, `button`, `card`, `checkbox`, `dialog`, `dropdown-menu`, `input`, `label`, `navigation-menu`, `select`, `sheet`, `sidebar`, `skeleton`, `sonner`, `tooltip`. `textarea` was added by hand.

Accessibility checks: `axe-core` is a dev dependency. To check a page, load `node_modules/axe-core/axe.min.js` in the browser console and run `axe.run()`.

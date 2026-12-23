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
    form/                 Field, MobileInput, PasswordInput, SubmitButton, InputError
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

## Shared components

Build pages from these before writing new markup:

| Component | Path | Use |
|---|---|---|
| `PageHeader` | `components/data/page-header.tsx` | The page's single `<h1>`, description and actions |
| `StatCard` | `components/data/stat-card.tsx` | A labelled figure with hint, status and icon |
| `Figure` | `components/data/figure.tsx` | Large number with a muted minor part, read as one number |
| `StatusBadge` | `components/data/status-badge.tsx` | Dot + label status (`soft` pill or `plain`) |
| `DataTable` | `components/data/data-table.tsx` | Compact table with toolbar, row actions, empty and loading states |
| `Field` | `components/form/field.tsx` | Label, control, hint and announced error with the aria wiring |
| `MobileInput` / `PasswordInput` | `components/form/` | Mobile number and password controls |
| `Combobox` | `components/form/combobox.tsx` | Searchable select for long lists (time zones); submits through a hidden input |
| `useDateFormat` | `hooks/use-date-format.ts` | The only way to show dates: `dateTime`, `date`, `time` in the organization's time zone, `day` for `YYYY-MM-DD` values |
| `useFeature` | `hooks/use-feature.ts` | Whether an optional module is on in the current organization (`useFeature('ai-features')`), for showing its links and controls. The server refuses the module's routes on its own (ORG-11) |
| `SubmitButton` | `components/form/submit-button.tsx` | Submit with spinner and double-submit guard |
| Drag and drop | `@dnd-kit/react`, `@dnd-kit/helpers` | The only drag-and-drop library, used by the course builder. Every drag must also be possible with buttons (A11Y-05), and a drop and a button press must go through the same code path: compute the new order, set state, save the whole order |
| `OutcomeListEditor` | `components/form/outcome-list-editor.tsx` | An ordered list of outcome statements with add, remove and move up/down buttons; keeps each row's `id`. Used by the course and program forms |
| `Pagination` / `PaginationLink` | `components/data/` | Result range (live region) and previous/next links for a Laravel paginator (`PaginationMeta` in `types/pagination.ts`) |
| `SectionCard` | `components/data/section-card.tsx` | A page section: card with an `<h2>`, description and content |
| `DetailItem` | `components/data/detail-item.tsx` | One term/value pair inside a `<dl>` |
| `IconButton` | `components/common/icon-button.tsx` | Icon-only button or link with tooltip; the label is its accessible name |
| `ConfirmDialog` | `components/common/confirm-dialog.tsx` | Yes/no dialog for destructive actions |
| `focusFirstError` | `lib/focus-first-error.ts` | `<Form onError={focusFirstError}>`: focus the first invalid field after a failed submit |

`resources/js/pages/dashboard.tsx` is the reference page. Sidebar entries are defined in `components/app/use-app-nav-sections.ts` as sections of `NavItem`s; an item with `items` becomes an expandable group. A page can put buttons in the top bar with `Page.layout = { breadcrumbs, actions }`.

New spacing token names (`--spacing-*`) must also be added to the `extendTailwindMerge` list in `resources/js/lib/utils.ts`, otherwise `cn()` cannot override them.

### Locally modified shadcn components

These files in `components/ui/` differ from upstream; re-running `shadcn add` for them would undo the theme: `alert`, `badge`, `breadcrumb`, `button`, `card`, `checkbox`, `dialog`, `dropdown-menu`, `input`, `label`, `navigation-menu`, `select`, `sheet`, `sidebar`, `skeleton`, `sonner`, `tooltip`. `textarea` was added by hand.

Accessibility checks: `axe-core` is a dev dependency. To check a page, load `node_modules/axe-core/axe.min.js` in the browser console and run `axe.run()`.

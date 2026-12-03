# Tasks

## 1. Tokens and typography

- [x] 1.1 Add self-hosted, subsetted Plus Jakarta Sans and Hind Siliguri font files with `font-display: swap`, preload the regular weight, and remove any third-party font request from `app.blade.php`; verify in the browser network panel that fonts load from `lms.test` only and total font weight is under 200 KB for first load
- [x] 1.2 Define colour, radius, type-scale, control-height and spacing tokens for light and dark in `resources/css/app.css` and map them into Tailwind's theme; verify `npm run build` passes and the tokens appear in the built CSS
- [x] 1.3 Add an automated contrast check for every text/background token pair in both schemes; verify it fails when a pair is set below 4.5:1 and passes with the final values
- [x] 1.4 Document tokens, the density scale and the accessibility floors in `docs/frontend-conventions.md`; verify the doc lists every token group added in 1.2

## 2. Base components

- [x] 2.1 Restyle button, input, select, checkbox, textarea, label and form-error components to the compact scale with dark text on the primary button; verify by screenshot of a form in English and Bengali that nothing clips and targets are at least 24px
- [x] 2.2 Restyle card, badge, dropdown, dialog, tooltip and toast components to the tokens; verify light and dark screenshots
- [x] 2.3 Add `StatusBadge` (dot + label), `Figure` (large number with muted minor part, tabular numerals), `StatCard` and `PageHeader` components with translated strings; verify `npm run types:check` passes and each renders in the dashboard in task 4.1
- [x] 2.4 Add the compact `DataTable` shell (header, 40px rows, row actions menu, empty state, loading state); verify keyboard access to row actions and that the table has proper header cells
- [x] 2.5 Record which shadcn components were modified locally in `docs/frontend-conventions.md`; verify the list matches `git diff --stat` for `components/ui`

## 3. Application shell

- [x] 3.1 Restyle the sidebar: search field, section labels, nested groups with expand/collapse, current-page marking via `aria-current`, collapsed icon-only state; verify keyboard navigation and screen-reader names in the browser
- [x] 3.2 Restyle the header with page title area and action slots, and apply the pale canvas and card layout to app, settings and auth layouts; verify one `<main>` and one `<h1>` per page still hold
- [x] 3.3 Make the shell responsive (sidebar as a drawer below the tablet breakpoint); verify at 320px, 768px and 1280px widths with no horizontal page scroll
- [x] 3.4 Confirm the Phase 0 skip link, focus move and route announcement still work after the restyle; verify by navigating between two pages in the browser

## 4. Reference dashboard and verification

- [x] 4.1 Rebuild `resources/js/pages/dashboard.tsx` from the shared components with placeholder LMS content (for example active courses, upcoming sessions, recent enrollments table) and translated strings; verify it visually follows `docs/design/reference-dashboard.webp` in layout and density
- [x] 4.2 Run an axe check on dashboard, a settings page and login in light and dark; verify zero serious or critical findings
- [x] 4.3 Check 200 percent zoom and the Bengali locale on the dashboard; verify no clipped text or lost functions
- [x] 4.4 Run `npm run check`, `npm run types:check` and `npm run build`, plus only the dashboard feature test with PHP 8.4; verify all pass (the full suite runs in CI)
- [x] 4.5 Run `openspec validate compact-theme --strict` and resolve any findings

## Workflow follow-up

- Review the dashboard with the owner against the reference before archiving.
- Archive the change after review.

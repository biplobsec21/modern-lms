# Proposal

## Why

The app still has the starter kit's default look: roomy spacing, a black primary colour and a default font. The owner supplied a dashboard design reference (`docs/design/reference-dashboard.webp`) and asked for a compact style with a matching font, so every page built from Phase 1 onward should start from that visual language instead of being restyled later.

## What Changes

- A compact visual theme defined as design tokens: pale grey page, white bordered cards, rounded corners, green accent, status colours, and a tighter type and spacing scale.
- A geometric sans-serif interface font with a Bengali companion font, self-hosted.
- Base components (buttons, inputs, selects, tables, cards, badges, sidebar, header) restyled to the compact density.
- New shared patterns from the reference: sidebar with search, section labels and nested items; stat cards with large figures; status indicator with dot and text; compact data table; page header with actions.
- Light and dark themes both follow the tokens.
- Compactness is bounded by accessibility floors (minimum text size, target size, contrast).
- The dashboard page is rebuilt as the reference implementation of the theme.
- Out of scope: charts, real dashboard data, a theme editor, and per-organization branding colours (Phase 1, `ORG-09`).

## Capabilities

### New Capabilities
- `ui-theme`: the application's shared visual language — tokens, typography, density, core component styling and the accessibility limits they must respect.

### Modified Capabilities

None. No capability specs exist yet.

## Impact

- **Frontend:** `resources/css/app.css` tokens, `resources/js/components/ui/*`, app shell components (sidebar, header, layouts), `resources/js/pages/dashboard.tsx`, new shared components.
- **Assets:** font files added and loaded from the app's own origin; `resources/views/app.blade.php` font loading.
- **Docs:** `docs/frontend-conventions.md` gains the token and density rules.
- **No backend, database or API changes.**
- **Dependency on other work:** independent of `mobile-login-demo-users`; whichever lands second restyles or adopts the other's auth pages.

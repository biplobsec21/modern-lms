# Design

## Context

The frontend is Tailwind 4 with shadcn/ui components and CSS-variable tokens in `resources/css/app.css` (`--background`, `--primary`, `--radius`, `--sidebar`, …), light and dark. A focus-visible outline, skip link, single `<main>` landmark and route announcements were added in Phase 0 and must keep working. The reference image shows a light fintech dashboard: left sidebar with search and a nested menu, pale grey canvas, white bordered cards, a lime-green primary button, dark green data colour, small dense text, large bold figures, compact table rows and dot-plus-label statuses. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- Change the look through tokens and base components so future pages inherit it without per-page styling.
- Reach the reference's density without breaking WCAG 2.2 AA.
- Render Bengali text in a font that matches the Latin one in weight and size.

**Non-Goals:**
- Pixel-matching the reference or copying its brand, logo, illustrations or product content.
- A chart library decision.
- Tenant-configurable colours.

## Decisions

1. **Tokens first, components second.** Colours, radii, type scale, control heights and spacing are defined as CSS variables in `app.css` and mapped into Tailwind's `@theme`; components read tokens, pages never hard-code values. *Alternative:* restyle page by page — rejected, it does not carry forward.
2. **Font: Plus Jakarta Sans for Latin, Hind Siliguri for Bengali, both self-hosted variable/woff2 files.** The reference font cannot be identified with certainty from a screenshot; Plus Jakarta Sans is the closest freely licensed (OFL) geometric sans and stays legible at small sizes. *Alternatives:* Outfit (closer in the large figures, weaker at 12–13px body text); Inter (neutral, not the reference's character). Self-hosting avoids a third-party request, which the privacy requirements prefer. Swapping the font later is a one-token change.
3. **Density scale (defaults, adjustable in tokens):** base text 13px, secondary text 12px, never below 12px; control height 32px (small 28px, large 36px); table row 40px; card padding 16px; page gutter 20–24px; sidebar width 240px, collapsed 56px. Implemented by lowering the root font-size-dependent tokens, not by `zoom` or `transform`.
4. **Accessibility floors override the reference.** Text contrast at least 4.5:1 (3:1 for large text and UI boundaries); pointer targets at least 24×24 CSS px including padding; the Phase 0 focus outline is kept; status is never colour alone. The reference's lime button with dark text passes; white text on lime would not, so the primary button uses dark text. Muted greys from the reference are darkened where they fall under 4.5:1.
5. **Colour roles.** `--primary` lime green (button fill, dark foreground); `--accent-strong` dark green (data, links, active indicators); `--success`, `--warning`, `--danger`, `--info` status roles with soft background and strong foreground pairs; `--background` pale grey, `--card` white, `--border` light grey. Exact values are chosen in implementation and verified by a contrast test, in both light and dark themes.
6. **Shared patterns become components**, not page markup: `StatCard`, `StatusBadge` (dot + label), `DataTable` shell (header, compact rows, row actions, empty state), `PageHeader` (title, description, actions), sidebar search and nested groups. Each lives in `resources/js/components` and is documented in `docs/frontend-conventions.md`.
7. **Numbers.** Figures use tabular numerals; the "muted minor units" treatment from the reference is a small `Amount`/`Figure` component so it is consistent and screen readers still read one number.
8. **Verification is automated where possible.** A script or test checks token contrast pairs; the dashboard is checked with axe in the browser at 320px, 768px and desktop widths, and at 200% zoom.

## Risks / Trade-offs

- [Compact text is harder for low-vision and low-literacy users] → 12px floor, user zoom must work to 200% without loss, and density lives in tokens so a "comfortable" density can be added later without touching components.
- [Editing shadcn component files makes future `shadcn add` updates overwrite the styling] → put as much as possible in tokens and variants; list locally modified components in the frontend conventions doc.
- [Font files add page weight on slow connections] → subset to Latin and Bengali, `font-display: swap`, preload only the regular weight; budget stated in tasks.
- [Bengali glyphs are taller and can clip in 32px controls] → test every control with Bengali strings before finalising heights.
- [Dark theme with lime accent can glare] → tune dark-mode accent separately and include it in the contrast check.

## Open Questions

- The exact font of the reference, if the owner knows it; the token makes a later swap cheap.
- Whether a product logo and name replace the starter kit's mark in this change or with branding work in Phase 1.

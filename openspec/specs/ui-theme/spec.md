# ui-theme Specification

## Purpose

Defines the shared visual language of the application so that every page looks consistent, compact and readable, in both supported languages and both colour schemes.

## Requirements

### Requirement: Compact visual theme from shared tokens
The system SHALL present all application pages with one shared theme — pale page background, white bordered cards with rounded corners, a green accent and a compact type and spacing scale — defined in a single set of design tokens.

#### Scenario: Pages inherit the theme
- **WHEN** a user opens the dashboard, a settings page and a sign-in page
- **THEN** all three use the same font, colours, corner radius and control sizes

#### Scenario: One change restyles everything
- **WHEN** the accent colour token is changed
- **THEN** buttons, active navigation and links on every page reflect the new colour without page-level edits

### Requirement: Interface font with Bengali support
The system SHALL render interface text in a geometric sans-serif font served from the application's own origin, with a matching Bengali font for Bengali text, and SHALL remain readable if the fonts fail to load.

#### Scenario: Bengali locale
- **WHEN** the interface language is Bengali
- **THEN** Bengali text renders in the Bengali companion font without clipped or overlapping glyphs in buttons, inputs and table rows

#### Scenario: Font not loaded
- **WHEN** the font files cannot be fetched
- **THEN** text is shown immediately in a system font and the layout stays usable

#### Scenario: No third-party font request
- **WHEN** any page loads
- **THEN** no font is requested from a third-party domain

### Requirement: Compact density with accessibility floors
The system SHALL use a compact density for text, controls and table rows, and SHALL NOT go below 12px text, 24 by 24 CSS pixel pointer targets, or WCAG 2.2 AA contrast ratios.

#### Scenario: Contrast
- **WHEN** any text and background token pair used by the theme is measured
- **THEN** body text meets at least 4.5:1 and large text and control boundaries meet at least 3:1, in light and dark themes

#### Scenario: Target size
- **WHEN** a user taps the smallest interactive control in a table row or the sidebar
- **THEN** its target area is at least 24 by 24 CSS pixels

#### Scenario: Zoom
- **WHEN** a user zooms the browser to 200 percent
- **THEN** all content and functions remain available without horizontal scrolling of the page body at a 1280px wide window

### Requirement: Status is never colour alone
The system SHALL show every status with a text label in addition to its colour indicator.

#### Scenario: Active and inactive
- **WHEN** a list shows items with different statuses
- **THEN** each status shows a coloured dot and a readable word such as "Active" or "Inactive"

### Requirement: Application shell
The system SHALL provide a consistent shell on signed-in pages: a collapsible sidebar with search, labelled sections and nested items, and a page header with the page title and actions.

#### Scenario: Nested navigation
- **WHEN** a user expands a sidebar item that has children
- **THEN** the children appear indented beneath it and the current page is visibly marked and exposed to assistive technology as current

#### Scenario: Small screens
- **WHEN** the window is 320 CSS pixels wide
- **THEN** the sidebar is reachable through a menu button and page content fits without horizontal scrolling

#### Scenario: Keyboard use
- **WHEN** a user navigates the shell with the keyboard only
- **THEN** the skip link, sidebar, header actions and page content are reachable in a logical order with a visible focus indicator

### Requirement: Light and dark themes
The system SHALL apply the theme in light and dark colour schemes with equivalent hierarchy and the same accessibility floors.

#### Scenario: Switching scheme
- **WHEN** a user switches from light to dark appearance
- **THEN** cards, text, accent and status colours change to the dark values and remain legible

### Requirement: Reference dashboard
The system SHALL ship a dashboard page built only from the shared components — stat cards, a compact data table and a page header — as the reference implementation of the theme.

#### Scenario: Dashboard uses shared components
- **WHEN** the dashboard is opened by a signed-in user
- **THEN** it shows summary cards and a compact table with dot-and-label statuses, a single top-level heading and a single main landmark

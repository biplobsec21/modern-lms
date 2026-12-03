# Proposal: Organization settings

## Why

Today an organization can only be renamed. Its time zone and default language are stored but never used, and it has no contact details. Owners therefore cannot describe their organization or set its time zone and language (ORG-02, ORG-03). Phase 3 batches and Phase 5 grade closing also need academic and training periods (ORG-14), and those don't exist yet. This is Phase 1 sub-task 1.6, limited to the core settings.

## What Changes

- **Organization profile.** The settings page edits the name together with:
  - optional contact details: email, phone and postal address;
  - the time zone, from the IANA list;
  - the default language, from the languages the platform ships (English and Bangla).

  The page also shows the organization's status as read-only text. Only operators change status, in 1.9.
- **Time zone in use.** Dates and times on an organization's pages are shown in that organization's time zone. Today most of them follow the viewer's browser, and only the audit log uses the organization's zone.
- **Default language in use.** An organization's pages, including server messages such as toasts and validation errors, appear in its default language. Personal language preferences (ACC-06) will override it later. Account settings pages follow the organization shown in their navigation. Pages with no organization, such as sign-in and the no-organization page, keep the platform language.
- **Academic and training periods (new).** People holding a new "manage academic periods" permission can create, edit and delete periods on a new Settings → Periods tab:
  - each period has a name, a start date, an end date and a grade close date;
  - dates are calendar days in the organization's time zone;
  - names are unique within the organization.

  Grade-edit overrides after the close date, and period weights, wait for the grading phase. Nothing references a period yet, so deletion is unrestricted for now.
- **Permission catalogue.** The new "manage academic periods" permission goes to the owner, administrator and training manager templates.
- **Audit.** Profile changes are recorded as `organization.updated`, with before and after values. Renames remain `organization.renamed`, so existing history reads the same. Creating, editing and deleting a period is recorded under a new "periods" area.
- **Demo data.** The demo organizations get sample periods.

**Out of scope:**
- custom learner fields (ORG-07);
- feature flags (ORG-11);
- branding and logos (ORG-09, ORG-13), which need the 1.8 files foundation;
- configurable policies;
- personal language and time zone preferences (ACC-06);
- changing organization status (1.9).

## Capabilities

### New Capabilities
- `academic-periods`: an organization's academic and training periods: their fields and date rules, who manages them, keeping them within the organization, and their audit entries (ORG-03, ORG-14 in part).

### Modified Capabilities
- `organizations`:
  - "Organization record" gains optional contact details;
  - a new requirement applies the organization's time zone and default language to its pages;
  - "Organization settings page" covers the profile fields, the read-only status and the Periods tab.
- `audit-log`: "Organization actions are audited" adds profile updates and period changes.

## Impact

- **Database:**
  - an `organizations` migration adds `contact_email`, `contact_phone` and `contact_address`;
  - a new organization-owned `academic_periods` table.
- **Backend:**
  - `UpdateOrganizationProfile` replaces `RenameOrganization`; the `OrganizationRenamed` event is kept;
  - new period Actions, form requests, a policy and a controller;
  - a new `Permission` case, `AuditAction` cases and a `config/lms.php` list of supported languages;
  - a new `SetLocale` web middleware sets the locale before `HandleInertiaRequests` shares the locale and translations;
  - `currentOrganization` gains `timezone` and `locale`.
- **Frontend:**
  - an organization profile form;
  - a Periods settings tab, with its page and feature components;
  - a shared date-formatting hook that uses the organization's time zone, replacing the browser-zone formatters on the dashboard, users, invitations and audit components;
  - new en and bn strings.
- **Tests:** profile update, the language and time zone in use, period CRUD and validation, refusals without the permission, the isolation sweep for the period routes, the permission-matrix cases, and the audit entries.
- **Deploy:** run the migration, then `lms:sync-permissions` for the new permission.

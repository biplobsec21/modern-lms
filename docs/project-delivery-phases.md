# LMS — Delivery Phases and Sub-tasks

**Source:** `reports/LMS final requirements specification.md` (v2.0). Codes in brackets (for example `ORG`, `ASM-27..39`) are the requirement groups in that spec.
**Stack:** Laravel 13, Inertia 3 + React 19 + TypeScript, MySQL 8.4 LTS, PHP 8.4, developed locally on Herd.

The spec has no MVP cut, so this is a build order, not a scope cut. Each phase ends in something runnable and tested. The first point where a real organization can be onboarded is the end of **Phase 7**; phases 8–11 can then run in parallel if you have more than one developer.

| # | Phase | Outcome |
|---|---|---|
| 0 | Setup and decisions | Empty app deploys through CI; open decisions answered |
| 1 | Foundation | Organizations, users, roles, tenant isolation, audit |
| 2 | Curriculum and content | Teachers build and publish courses |
| 3 | Cohorts and sessions | Batches, enrollment, calendar, attendance |
| 4 | Assessment engine | Quizzes, exams, assignments, competencies |
| 5 | Grading and progress | Gradebook, marking, completion, dashboards |
| 6 | Communication, reports, credentials | Announcements, notifications, exports, certificates |
| 7 | Hardening and first launch | Privacy, accessibility, security gates; production go-live |
| 8 | Interoperability | SSO, API, packaged content, LTI, live classroom |
| 9 | Vocational suite | Qualifications, RPL, work-based learning, admissions, pre-departure |
| 10 | Engagement, mobile, commerce, AI | Forums, offline, payments, governed AI |
| 11 | Scale and assurance | Load, certification, verifiable credentials, GA |

Dependencies: 1 → 2 → 3 → 4 → 5 → 6 → 7 are sequential. 8, 9 and 10 each depend only on 1–7. 11 comes last.

---

## Phase 0 — Setup and decisions

**Goal:** a skeleton that deploys, plus the answers the build depends on.

- **0.1 Owner decisions.** Go through section 15 of the spec and accept or change each recommended default. The ones that block Phase 1: signup model (invite-only vs self-service), tenant URL style (path vs subdomain), target countries and learner ages, languages and right-to-left support, which optional modules you actually need first.
- **0.2 Repository.** `git init`, branching rules, commit conventions, `README`, `CLAUDE.md` with project conventions.
- **0.3 App skeleton.** Laravel 13 from the official React starter kit (Inertia 3, TypeScript, Tailwind, shadcn/ui, Fortify auth with 2FA). Confirm it runs on Herd with MySQL 8.4.
- **0.4 Quality tooling.** Pint, Larastan, Pest (unit, feature, architecture tests), ESLint/Prettier, TypeScript strict mode, axe accessibility checks.
- **0.5 CI pipeline.** Lint, static analysis, tests on PHP 8.4 (and 8.5 as a canary), build frontend.
- **0.6 Environments.** Local, staging, production plan; hosting choice (Laravel Cloud or Forge); S3-compatible private storage; Redis; mail provider; secrets handling.
- **0.7 Architecture skeleton.** Folder layout for Actions, Domain services, Policies, Form Requests, page-data builders (spec section 9); one worked example end to end.
- **0.8 Design basics.** App shell, navigation, form components, focus management and route announcements on Inertia page changes, light/dark, responsive layout, translation setup.

**Done when:** a "hello" page deploys to staging through CI and the Phase 1 decisions are recorded.

## Phase 1 — Foundation: tenancy, identity, access, audit

**Goal:** the multi-organization base that every later feature sits on.

- **1.1 Tenancy kernel.** `organizations`, `branches`, tenant resolution from the URL, fail-closed tenant scope on models, composite `(organization_id, id)` foreign keys, tenant-aware queues, cache and storage (`ORG-01..05`, business rule 1).
- **1.2 Tenant-isolation test suite.** Automated tests that try cross-tenant reads and writes on every route; make it a required CI gate from now on (`SEC`).
- **1.3 Accounts and authentication.** Login, logout, verification, password reset, profile, preferences, MFA mandatory for privileged roles, passkeys (`ACC-01..15`, `SSO-07`).
- **1.4 Memberships and invitations.** Invite, resend, revoke, suspend; one account in several organizations; organization switcher (`ORG-05..06`, `ACC-04..05`).
- **1.5 Roles and permissions.** Built-in roles, custom roles, permission matrix, branch/course/batch scopes, Laravel policies (`ROL`).
- **1.6 Organization settings.** Profile, timezone, locale, branding, academic periods, custom learner fields, feature flags (`ORG-02..03`, `ORG-07`, `ORG-09`, `ORG-11`).
- **1.7 Audit trail.** Append-only audit table, audit writer used by all Actions, viewer with filters (`AUD`).
- **1.8 Files foundation.** `media_files` metadata, private storage, signed downloads, upload validation, malware scan with quarantine (`RES-07..09`).
- **1.9 Platform admin console.** Create, suspend, archive organizations; time-boxed, reasoned support access (`ORG-01`, `ORG-08`, support grants).
- **1.10 Background jobs.** Redis + Horizon, after-commit dispatch, failed-job handling, scheduler.

**Done when:** two organizations exist, a user belongs to both with different roles, and the isolation suite passes.

## Phase 2 — Curriculum and content

**Goal:** a teacher can build, version and publish a course.

- **2.1 Programs and courses.** CRUD, metadata, owners and instructors, categories, tags, prerequisites (`CRS-01..03`).
- **2.2 Course builder.** Modules, lessons, activities, drag-to-reorder, lesson types (`CRS-04..06`).
- **2.3 Rich-text editor.** Editor with a structured document cleaned on save and on render, images, formulas, accessibility checks while authoring (`CRS-06`, `CRS-21`, `A11Y-09`). Attachments moved to 2.5.
- **2.4 Lifecycle and versioning.** Draft → review → published → archived; course versions; revision history; optimistic locking on edits (`CRS-08..09`, `CRS-15`).
- **2.5 Resource library.** Upload, external link, metadata, search and filter, supersede with history, rights note (`RES-01..06`, `RES-10`). Includes attaching resources to lessons, which is how a lesson gets attachments (`RES-03`, `CRS-06`). Delivered in two changes: the library itself (`resource-library`), then attaching its resources to lessons, which also pins them into published course versions and adds the "course" filter of `RES-04`. Embedded provider references (`RES-01`) come with 2.6.
- **2.6 Video.** YouTube and provider URL validation, privacy guidance in the authoring UI, click-to-load embeds, transcripts (`VID`).
- **2.7 Templates and copy.** Course and lesson templates, duplicate, copy between courses (`CRS-10`).
- **2.8 Learner course player.** Navigation, resume position, lesson progress states, learner preview for teachers (`PRG-05`, `PRG-07`).
- **2.9 Basic release rules.** Immediate, sequential, date-based, instructor-controlled (`CRS-07`).

**Done when:** journey 11.1 (teacher creates and publishes a course) passes, including the "outsider cannot see the draft or its files" acceptance test.

## Phase 3 — Cohorts, enrollment, sessions, attendance

**Goal:** a training center can run a cohort.

- **3.1 Batches.** CRUD, states, capacity, enrollment window, instructors and assistants, duplicate without learner data (`ENR-01..03`, `ENR-11`).
- **3.2 Enrollment.** Enroll, withdraw, transfer with reason, states, duplicate prevention, version pinning (`ENR-04..06`, `ENR-08`).
- **3.3 Capacity and waitlist.** Configurable behaviour, audited promotion, notifications (`ENR-07`).
- **3.4 Roster views.** Roster, permitted contact details, progress summary (`ENR-09`).
- **3.5 Learner import.** CSV template, validation, preview, duplicate handling, row-level errors (`IMP-01..04`).
- **3.6 Sessions.** In-person, online, hybrid; fields, states, recurrence with exceptions (`SES-01..03`, `SES-05`).
- **3.7 Calendars.** Learner, staff, batch and organization views; revocable iCalendar feeds (`SES-04`, `SES-12`).
- **3.8 Attendance.** Record, correct with audit, arrival/departure, restricted absence reasons, learner summary, QR check-in where enabled (`SES-06..08`).
- **3.9 Session records.** Notes, materials used, follow-up actions, attendance sheet export (`SES-10..11`).

**Done when:** journey 11.2 passes, including "moving a learner keeps prior attendance and attempts".

## Phase 4 — Assessment engine

**Goal:** reliable quizzes, exams, assignments and competency assessment.

- **4.1 Question banks.** Banks, metadata, all question types, media, feedback (`ASM-06..08`).
- **4.2 Assessment configuration.** Fields, states, availability, attempts, pass threshold, versioning after attempts exist (`ASM-01..05`, `ASM-10`).
- **4.3 Attempt engine.** Immutable attempt record, stored question/option order, server-authoritative timer, sequence-numbered autosave, second-tab takeover, idempotent submit, timer-expiry behaviour (`ASM-09`, `ASM-11..17`).
- **4.4 Accommodations.** Per-learner extra time and overrides, kept private (`ASM-18`).
- **4.5 Auto-scoring.** Answer keys, partial credit, scoring service (`ASM-19`).
- **4.6 Assignments.** Instructions, file rules, due and cut-off dates, group mode, late policy, extensions, submission versions, receipts (`SUB`).
- **4.7 Competencies.** Definitions, mapping to outcomes and assessments, observations with evidence, multiple assessors, reassessment history (`CMP`).
- **4.8 Rubrics.** Reusable rubric library, criteria, use in grading.
- **4.9 Exam load test.** Simulate a class submitting at once; confirm no duplicate or lost attempts.

**Done when:** journey 11.3 passes, including "refresh or retry does not duplicate the attempt".

## Phase 5 — Grading, completion and progress

**Goal:** results that are explainable and correctly released.

- **5.1 Gradebook.** Items, categories, weights, drop-lowest, extra credit, grading scales and periods (`GRB`).
- **5.2 Posting policy.** Automatic vs manual release of grades and feedback (`ASM-22`, `GRB`).
- **5.3 Marking workflow.** Grading queue, annotations, comment library, anonymous and multiple markers, moderation, grade change history (`MRK`, `ASM-20..21`).
- **5.4 Regrade and appeals.** Request, review, decision, audit (`ASM-23`).
- **5.5 Peer and self assessment.** Allocation, anonymity, phases (`PAS`).
- **5.6 Completion conditions and conditional release.** Per-activity conditions, AND/OR/NOT availability rules, "locked with reason" display (`CND`, `CRS-13..14`).
- **5.7 Course completion calculator.** Explicit formulas, overrides with reason, completion records (`PRG-04`, `ASM-24`).
- **5.8 Dashboards.** Learner, staff and organization dashboards; configurable at-risk indicators with stated thresholds (`PRG-01..03`, `PRG-06`, `PRG-08..09`).
- **5.9 In-course groups.** Group sets and membership (`GRP`).

**Done when:** a course result can be traced from each component score to the final pass/complete status.

## Phase 6 — Communication, reports, credentials

**Goal:** close the loop: inform people, report outcomes, issue certificates.

- **6.1 Announcements.** Audiences, draft/scheduled/published/expired states (`COM-01..02`).
- **6.2 Notifications.** In-app and email, templates with versions, preferences, delivery log, after-commit dispatch (`COM-05..08`).
- **6.3 Private notes.** Staff-only notes with access scope; tests proving they never reach learner page props or exports (`COM-03..04`).
- **6.4 Learner support records.** Cases, follow-up dates, restricted access (`SUP`).
- **6.5 Search.** Scoped search across learners, courses, batches, sessions, assessments, resources (`RPT-01`).
- **6.6 Reports.** Roster, attendance, results, completion, competency, credentials; filters; documented formulas (`RPT-02..03`, `RPT-08`).
- **6.7 Exports.** CSV and PDF, asynchronous large exports, expiring downloads, export audit (`RPT-04..07`, `IMP-05`).
- **6.8 Certificate templates.** Designer with branding, text, signatures (`CRD-01..02`).
- **6.9 Credential issuance.** Eligibility rules, manual override with reason, PDF generation, learner download, duplicate prevention (`CRD-03..06`, `CRD-10`).
- **6.10 Public verification.** Non-sequential reference, minimal public page, revoke/expire/reissue with history (`CRD-05`, `CRD-07..09`).
- **6.11 Surveys and course evaluations** (`SRV`).
- **6.12 Automation rules.** Trigger → condition → action rules for reminders and assignments (`AUT`).

**Done when:** journey 11.4 passes, including "no second active credential for the same completion".

## Phase 7 — Hardening and first production launch

**Goal:** turn principles into evidence, then go live with a pilot organization.

- **7.1 Privacy operations.** Consent and age records, data-subject export and erasure/anonymization, retention schedules, sub-processor list, privacy documents (`PRV`, `ACC-09`).
- **7.2 Archival and deletion rules.** Reversible archive, removable drafts vs retained records, portability package (`IMP-06..08`).
- **7.3 Accessibility.** WCAG 2.2 AA audit, keyboard and screen-reader passes on the main journeys, fix list, conformance report (`A11Y`).
- **7.4 Security.** OWASP ASVS Level 2 review, rate limiting, session rules, dependency and supply-chain checks, external penetration test, vulnerability disclosure page (`SEC`).
- **7.5 Messaging compliance.** SPF/DKIM/DMARC, transactional vs promotional split, unsubscribe, cookie handling for embeds (`MSG`).
- **7.6 Copyright and moderation.** Notice-and-takedown workflow and contact (`CPY`).
- **7.7 Localization.** Translate interface strings for launch languages; dates, numbers, timezones; right-to-left if chosen.
- **7.8 Performance.** Query review, pagination everywhere, load test against agreed targets.
- **7.9 Operations.** Monitoring, error reporting, structured logs, health checks, backups, a rehearsed restore, deployment runbook, rollback.
- **7.10 Pilot.** Onboard one real organization, import their data, collect issues, fix.

**Done when:** the pilot organization runs one full cohort from enrollment to certificate in production.

## Phase 8 — Interoperability and integrations

- **8.1 Public API.** Versioned REST API, scoped tokens, rate limits, documentation (`API`).
- **8.2 Webhooks.** Signed payloads, retries, delivery log (`API`).
- **8.3 Enterprise identity.** Per-organization SAML/OIDC single sign-on, SCIM provisioning, social sign-in (`SSO`).
- **8.4 Self-registration and join codes** (`REG`).
- **8.5 Guardian, sponsor, employer and observer access.** Linking, visibility matrix, digests (`GDN`).
- **8.6 Interactive and packaged content.** H5P, SCORM 1.2/2004 import and runtime (`PKG`).
- **8.7 xAPI and cmi5.** Built-in learning record store (`PKG`).
- **8.8 LTI 1.3 platform.** Tool registration, launch, deep linking, roster and grade services (`LTI`).
- **8.9 QTI and Common Cartridge.** Question and course import/export (`QCC`).
- **8.10 OneRoster.** Roster and grade sync with student information systems (`ROS`).
- **8.11 Live virtual classroom.** Create meetings, proposed attendance from join logs, recordings (`LIV`).

## Phase 9 — Vocational training suite

- **9.1 Qualification frameworks.** Qualification → unit → element → performance-criteria tree; unit outcome codes (`QUA`).
- **9.2 RPL and credit transfer** (`RPL`).
- **9.3 Internal and external verification.** Sampling plans, verifier access, validation cycle (`VER`).
- **9.4 Work-based learning.** Host employers, placements, supervisor access, logbooks, hours ledger, visit records (`WBL`).
- **9.5 Trainer credentials.** Credential register with expiry; block unqualified assignment (`TRN`).
- **9.6 Resource booking.** Rooms, workshops, equipment, clash detection (`RSC`).
- **9.7 Admissions.** Applications, eligibility, entrance test, interview, documents, selection, enrollment agreement (`ADM`).
- **9.8 Pre-departure training.** Roster cut-off, migration profile, document-readiness checklist, external test results, approval chain (`PDT`).
- **9.9 Employment outcomes.** Employer database, placements, tracer studies (`EMP`).
- **9.10 Regulator and funder reporting.** Report templates, pre-submission validation, submission snapshots (`RGR`).
- **9.11 Recertification and CPD.** Expiry cycles, mandatory assignment, CPD ledger (`RCT`).
- **9.12 Portfolios and signed declarations** (`PFO`, `SIG`).

## Phase 10 — Engagement, mobile, commerce, AI

- **10.1 Discussion forums and lesson Q&A.** Moderation, reporting, minors-safe defaults (`FRM`).
- **10.2 Direct messaging** (optional, `COM-09`).
- **10.3 Retrieval practice and learner tools.** Practice quizzes, flashcards, bookmarks, notes (`PRA`, `LTL`).
- **10.4 Gamification.** Points, badges, goals, forgiving streaks; no grade leaderboards (`GAM`).
- **10.5 Mobile and low-connectivity.** Installable web app, offline content packs, offline attendance with sync, low-data mode (`MOB`).
- **10.6 SMS and WhatsApp channels.** Opt-in records, provider adapters (`MSG-05..08`).
- **10.7 Course fees.** Payment gateways, coupons, invoices, tax, refunds, manual/offline payments (`PAY`).
- **10.8 Tenant plan billing.** Plans, usage limits, entitlement checks (`BIL`, `ORG-10`).
- **10.9 AI features.** Provider-agnostic layer, off by default, per-role switches, disclosure, human confirmation of any grade, usage logs (`AIG`).
- **10.10 Academic integrity.** Similarity checking integration, conduct declarations, optional proctoring adapters with minimum controls (`AIN`).

## Phase 11 — Scale and assurance

- **11.1 Verifiable digital credentials.** Open Badges 3.0 issuing, signing keys, revocation status lists (`CRD-13..20`).
- **11.2 White-labelling.** Custom domains and sender domains (`ORG-12`, `MSG-03`).
- **11.3 Scale testing.** Many tenants, concurrent exams, large exports; tune queues and indexes.
- **11.4 Disaster recovery.** Full restore drill against the recovery targets.
- **11.5 Certifications.** LTI Advantage and Open Badges certification; SOC 2 or ISO 27001 roadmap if buyers require it.
- **11.6 Documentation.** Admin guide, teacher guide, learner help, API reference, operations runbooks.
- **11.7 General availability.** Open onboarding according to the signup decision.

---

## How to work through a phase

For each sub-task: write or update the migration → models and constraints → Action and domain rule with tests → policy with tests → Form Request and controller → Inertia page → tenant-isolation and accessibility tests → audit events. A sub-task is finished only when its requirement IDs have passing tests.

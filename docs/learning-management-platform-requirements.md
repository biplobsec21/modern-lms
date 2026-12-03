# Learning Management Platform — Complete Requirements Analysis

**Document type:** Product and software requirements specification  
**Status:** Baseline for discovery, UX, architecture, and implementation  
**Technology constraint:** Laravel, Inertia.js, MySQL, PHP 8.4  
**Product scope:** Multi-organization learning and training management for general education and vocational training

---

## 1. Purpose

This document defines the complete product scope for a platform used by teachers, trainers, schools, training providers, and their learners. It is intended to guide implementation and provide a shared reference for business rules, workflows, data, permissions, and quality expectations.

There is no MVP cut in this specification. All requirements describe the intended product. Implementation can be sequenced by the delivery team, but that sequencing does not remove requirements from the target scope.

The platform shall support two overlapping modes:

1. **General education:** a teacher structures a course into lessons, shares learning resources, teaches students, assigns work, assesses learning, and tracks progress.
2. **Vocational and employment preparation:** a provider organizes cohorts, schedules practical and classroom training, teaches destination- and occupation-specific content, evaluates competencies, records attendance, and issues completion credentials.

The system records learning and training outcomes. It must not represent a credential as government, employer, or regulator-recognized unless the issuing body has actually granted that recognition.

## 2. Product goals

- Let organizations manage their teachers, staff, learners, courses, cohorts, sessions, assessments, and credentials in one system.
- Let teachers author reusable lessons and organize complete learning programs.
- Let learners access assigned content, schedule information, assessments, results, and credentials.
- Support instructor-led, self-paced, and blended learning.
- Record attendance, assessment evidence, practical competencies, and decisions with traceable history.
- Protect organization data and learner information through enforceable access control.
- Allow the product to serve a single independent teacher as well as multi-branch training providers and schools.

## 3. Terminology

| Term | Definition |
|---|---|
| Platform | The complete hosted application and all organizations using it |
| Organization / tenant | A school, training center, or independent educator workspace with isolated users and data |
| Membership | A user's relationship to an organization, including organization-specific role and status |
| Program | A structured learning offering that may comprise one or more courses |
| Course | A reusable or cohort-assigned body of learning with outcomes, content, assessments, and completion rules |
| Module / unit | An ordered group of lessons and activities within a course |
| Lesson | A learning content item or activity |
| Batch / cohort | A time-bounded group of learners progressing through a program or course together |
| Session | A scheduled live event such as a class, practical workshop, assessment, or orientation |
| Assessment | A quiz, exam, assignment, practical evaluation, or other measurement |
| Competency | A skill or outcome assessed against a standard, rubric, or checklist |
| Credential | A certificate, badge, or completion record issued to a learner |
| Resource | A book, document, external link, video, or other learning material |
| Private note | A staff-only note not visible to the learner |

## 4. Actors and access model

### 4.1 Roles

- **Platform administrator:** operates the SaaS platform, manages organizations, handles support and platform-level moderation, and reviews system health.
- **Organization owner:** controls organization settings, staff membership, branding, and organization-level operations.
- **Organization administrator:** administers users, catalogs, cohorts, reports, and settings as delegated by the owner.
- **Academic/training manager:** manages program quality, course publication, schedules, assessment configuration, credential templates, and reporting.
- **Teacher/trainer:** authors and teaches assigned courses; manages their learners and cohorts; records attendance, grading, and feedback.
- **Assistant/assessor:** performs delegated session, attendance, grading, or competency-assessment tasks.
- **Learner/student/trainee:** consumes assigned learning, attends sessions, submits work, takes assessments, views feedback, and receives credentials.
- **Guardian/sponsor (optional capability):** views only the permitted learner information for linked learners.
- **Public verifier:** checks whether a credential reference is valid and unrevoked, seeing only its public verification fields.

A user may hold different roles in different organizations. A single account may be a teacher in one organization and a learner in another.

### 4.2 Authorization requirements

- Every organization-owned record must resolve to an organization context.
- Every read and write must verify the user's active membership and required scope.
- Course and batch assignments further restrict staff access where organization policy requires it.
- Learners may access only their own profile, enrollments, content, submissions, results, attendance summary, and credentials, except where a specifically granted guardian/sponsor role applies.
- Public credential verification must expose only the minimum fields needed to verify authenticity.
- Platform administrators must not gain routine access to learner content merely because they administer the platform. Support access must be explicit, auditable, limited, and justified.
- Authorization must be enforced server-side on page data, mutations, downloads, exam attempts, and background jobs. Hiding a UI control is not authorization.
- Role assignment, membership suspension, and transfer between organizations must be auditable.

Laravel policies/gates are suitable enforcement points for model-level actions; policies should complement, not replace, tenant-scoped query constraints. See [Laravel authorization](https://laravel.com/docs/12.x/authorization).

## 5. Scope and capability map

The complete platform includes:

1. Platform and organization administration
2. Accounts, memberships, invitations, and profiles
3. Organization configuration and branding
4. Programs, courses, modules, lessons, and learning paths
5. Books, documents, links, and video resources
6. Batches, enrollment, capacity, waitlists, and learner movement
7. Calendar, live training sessions, attendance, and session records
8. Announcements, notifications, discussions, and optional direct messaging
9. Quizzes, exams, question banks, assignments, grading, and feedback
10. Practical assessments, competencies, evidence, and reassessment
11. Learner progress, dashboards, analytics, and exports
12. Certificates, badges, credential verification, revocation, and expiry
13. Notes, learner support records, and case follow-up
14. Imports, exports, audit trails, data retention, and privacy operations
15. Security, accessibility, localization, reliability, and operational management

## 6. Functional requirements

### 6.1 Platform and organization management

**ORG-01** The platform shall allow an authorized platform administrator to create, suspend, reactivate, and archive organizations.  
**ORG-02** Each organization shall have a name, stable identifier/slug, status, timezone, default language, contact details, and optional logo/brand settings.  
**ORG-03** An organization owner shall manage organization profile, locale, timezone, academic/training periods, and configurable policies.  
**ORG-04** The system shall support multiple branches/campuses/departments under one organization where enabled. Branches may have staff, schedules, and reporting boundaries.  
**ORG-05** The system shall allow a user to switch between organizations they belong to without mixing organization data.  
**ORG-06** Organization administrators shall invite users by email or approved bulk-import workflow, assign organization-specific roles, resend invitations, revoke invitations, and suspend memberships.  
**ORG-07** The organization shall be able to define custom learner fields, with field type, required status, visibility, and retention classification. Sensitive fields must be permission restricted.  
**ORG-08** Organization status changes shall preserve relevant historical learning, assessment, and credential records according to retention rules.  
**ORG-09** Organization branding shall apply to organization-facing pages, notifications where supported, and issued certificates.  
**ORG-10** Platform-level billing, plan limits, and payments are configurable product capabilities; if enabled, entitlement checks must be distinct from role authorization.

### 6.2 Accounts, authentication, and profiles

**ACC-01** Users shall be able to accept invitations, authenticate, sign out, reset passwords, update permitted profile details, and manage notification preferences.  
**ACC-02** Staff accounts shall support optional or policy-required multi-factor authentication.  
**ACC-03** The system shall support account verification and secure recovery flows.  
**ACC-04** Users shall be able to belong to multiple organizations and hold separate roles in each.  
**ACC-05** A user may have a learner profile in one context and staff profile in another without duplicate accounts.  
**ACC-06** Profile fields shall include configurable identity/contact information, preferred display name, language, timezone, and profile photo if enabled.  
**ACC-07** Administrators shall be able to deactivate or suspend accounts and memberships. Suspension shall prevent new access without silently deleting academic records.  
**ACC-08** User-facing activity histories shall be distinguished from security audit logs.  
**ACC-09** The system shall allow lawful account/data export and deletion or anonymization workflows, subject to retention obligations and organization policy.

### 6.3 Programs, courses, and curriculum

**CRS-01** Authorized staff shall create, edit, duplicate, version, publish, unpublish, archive, and restore courses, subject to lifecycle rules.  
**CRS-02** A course shall support title, code, description, outcomes, level, language, category, tags, estimated duration, prerequisites, owner, instructors, and optional cover image.  
**CRS-03** A program shall be able to contain one or more courses, sequencing rules, program-level outcomes, and completion requirements.  
**CRS-04** Courses shall be structured as ordered modules/units containing ordered lessons and activities.  
**CRS-05** The author shall configure lesson type: text/tutorial, video, reading, external link, live-session reference, quiz, assignment, or practical activity.  
**CRS-06** Lessons shall support rich text, images, captions/transcripts, attachments, links, estimated time, learning objectives, and instructor guidance.  
**CRS-07** Content release rules shall include immediate, sequential/prerequisite, date-based, or instructor-controlled release.  
**CRS-08** Courses shall support draft, review, published, suspended, archived, and retired states. Publication shall validate required metadata and content rules.  
**CRS-09** Course versions shall preserve the version learners were assigned to, or use an explicitly configured migration policy. Changes to published course content must not silently alter a locked assessment or invalidate existing completion history.  
**CRS-10** Staff shall be able to create reusable course/lesson templates and copy content into another course when authorized.  
**CRS-11** Courses shall define learner access mode: assigned cohort, individually enrolled, organization catalog, or public catalog if marketplace behavior is enabled.  
**CRS-12** Courses shall be assignable to one or more batches and may allow individual enrollment if organization policy permits.  
**CRS-13** Course completion requirements shall be configurable from lesson/activity completion, assessment score, attendance, competency sign-off, or authorized instructor approval.  
**CRS-14** Completion requirements shall state whether all conditions or selected conditions are required and how exceptions are recorded.  
**CRS-15** Course owners shall see content revision history, publication history, and who changed key configuration.

### 6.4 Learning resources, books, and media

**RES-01** Authorized staff shall add a resource by upload, external URL, catalog reference, or embedded provider reference.  
**RES-02** Supported resource metadata shall include title, author/source, description, language, tags, version, publication date, audience, license/rights note, and optional ISBN or catalog number.  
**RES-03** Resources shall be attachable to an organization library, program, course, module, lesson, batch, or session.  
**RES-04** The library shall support search and filtering by title, type, author, language, topic, course, and availability.  
**RES-05** Staff shall replace or supersede a resource while preserving its historical references and version details.  
**RES-06** The system shall support common document formats selected by product policy, with size limits and content validation.  
**RES-07** Private resources shall be delivered only after authorization, through a protected application route or expiring signed URL. Do not expose internal storage paths as public URLs. Laravel filesystem supports private files and temporary URLs; see [Laravel filesystem](https://laravel.com/docs/12.x/filesystem).  
**RES-08** The system shall record file metadata (storage disk/key, original filename, media type, size, checksum if used, uploader, scan state) separately from file bytes.  
**RES-09** Uploads shall be validated for allowed formats and size; executable content shall not be served inline. Malware scanning may be integrated.  
**RES-10** The system shall not imply that uploaded books/materials are licensed for redistribution. A rights note and organization policy should support lawful content management.  
**RES-11** Physical-library lending/returns are outside the core requirement unless the product owner confirms that inventory and circulation are needed.

#### Video requirements

**VID-01** Staff shall add YouTube URLs and other supported provider URLs to courses or lessons.  
**VID-02** The system shall validate/normalize supported URL patterns and reject unsafe embed URLs.  
**VID-03** Video metadata may include title, description, duration, transcript/captions, language, and thumbnail.  
**VID-04** Video access in the LMS shall be limited to authorized course users, but the LMS cannot enforce YouTube-level privacy for an unlisted URL.  
**VID-05** The authoring UI shall explain the visibility consequences of public, unlisted, and private videos. An unlisted URL can be shared outside the LMS; private videos require YouTube-side account authorization.  
**VID-06** The product shall not claim a video is securely private merely because the LMS hides its URL. If access-controlled playback is required, integrate a suitable host with signed playback or equivalent controls.  
**VID-07** Video progress tracking shall be treated as an engagement signal, not proof of attention or identity. Completion rules must say whether a learner self-marks completion or the provider exposes supported playback events.  
**VID-08** When embedding third-party media, provide a clear user experience for cookies, external processing, and blocked embeds where applicable.

### 6.5 Enrollment and batches

**ENR-01** Authorized staff shall create, edit, duplicate, open, close, cancel, and archive batches.  
**ENR-02** A batch shall identify organization/branch, program/course, code/name, instructors, assistants, capacity, start/end dates, timezone, enrollment window, status, and schedule.  
**ENR-03** Batch states shall include planned, enrollment-open, active, paused, completed, cancelled, and archived.  
**ENR-04** Authorized staff shall enroll individuals or import a roster, remove/withdraw learners, and transfer learners between batches. Each status change shall record actor, timestamp, and reason where appropriate.  
**ENR-05** Enrollment states shall include invited, pending, active, waitlisted, completed, withdrawn, suspended, and rejected if approval is used.  
**ENR-06** The system shall prevent duplicate active enrollment for the same learner, course/batch, and enrollment period according to configured rules.  
**ENR-07** Capacity and waitlist behavior shall be configurable; any automatic offer or promotion must be auditable and notify affected users.  
**ENR-08** A learner’s course progress shall remain associated with the correct course version and enrollment.  
**ENR-09** Staff shall be able to view roster, contact details permitted by role, enrollment status, and progress summary.  
**ENR-10** Batch closure shall preserve attendance, grades, submissions, and issued credentials.  
**ENR-11** Batch duplication shall copy structure/schedule templates but not learner personal data or assessment results.

### 6.6 Calendar and training sessions

**SES-01** Authorized staff shall schedule sessions against a course, batch, or program.  
**SES-02** Sessions shall support in-person, online, and hybrid formats. Fields shall include title, purpose, start/end time, timezone, location or meeting URL, trainer, assistants, capacity if relevant, agenda, preparation work, and attached resources.  
**SES-03** Session states shall include scheduled, rescheduled, cancelled, completed, and archived.  
**SES-04** The system shall display calendars by learner, staff member, batch, and organization, subject to access rules.  
**SES-05** Recurring sessions shall support defined recurrence and exceptions without generating uncontrolled duplicate records.  
**SES-06** Staff shall record attendance as present, late, absent, excused, or another organization-defined value. Attendance shall be editable only by authorized users, and corrections shall be auditable.  
**SES-07** Attendance may include arrival/departure time, reason, and notes where enabled. Sensitive absence reasons shall be restricted.  
**SES-08** Learners shall see their own session schedule, changes, location/meeting information, and attendance summary.  
**SES-09** Session cancellation or schedule changes shall trigger the configured notification workflow.  
**SES-10** Staff shall record session notes, completion, materials used, and follow-up actions. Staff-only notes must remain private.  
**SES-11** The system shall export a schedule or attendance sheet for authorized staff.  
**SES-12** Calendar integration (iCalendar feed or external calendar sync) shall use revocable, scoped tokens and must not expose private cohort information.

### 6.7 Assessments, exams, quizzes, and assignments

#### Assessment configuration

**ASM-01** Staff shall create and manage quizzes, exams, assignments, oral/practical assessments, and assessment templates.  
**ASM-02** Assessment fields shall include title, instructions, type, course/batch scope, availability window, duration, attempts, pass threshold, scoring method, grading visibility, accommodation settings, and status.  
**ASM-03** Assessment states shall include draft, scheduled, open, paused, closed, grading, released, and archived.  
**ASM-04** Staff shall define how an assessment contributes to a course or program result and whether it is required for completion.  
**ASM-05** Staff shall version an assessment after learner attempts exist; existing attempts must retain the version and rules under which they were taken.  
**ASM-06** Staff shall create question banks with topic, outcome, difficulty, language, and status metadata.  
**ASM-07** Supported question types shall include single choice, multiple select, true/false, short text, essay, matching, ordering, fill-in-the-blank, file submission, and rubric-scored practical assessment.  
**ASM-08** Questions shall support points, feedback, answer explanations, media, and optional random selection.  
**ASM-09** Randomized tests shall store the exact question/option ordering presented for each attempt.  
**ASM-10** Assessment instructions shall specify allowed materials, collaboration rules, identity requirements, and submission expectations where relevant.

#### Attempt and submission behavior

**ASM-11** Learners shall see assessment availability, attempt count, time limit, due date, instructions, and relevant accommodations before starting.  
**ASM-12** Starting an attempt shall create an immutable attempt record with assessment version, learner, start time, and applicable rules.  
**ASM-13** Answers shall autosave where technically feasible and provide clear save/submission status.  
**ASM-14** The system shall enforce opening/closing time, attempt limits, duration, and late policy on the server.  
**ASM-15** Submission shall be idempotent so retries do not create duplicate finalized attempts.  
**ASM-16** A learner shall receive a submission receipt with timestamp and status.  
**ASM-17** On timer expiry, behavior shall be explicitly configured (auto-submit saved answers, allow grace, or mark incomplete); saved data and event history shall be retained.  
**ASM-18** Accommodations such as extra time shall be applied per learner without exposing private accommodation reasons to other learners.

#### Grading and results

**ASM-19** Objective questions shall be automatically scored according to configured answer keys and partial-credit rules.  
**ASM-20** Essays, file submissions, and practical assessments shall support manual review, rubric scoring, comments, and revision where allowed.  
**ASM-21** Grading changes shall store grader, timestamp, prior value, new value, and reason/comment.  
**ASM-22** Learners shall see grades and feedback only when release rules permit.  
**ASM-23** A regrade or appeal workflow shall allow request, review, decision, and audit history.  
**ASM-24** Course results shall show component scores, weighting, pass status, and completion status using explicit formulas.  
**ASM-25** Assessment integrity controls may include random question pools, order randomization, time limits, attempt logs, and a declaration of conduct. They must not be described as proof against cheating.  
**ASM-26** Remote proctoring, identity-document checks, biometrics, or webcam monitoring are optional integrations and require separate legal/privacy, accessibility, consent, and retention decisions.

### 6.8 Practical skills and competency management

**CMP-01** Staff shall define competencies with title, description, expected evidence, level, and optional framework/standard reference.  
**CMP-02** Competencies shall be mapped to course outcomes, lessons, assessments, programs, and credentials.  
**CMP-03** An assessor shall record outcome, rubric/checklist values, date, context, evidence, assessor identity, and comments.  
**CMP-04** Competency statuses shall be configurable, with a baseline of not assessed, developing, competent, and reassessment required.  
**CMP-05** A competency may require multiple observations or assessors before sign-off.  
**CMP-06** A learner shall see competency results and feedback according to release rules.  
**CMP-07** Reassessment shall preserve earlier results and link each new observation to the competency history.  
**CMP-08** Credential eligibility may require selected competencies to be signed off by authorized assessors.  
**CMP-09** Evidence files shall be private and retained according to organization policy.

### 6.9 Assignments, projects, and learner submissions

**SUB-01** Staff shall create an assignment with instructions, learning outcomes, due date, accepted file types, size limits, individual/group mode, rubric, late policy, and resubmission rules.  
**SUB-02** Learners shall submit text and/or files, view submission receipt, and submit a revision if allowed.  
**SUB-03** Each submission version shall preserve files, submitted time, submitter, and any learner note.  
**SUB-04** Staff shall assess using a score, rubric, written feedback, and/or audio/video feedback where enabled.  
**SUB-05** Group work shall identify members and contribution records if required.  
**SUB-06** Late, missing, excused, and extension statuses shall be explicit.  
**SUB-07** Extension decisions and late-policy overrides shall be auditable.  
**SUB-08** Learners shall only see their own work and permitted group feedback.

### 6.10 Notes, announcements, messaging, and notifications

**COM-01** Staff shall publish announcements to an organization, program, course, batch, or selected audience.  
**COM-02** Announcements shall support draft, scheduled, published, expired, and archived states.  
**COM-03** Staff shall create private notes on a learner, session, or enrollment with author, timestamp, category, and access scope.  
**COM-04** Private notes shall never appear in learner-facing page props, exports, or notifications unless explicitly converted into learner-visible feedback.  
**COM-05** The system shall support in-app and email notifications for invitations, schedule changes, deadlines, exam availability, grades, announcements, and credential issuance. SMS or messaging-provider integrations may be enabled by organization configuration.  
**COM-06** Users shall configure notification preferences where policy permits; essential security and account notices may remain mandatory.  
**COM-07** Notifications shall record channel, template/version, delivery state, attempt time, and failure information without storing unnecessary sensitive content.  
**COM-08** Notifications triggered by a transaction shall only be dispatched after the transaction commits.  
**COM-09** Direct messaging and discussion forums are optional communication modules. If enabled, they require moderation, reporting, retention, and role-boundary requirements.  
**COM-10** Staff messaging must not be represented as emergency support unless a monitored service and response commitment exist.

### 6.11 Learner progress and dashboards

**PRG-01** Learners shall have a dashboard for active courses, next sessions, deadlines, announcements, outstanding work, results, and credentials.  
**PRG-02** Staff dashboards shall show assigned teaching, upcoming sessions, attendance tasks, grading queues, and learners requiring follow-up.  
**PRG-03** Organization dashboards shall summarize enrollment, activity, attendance, completion, pass status, and credentials by permitted scope.  
**PRG-04** Progress shall be computed from explicit completion rules and stored events; manual overrides shall include reason, actor, and date.  
**PRG-05** Lesson tracking may include not started, in progress, complete, and exempt.  
**PRG-06** Inactivity and at-risk indicators shall be configurable, explain their threshold, and avoid claiming to diagnose learner ability.  
**PRG-07** Learners shall be able to resume a course at their last permitted position.  
**PRG-08** Analytics shall distinguish activity signals from verified learning outcomes. Opening a page or playing a video does not prove comprehension.  
**PRG-09** Dashboards and reports shall respect tenant, branch, course, and role boundaries.

### 6.12 Reports, search, and export

**RPT-01** Authorized users shall search learners, courses, batches, sessions, assessments, and resources within their scope.  
**RPT-02** Organization reports shall support filters by period, branch, program, course, batch, instructor, enrollment state, and completion state as relevant.  
**RPT-03** Reports shall include roster, attendance, assessment results, completion, competency status, and credential issuance.  
**RPT-04** Export formats shall include CSV for tabular records and PDF where a formatted report is needed.  
**RPT-05** Exports shall use the same authorization rules as the on-screen report and record actor, scope, time, and export type.  
**RPT-06** Sensitive fields shall be excluded by default and included only with explicit permission.  
**RPT-07** Large exports shall run asynchronously and be delivered through protected, expiring download access.  
**RPT-08** Report definitions shall document formulas, date boundaries, treatment of withdrawn learners, and missing data.

### 6.13 Credentials and certificates

**CRD-01** Authorized staff shall design certificate templates containing organization identity, award name, recipient name, criteria, issuer, issue date, credential identifier, and branding.  
**CRD-02** Templates shall support configurable text, logos, signature blocks, dates, and course/program references.  
**CRD-03** Credential eligibility shall be rule-based and may require course completion, assessment threshold, attendance threshold, competency sign-off, or authorized manual approval.  
**CRD-04** Manual issuance or eligibility override shall require an authorized role and a recorded reason.  
**CRD-05** The system shall generate a unique, non-sequential public verification reference.  
**CRD-06** Learners shall access and download issued credentials from their profile.  
**CRD-07** A public verification page shall show only issuer, credential title, recipient name or configured privacy-preserving display, issue date, status, and evidence/criteria approved for public disclosure.  
**CRD-08** Authorized staff shall revoke, expire, correct, and reissue credentials with reason and full audit history. A revoked credential shall remain verifiable as revoked, not disappear without trace.  
**CRD-09** Credential status shall include issued, expired, revoked, and superseded.  
**CRD-10** Credentials shall be associated with the exact course/program version and assessment evidence that qualified the learner.  
**CRD-11** PDF certificates are required. Structured, portable badges aligned to 1EdTech Open Badges 3.0 are a standards-based extension to the credential capability. The standard describes achievement and recipient information with verification support: [Open Badges 3.0 specification](https://standards.1edtech.org/open-badges/specifications/standards/v3p0).  
**CRD-12** The system shall avoid misleading language such as “licensed,” “accredited,” or “government approved” unless the organization has verified authority to make that claim.

### 6.14 Learner support and case follow-up

**SUP-01** Authorized staff shall record support actions, follow-up dates, and status for a learner where enabled.  
**SUP-02** Support records shall have explicit access categories and shall be excluded from general teacher views unless permission is granted.  
**SUP-03** Staff shall be able to record a referral or action owner and mark it open, in progress, resolved, or closed.  
**SUP-04** The platform shall not label an automated progress alert as a clinical, behavioral, or legal conclusion.  
**SUP-05** Organizations shall define how long support records are retained and who can access them.

### 6.15 Import, migration, and archival

**IMP-01** Authorized administrators shall import learner rosters and selected course/resource metadata from a documented CSV template.  
**IMP-02** Imports shall validate rows, preview changes, detect duplicates, and report row-level errors before finalization.  
**IMP-03** Import jobs shall be idempotent or provide a clear duplicate-handling choice.  
**IMP-04** Bulk actions shall be permission checked and auditable.  
**IMP-05** Authorized users shall export their organization's data in documented formats.  
**IMP-06** Archival shall preserve historical associations and should be reversible where policy allows.  
**IMP-07** Deletion shall distinguish removable drafts from records that must be retained for academic, financial, legal, or credential history.  
**IMP-08** A data portability package shall include a documented mapping of exported entities and identifiers.

### 6.16 Audit trail

**AUD-01** The system shall log security-relevant and educationally significant events, including authentication changes, role changes, membership changes, enrollment transfers, attendance edits, assessment submissions, grading changes, progress overrides, credential issue/revoke, exports, and support access.  
**AUD-02** Audit entries shall include actor, action, entity, organization, timestamp, and relevant before/after values or reason without copying unnecessary sensitive data.  
**AUD-03** Audit records shall be append-only to normal application roles.  
**AUD-04** Authorized auditors shall filter and export audit history within permitted scope.  
**AUD-05** Audit retention shall be configurable and documented.

## 7. Business rules

1. **Tenant ownership:** Every organization-owned record belongs to exactly one tenant; cross-tenant relationships are forbidden unless an explicit platform-level feature authorizes them.
2. **Membership scope:** Organization roles apply only while the membership is active. Account suspension and membership suspension are distinct.
3. **Published content:** Learners only see content released to their enrollment, cohort, schedule, and release rule.
4. **Historical integrity:** Attempts, grades, attendance, competency observations, and credentials retain the versions and rules used when recorded.
5. **Assessment finality:** Finalized submissions cannot be silently overwritten. Corrections are new events or audited amendments.
6. **Completion:** Course/program completion is derived from configured rules; exceptions require an authorized override with reason.
7. **Credential issuance:** Issuance is permitted only after eligibility is satisfied or an authorized exception is recorded.
8. **Time:** Store timestamps consistently (UTC recommended); display in the user's or event's configured timezone. Date-only deadlines must not shift because of timezone conversion.
9. **Capacity:** Enrollment may not exceed capacity unless an authorized override or waitlist promotion is recorded.
10. **File access:** A file's existence or identifier does not grant access; access depends on the parent resource and current authorization.
11. **Notes:** Staff-only notes are never learner-visible by default.
12. **Course versioning:** Published changes must not rewrite historical achievement evidence.
13. **Multiple roles:** A person who is both staff and learner must not receive staff access to their own or another learner's records outside assigned scope.
14. **Data minimization:** Sensitive personal data is collected only for a defined organizational purpose and is hidden from roles that do not need it.

## 8. Non-functional requirements

### 8.1 Security and privacy

- Server-side authorization for every request, background operation, export, and file download.
- Tenant-scoped data access patterns and database constraints where appropriate.
- HTTPS in all deployed environments; secure cookies, CSRF protection, rate limiting, password hashing, session invalidation, and secure recovery.
- MFA support for privileged staff.
- Principle of least privilege and auditable role changes.
- Private file storage by default, generated storage keys, type/size validation, and scanning capability.
- Encryption in transit; encryption at rest according to deployment/storage capabilities.
- Avoid logging passwords, tokens, full assessment answers, private note contents, or unnecessary identity documents.
- Document data retention, deletion, backup, breach response, and access request procedures.
- Use OWASP authentication, authorization, file upload, and logging guidance as design inputs: [Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html), [Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html), [File Upload](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html), [Logging](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html).

### 8.2 Performance and scale

Set measurable service targets during deployment planning. Baseline requirements:

- Common authenticated pages should respond within an agreed p95 target under expected load.
- Lists must paginate and avoid unbounded eager loading.
- Reports, imports, exports, PDF generation, and bulk notifications shall use background jobs when processing may exceed a normal web request.
- Large media must be stored outside MySQL and delivered through suitable storage/CDN infrastructure.
- The system shall support horizontal web and worker scaling without relying on local process memory for durable state.
- Search and analytics may begin with MySQL indexes; specialized search infrastructure can be introduced if measured need arises.

### 8.3 Reliability and recovery

- Use database transactions for multi-record business operations such as finalizing attempts, changing enrollment state, and issuing credentials.
- Queue jobs shall be retryable and idempotent where possible.
- Notifications must not be sent for rolled-back state changes.
- Backups shall cover database and file metadata/content; restore procedures shall be documented and periodically exercised.
- Define recovery point and recovery time objectives before production launch.
- Display recoverable errors and preserve learner work where feasible.

Laravel documents transaction support through its database layer and queue-based background work; use after-commit dispatch for work dependent on committed state. [Laravel database](https://laravel.com/docs/12.x/database), [Laravel queues](https://laravel.com/docs/12.x/queues), [Laravel notifications](https://laravel.com/docs/12.x/notifications).

### 8.4 Accessibility and usability

- Target WCAG 2.2 AA for learner and staff workflows.
- Support keyboard-only operation, screen-reader labels, visible focus, sufficient contrast, captions/transcripts where available, and accessible form errors.
- Use responsive layouts for desktop, tablet, and mobile browsers.
- Design for low bandwidth: small page payloads, resumable or robust uploads where feasible, clear loading/error state, and downloadable text materials.
- Provide understandable language for learners with varying digital literacy.
- Avoid using color as the only status indicator.

### 8.5 Localization

- Support translation of interface strings and organization-authored content as separate concerns.
- Support locale-specific dates, number formatting, calendar conventions, and right-to-left layouts if required.
- Store a timezone per organization and user; sessions retain their event timezone.
- Unicode content and names must be supported.
- A learner-facing course may have language metadata independent of the UI language.

### 8.6 Maintainability and observability

- Keep business decisions out of controllers.
- Use automated application logging, error reporting, queue monitoring, and health checks.
- Use structured logs with correlation/request IDs and redact sensitive values.
- Use migrations and versioned seed data for schema and reference data.
- Maintain documented deployment, backup, queue, scheduler, and secrets procedures.
- Keep third-party integrations behind interfaces/adapters where practical.

## 9. Application architecture and separation of business logic

### 9.1 Required request flow

The implementation shall keep HTTP concerns separate from business rules. A typical request flow:

```
Route / Middleware
    -> Controller (HTTP orchestration only)
        -> Form Request (input validation/normalization)
        -> Policy / authorization check
        -> Application Action / Use Case
            -> Domain rules and domain services
            -> Eloquent models / persistence
            -> Events / queued jobs / integrations
        -> Resource / DTO / Inertia page props
```

### 9.2 Controller responsibilities

Controllers may:

- Accept a validated request or route parameters.
- Resolve the acting user and route-bound entities.
- Invoke authorization policies.
- Call one application action/use case.
- Choose an HTTP response: redirect, Inertia response, download, or error.
- Map domain/application outcomes to response status and flash messages.

Controllers shall not:

- Contain course completion formulas, eligibility rules, grading logic, enrollment policies, credential decisions, or multi-step domain workflows.
- Directly coordinate a sequence of model writes that must succeed atomically.
- Build complex queries that encode business policy.
- Send emails or perform long-running PDF/import/export work inline.
- Trust tenant IDs, role names, or ownership claims supplied by the browser.

### 9.3 Application actions / use cases

Create explicit application actions around meaningful user intents, for example:

- `CreateCourse`, `PublishCourse`, `EnrollLearner`, `TransferEnrollment`
- `ScheduleSession`, `RecordAttendance`
- `StartAssessmentAttempt`, `SaveAssessmentAnswer`, `SubmitAssessmentAttempt`
- `GradeSubmission`, `RecordCompetencyAssessment`
- `CalculateCourseCompletion`, `IssueCredential`, `RevokeCredential`
- `ImportLearners`, `GenerateReportExport`

An action shall accept explicit input (command/DTO or typed arguments), invoke domain rules, manage transactions when needed, and return an explicit result. Actions should be testable without an HTTP request.

### 9.4 Domain services and policies

- Put reusable business calculations and rules in domain services/value objects or focused policy classes, not controllers.
- Examples: `CourseCompletionCalculator`, `AssessmentScorer`, `CredentialEligibilityPolicy`, `EnrollmentCapacityPolicy`, `ScheduleConflictChecker`.
- Domain services should not depend on Inertia, HTTP requests, or presentation components.
- Laravel authorization policies answer whether an actor may perform an operation; domain policies answer whether a business condition is satisfied. Keep these concepts distinct.
- Use events for completed domain facts such as `LearnerEnrolled`, `AssessmentSubmitted`, and `CredentialIssued`; listeners may notify, update projections, or create PDFs.

### 9.5 Persistence and transactions

- Eloquent models represent persistence and relationships; do not turn models into unbounded collections of unrelated workflow logic.
- Repositories are optional. Add them where they provide a real abstraction (complex queries, external persistence, or a stable boundary), not as a blanket wrapper around every Eloquent call.
- Use database transactions for multi-record state transitions.
- Enforce invariants with unique indexes, foreign keys, non-null constraints, and checks where supported, in addition to application validation.
- Use optimistic concurrency/version checks for simultaneous edits to course content, assessment configuration, or grading when lost updates are possible.
- Jobs and events should be dispatched after commit when they depend on committed records.

### 9.6 Presentation boundary with Inertia

- Inertia page props shall contain only the fields required for the page and permitted for the current actor.
- Do not serialize entire models with sensitive relationships by default.
- Use explicit resources/DTOs or page-data builders for complex page props.
- Form validation errors shall map to clear field errors; domain conflicts shall return a clear message and appropriate response.
- File upload progress and submission states should be visible to the user.
- Frontend state is not authoritative for deadlines, grades, permissions, eligibility, or completion.

Laravel's service container supports dependency injection for application actions and policies. Inertia is the server-driven page bridge; use its current documentation and matching Laravel adapter for forms and file uploads. [Laravel container](https://laravel.com/docs/12.x/container), [Inertia.js](https://inertiajs.com/).

## 10. Proposed domain model

This is a conceptual model to guide schema design; exact table names and normalization are implementation decisions.

### Identity and tenancy
- `users`
- `organizations`
- `organization_memberships` (organization, user, role, status, branch scope)
- `branches`
- `invitations`
- `user_preferences`

### Curriculum and content
- `programs`
- `program_versions` or version metadata
- `program_courses`
- `courses`
- `course_versions`
- `course_instructors`
- `modules`
- `lessons`
- `lesson_activities`
- `resources`
- `resource_attachments`
- `content_revisions`

### Cohorts and instruction
- `batches`
- `batch_enrollments`
- `individual_enrollments` (if not represented by batch enrollment)
- `sessions`
- `session_instructors`
- `attendance_records`
- `session_notes`

### Assessment and outcomes
- `assessments`
- `assessment_versions`
- `question_banks`
- `questions`
- `question_options`
- `assessment_attempts`
- `attempt_questions` (the presented snapshot/order)
- `assessment_answers`
- `assignments`
- `submissions`
- `submission_versions`
- `rubrics`
- `rubric_criteria`
- `grades` / `grading_events`
- `competencies`
- `competency_assessments`
- `evidence_files`

### Communication, progress, credentials
- `announcements`
- `announcement_recipients` or audience rules
- `notifications` (Laravel notification records and delivery metadata)
- `learner_notes`
- `support_cases` (if enabled)
- `lesson_progress`
- `course_completion_records`
- `certificate_templates`
- `credentials`
- `credential_events`
- `audit_logs`
- `import_jobs`
- `export_jobs`
- `media_files` (metadata only)

### Data rules

- Most tenant-owned tables should include `organization_id` directly or have a provable parent path to one. Direct tenant IDs improve scoping but require consistency checks.
- Use join tables with unique constraints for memberships, enrollments, instructors, and resource attachments.
- Index tenant ID plus common filters (status, course/batch ID, date, learner ID). Validate with actual query plans as data grows.
- Use foreign keys for integrity and explicit deletion behavior.
- Store large file content in private object storage; MySQL stores metadata and references, not video or book bytes.
- Store assessment snapshots and credential evidence so later content edits do not alter past records.
- Use decimal or integer-scaled values consistently for scores; document rounding and grade conversions.
- Use UTC timestamps and explicit event timezone identifiers for scheduled events.
- Separate immutable event/audit history from mutable current-state rows where traceability matters.

## 11. Key user journeys and acceptance criteria

### 11.1 Teacher creates and publishes a course

1. Teacher creates a draft course, enters outcomes, and creates modules/lessons.
2. Teacher attaches books, files, and supported videos.
3. Teacher configures release and completion rules.
4. Teacher previews the learner view and submits/publishes.
5. System validates required information, records publication/version, and makes content available only to authorized enrollments.

**Acceptance:** A user outside the organization cannot discover the draft, view page props, access lesson resources, or download attached files by guessing URLs.

### 11.2 Training center runs a cohort

1. Manager creates a program/course and a batch with dates, capacity, schedule, trainers, and prerequisites.
2. Staff enroll/import learners and send invitations.
3. Trainer teaches sessions, records attendance, shares resources, and records practical outcomes.
4. Learners see schedule, lessons, tasks, grades, and feedback.
5. Staff close the batch and report outcomes.

**Acceptance:** Moving a learner between batches records actor/reason and does not silently erase prior attendance or attempts.

### 11.3 Learner takes an exam

1. Learner opens an available assessment and reviews the rules.
2. Server validates enrollment, open window, attempt limit, accommodations, and assessment version.
3. Learner answers; autosave status is visible.
4. Learner submits; server finalizes one attempt idempotently.
5. Objective answers are scored; manual items enter grading queue.
6. Results appear only when release policy permits.

**Acceptance:** Refreshing or retrying submission does not duplicate the attempt; after finalization, answer changes require an explicit allowed workflow.

### 11.4 Issue and verify a certificate

1. System computes eligibility from the configured course/program rules.
2. Authorized staff reviews eligible learners or grants a documented exception.
3. System creates a unique credential record and PDF, then notifies the learner.
4. Public verifier checks a non-sequential credential reference.
5. If revoked, verification shows revoked status without exposing unnecessary personal or assessment details.

**Acceptance:** A certificate cannot be issued twice as two active credentials for the same learner and completion unless an authorized reissue/supersession flow is used.

## 12. User interface areas

### Public and account
- Landing/login/invitation acceptance/password recovery
- Public credential verification
- Optional public course catalog and organization profile

### Organization staff
- Organization and branch settings
- Users, memberships, roles, learner profiles
- Program/course builder and resource library
- Batch roster and enrollment
- Calendar/session management and attendance
- Assessments, question banks, grading queue, practical evaluation
- Announcements, private notes, learner support
- Reports, exports, audit history
- Credential templates and issuance

### Learner
- Personal dashboard and profile
- Course/program catalog or assigned courses
- Course player and resource access
- Schedule and attendance
- Assessment attempts and assignment submissions
- Grades, feedback, competency history
- Notifications and credentials

## 13. Integrations and external dependencies

Potential integration boundaries:

- Email delivery provider
- SMS or messaging provider
- Object storage (S3-compatible or equivalent)
- Video hosting provider; YouTube link/embed support
- Calendar feeds/integration
- PDF generation
- Malware scanning
- Payment provider if commercial enrollment is required
- Identity verification or proctoring only if specifically approved and scoped
- Open Badges-compatible credential exchange

Each integration shall have documented failure behavior, credential storage, retry rules, privacy impacts, and a non-integrated fallback where feasible. Third-party access tokens and API secrets must not be sent to the browser unless designed for short-lived direct upload/playback.

## 14. Operational and deployment requirements

- PHP 8.4 runtime.
- Laravel release and all packages must explicitly support PHP 8.4 at implementation time; pin versions and record upgrade policy.
- MySQL as relational system of record, with InnoDB, foreign keys, indexes, and transaction use.
- Inertia with a supported frontend adapter (Vue, React, or Svelte) and version-pinned SSR choice if SSR is adopted.
- Separate web and queue worker processes; scheduled tasks for reminders, cleanup, and recurring workflows.
- Private object storage for learner submissions and restricted resources.
- Environment-specific configuration and managed secrets.
- Centralized error monitoring, uptime checks, queue-failure monitoring, and database/storage capacity monitoring.
- Deployment process shall include migration review, backups, rollback strategy, and post-deploy health checks.
- Define production domains, email deliverability, data residency, backup retention, and disaster recovery before launch.

The exact Laravel major version should be chosen after checking the current PHP compatibility matrix and package ecosystem; framework documentation evolves. The architectural requirement is Laravel with PHP 8.4, not a hard-coded framework release in this document.

## 15. Product decisions requiring owner input

These are product decisions, not missing core requirements:

1. Organization model: public SaaS self-service signup, invite-only organizations, or both.
2. Frontend adapter: Vue, React, or Svelte; SSR requirement.
3. Public catalog and marketplace: yes/no; pricing/enrollment behavior.
4. Physical book inventory and lending: core system or out of scope.
5. Direct messaging and forum: enabled or announcements/Q&A only.
6. Payment, invoicing, and refunds: platform billing, course fees, or no payments.
7. Exact learner data fields and which sensitive documents are necessary.
8. Country/legal jurisdictions, age groups, consent rules, data residency, and retention obligations.
9. Certificate issuer authority and whether standards-based credentials are required.
10. Video privacy level and whether managed hosting is needed.
11. Exam identity verification/proctoring requirements and acceptable privacy trade-offs.
12. Languages, right-to-left support, and accessibility target.
13. Expected tenant count, users per tenant, file sizes, concurrent exams, and traffic targets.
14. Data import sources and legacy migration expectations.
15. Required integrations with employers, government portals, HR systems, or external LMS platforms.
16. Whether guardians/sponsors need access and exactly which learner records they may view.
17. Grade scales, attendance policy, pass rules, credential validity, and appeal process by organization.
18. Support commitments, moderation responsibilities, and incident escalation process.

These decisions should be captured in organization-level configuration where policies legitimately differ; core security and historical-integrity rules should not be configurable away.

## 16. References

Technical references consulted for this requirements analysis:

- [Laravel authorization](https://laravel.com/docs/12.x/authorization)
- [Laravel service container](https://laravel.com/docs/12.x/container)
- [Laravel database transactions](https://laravel.com/docs/12.x/database)
- [Laravel filesystem and temporary URLs](https://laravel.com/docs/12.x/filesystem)
- [Laravel queues](https://laravel.com/docs/12.x/queues)
- [Laravel notifications](https://laravel.com/docs/12.x/notifications)
- [Inertia.js](https://inertiajs.com/)
- [1EdTech Open Badges 3.0](https://standards.1edtech.org/open-badges/specifications/standards/v3p0)
- [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)
- [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)
- [OWASP File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html)
- [OWASP Logging Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)

This document is a product and engineering requirements baseline. Applicable education, employment, privacy, accessibility, consumer protection, copyright, and credential regulations must be confirmed for the jurisdictions and learner populations where the platform will operate.


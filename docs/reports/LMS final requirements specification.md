# Learning Management Platform — Final Requirements Specification

**Document type:** Product and software requirements specification (complete, standalone)
**Status:** Final v2.0 — supersedes the baseline "Complete Requirements Analysis" (`learning-management-platform-requirements.md`), which is left unmodified
**Date:** 2 December 2026
**Technology constraint:** Laravel 13.x, Inertia.js 3.x, MySQL 8.4 LTS, PHP 8.4
**Product scope:** Multi-organization learning and training management for general education, vocational training, and employment-preparation / pre-departure training

---

## 0. Summary and reading conventions

### 0.1 Summary

This document is the final requirements specification for the platform. It keeps **all 176 baseline requirements with their original IDs** (ORG-, ACC-, CRS-, RES-, VID-, ENR-, SES-, ASM-, CMP-, SUB-, COM-, PRG-, RPT-, CRD-, SUP-, IMP-, AUD-), tightens six of them in place where the research showed the baseline wording was too weak to be safe or testable (ACC-02, RES-09, ASM-13, ASM-26, COM-09, CRD-05), and adds 655 new numbered requirements: 128 under the existing prefixes and 527 in 50 new requirement groups. The additions close the four capability families that appear in essentially every 2025–2026 LMS feature list but were absent from the baseline — standards interoperability, governed generative AI, automation rules, and gamification — and the vocational layer that regulators and funders expect: a qualification/unit/element/performance-criteria hierarchy, RPL and credit transfer, internal and external verification, work-based learning logbooks, trainer credentials, resource booking with clash detection, admissions, employment outcomes, pre-departure training, regulator reporting and recertification. Privacy, accessibility and security move from principles to verifiable controls (data-subject workflows with statutory clocks, WCAG 2.2 A/AA with a published conformance report, OWASP ASVS 5.0 Level 2, mandatory MFA for privileged roles, a tenant-isolation release gate, numeric RPO/RTO). The technical baseline is updated to Laravel 13, Inertia 3 and MySQL 8.4 LTS, because Laravel 12 stopped receiving bug fixes on 13 August 2026 and loses security fixes on 24 February 2027 ([Laravel release notes](https://laravel.com/docs/releases)). Every number that is engineering judgement or an owner decision is labelled as such, and facts the researchers could not verify against a primary source are labelled rather than asserted.

### 0.2 Requirement language and labels

| Convention | Meaning |
|---|---|
| **shall** | Mandatory, testable requirement of the target product |
| **should** | Recommended; omission requires a recorded decision |
| **may** | Permitted option |
| **[M]** | Belongs to an optional/configurable module. The module is controlled by a feature flag (ORG-11) and is **off** unless enabled. When the module is enabled, every "shall" inside it is mandatory. Section headings marked **[Module]** apply the label to the whole section |
| **[EJ]** | The number, default or design choice is engineering judgement of the research/drafting team, not a sourced fact; confirm by test or owner sign-off |
| **[OD]** | Owner decision. The value shown is the recommended default and is used until the owner changes it (see section 15) |
| **[UV]** | The supporting fact was not verified against a primary source in the research (search summary, vendor claim, third-party guide, or background knowledge). Verify before relying on it contractually |
| *(tightened)* | A baseline requirement whose wording was strengthened in place; the ID is unchanged |

As in the baseline, there is no MVP cut: every requirement describes the target product, and optional modules are part of that product but are switchable per organization. Delivery sequencing is a delivery-team matter and does not remove requirements.

### 0.3 Evidence caveats that apply throughout

This is a requirements document, not legal advice. Jurisdictional items must be confirmed by counsel for the countries and learner ages actually served. Competitor behaviour for Moodle, TalentLMS, Docebo, Absorb, Thinkific and LearnDash was read from vendor documentation; most Canvas, Brightspace and Blackboard behaviour comes from search summaries of official guides and university help pages and is labelled [UV] where a specific number or label is quoted. Vendor pages are marketing and can overstate capability. Several standards facts (IEEE status of cmi5, Common Cartridge 1.4 final status, LTI Dynamic Registration final status, BigBlueButton and Jitsi API details, AICC) were not confirmed and are written as optional or labelled.

---

## 1. Purpose

This document defines the complete product scope for a platform used by teachers, trainers, schools, training providers, and their learners. It is intended to guide implementation and provide a shared reference for business rules, workflows, data, permissions, and quality expectations.

There is no MVP cut in this specification. All requirements describe the intended product. Implementation can be sequenced by the delivery team, but that sequencing does not remove requirements from the target scope.

The platform shall support two overlapping modes:

1. **General education:** a teacher structures a course into lessons, shares learning resources, teaches students, assigns work, assesses learning, and tracks progress.
2. **Vocational and employment preparation:** a provider organizes cohorts, schedules practical and classroom training, teaches destination- and occupation-specific content, evaluates competencies, records attendance, and issues completion credentials.

The system records learning and training outcomes. It must not represent a credential as government, employer, or regulator-recognized unless the issuing body has actually granted that recognition.

**Additions in this final specification.** The platform also serves a third, overlapping mode:

3. **Regulated vocational, work-based and pre-departure training:** a provider delivers nationally defined units of competency, recognises prior learning, runs internal and external verification, supervises workplace learning, reports to regulators and funders, tracks employment outcomes, and prepares migrant workers through attendance-gated orientation.

A credential, certificate or badge field shall never state or imply regulator recording unless a regulator reference has been stored for it (CRD-21).

## 2. Product goals

- Let organizations manage their teachers, staff, learners, courses, cohorts, sessions, assessments, and credentials in one system.
- Let teachers author reusable lessons and organize complete learning programs.
- Let learners access assigned content, schedule information, assessments, results, and credentials.
- Support instructor-led, self-paced, and blended learning.
- Record attendance, assessment evidence, practical competencies, and decisions with traceable history.
- Protect organization data and learner information through enforceable access control.
- Allow the product to serve a single independent teacher as well as multi-branch training providers and schools.
- Interoperate through open standards (LTI 1.3, SCORM, xAPI/cmi5, QTI, Common Cartridge, OneRoster, Open Badges 3.0, SAML/OIDC/SCIM) so that organizations can bring content, users and tools in and take their data out.
- Give vocational providers the evidence trail that regulators, funders and external verifiers audit: who assessed what, against which criteria, with which credential, verified by whom, and signed when.
- Work for learners on low-end Android phones and poor connections, including offline study of downloaded content.
- Use AI only as a governed, optional, human-supervised aid, and say plainly what the platform will not do.
- Make privacy, accessibility and security claims verifiable through artefacts (conformance report, isolation test gate, data-subject request log, restore drills).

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
| Qualification framework | A configurable multi-level tree of standards (for example qualification → unit of competency → element → performance criterion) with per-organization level labels |
| Unit outcome | A controlled outcome code recorded per learner per unit (for example achieved, not achieved, continuing, RPL granted, credit transfer), distinct from a mark |
| RPL | Recognition of prior learning: an assessed decision that a learner already meets a unit from prior evidence |
| Credit transfer | Granting a unit on the basis of an authenticated prior certificate or transcript, without reassessment |
| Internal verifier (IV/IQA) | A staff member, other than the assessor, who samples assessment decisions for quality assurance |
| External verifier (EV/EQA) | A person from an awarding or regulatory body given time-boxed, read-only access to sampled records |
| Placement | A period of work-based learning for one learner at one host employer under a named workplace supervisor |
| Logbook entry | A dated record of workplace activity and hours submitted by a learner and decided by a supervisor |
| Gradebook | The per-course structure of grade items, categories, weights and calculation rules that produces course results |
| Posting policy | The rule deciding when a recorded grade, comment, annotation and rubric result become visible to the learner |
| Availability condition | A rule (date, completion, grade range, group, profile field, enrolment-relative offset) combined with AND/OR/NOT that controls access to content |
| Packaged content | Third-party learning content delivered as SCORM 1.2/2004 or cmi5 packages, H5P interactives, or LTI 1.3 tools |
| LRS | Learning Record Store: the xAPI component that stores and serves activity statements |
| Feature flag | A platform, organization or course-level switch that enables an optional module or feature |
| Sub-processor | A third party engaged by the platform to process tenant personal data (email, SMS, storage, video, AI) |
| Support grant | A time-boxed, reasoned, audited authorisation for platform staff to access one organization's data |
| Signature record | Evidence of a signing act: signer, role, authentication method, time, device and a hash of the exact record version signed |
| Applicant | A person in the admissions pipeline who is not yet an enrolled learner |
| Tracer wave | A scheduled follow-up of graduates at a defined interval after completion to record employment outcomes |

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

Laravel policies/gates are suitable enforcement points for model-level actions; policies should complement, not replace, tenant-scoped query constraints. See [Laravel authorization](https://laravel.com/docs/13.x/authorization).

### 4.3 Additional actors in this final specification

- **Internal verifier / quality assurer:** samples assessment decisions and validation records; cannot verify their own assessment decisions (VER-05).
- **External verifier:** time-boxed, read-only access to a defined sample (VER-08).
- **Workplace supervisor:** an external, limited-scope user who approves logbook entries and signs milestones for assigned learners only (WBL-03).
- **Employer / sponsor / funder contact:** views attendance, completion and credential status for the learners in a seat block or funded cohort, within consent rules (GDN-10).
- **Observer:** a read-only course-scoped role for inspectors, mentors or auditors (GDN-12).
- **Applicant:** completes applications, documents and agreements before enrolment (ADM-02).
- **Invigilator:** signs off supervised-centre assessment sittings (ASM-32).
- **API client / integration:** a machine identity bound to one organization and a set of scopes (API-03).

The baseline role list in 4.1 is retained as the set of **system role templates**. Roles are bundles of permissions assigned in a scope; organizations may define custom roles (section 6.17). The authorization requirements in 4.2 apply without exception to custom roles, API clients, webhooks, LTI services, SCIM, xAPI and background jobs.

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
16. Custom roles, permission matrix, feature flags and automation rules
17. Single sign-on, SCIM provisioning, passkeys, self-registration and join codes
18. Guardian, sponsor, employer and observer access
19. Gradebook, grading periods, marking workflow, moderation, peer and self assessment
20. Completion conditions and conditional release
21. In-course groups, discussion forums, surveys and course evaluations
22. Interactive and packaged content (H5P, SCORM, xAPI, cmi5), LTI 1.3, QTI and Common Cartridge, OneRoster
23. Live virtual classroom integration and calendar interoperability
24. AI features with governance, and explicit non-requirements
25. Gamification, retrieval practice and learner tools
26. Mobile, offline and low-connectivity delivery
27. Commerce (course fees) and tenant plan billing
28. Vocational capabilities: qualification frameworks, RPL and credit transfer, verification, work-based learning, trainer credentials, resource booking, admissions, employment outcomes, pre-departure training, regulator and funder reporting, recertification and CPD, portfolios and signed declarations
29. Public API and webhooks
30. Privacy, consent, age and retention operations; accessibility conformance evidence; security assurance; messaging compliance; copyright notice-and-takedown

### 5.1 Core versus optional modules

Core capabilities are always present. Optional modules are switched per organization by feature flag (ORG-11) and, where stated, per course. Default states are recommended defaults [OD].

| Module | Requirement groups | Default |
|---|---|---|
| Core platform | ORG, ACC, CRS, RES, VID, ENR, SES, ASM, CMP, SUB, COM, PRG, RPT, CRD (PDF), IMP, AUD, ROL, CND, GRB, MRK, GRP, SRV, LTL, API, PRV, A11Y, SEC, MSG, CPY, AIN (non-proctoring) | On |
| Learner support records | SUP | Off |
| Guardian / sponsor / observer access | GDN | Off |
| Self-registration and join codes | REG | Off |
| Enterprise identity (SSO, SCIM) | SSO-01..SSO-05, SSO-08..SSO-11 | Off |
| Social sign-in and passkeys | SSO-06, SSO-07 | On (passkeys), Off (social) |
| Peer and self assessment | PAS | On |
| Discussion forums and lesson Q&A | FRM | On for adult-only organizations, Off where minors are enrolled |
| Direct messaging | COM-09, FRM-11 | Off |
| Interactive and packaged content | PKG | On |
| LTI 1.3 platform | LTI | On |
| QTI / Common Cartridge / OneRoster | QCC, ROS | On (import), Off (scheduled SIS sync) |
| Live classroom integration | LIV | Off until a provider is connected |
| AI features | AIG | Off |
| Gamification | GAM | Off |
| Retrieval practice | PRA | On |
| Offline packs and offline attendance | MOB-06..MOB-12 | On |
| SMS / WhatsApp channels | MSG-05..MSG-08 | Off |
| Commerce (course fees) | PAY | Off |
| Tenant plan billing | BIL | On for hosted SaaS, Off for single-organization deployments |
| Verifiable digital credentials (Open Badges 3.0) | CRD-13..CRD-20 | Off |
| Vocational suite | QUA, RPL, VER, WBL, TRN, RSC, ADM, EMP, PDT, RGR, RCT, PFO, SIG | Off; enabled as a suite or per group |
| Automation rules | AUT | On |
| Remote proctoring / lockdown browser integrations | AIN-08..AIN-12 | Off |
| Custom domain and custom sender domain | ORG-12, MSG-03 | Off |

### 5.2 Explicit non-requirements

These are deliberate exclusions. They are testable: the product shall not contain the capability.

**NON-01** The platform shall not present an AI-text "probability" or AI-writing-detector score as evidence of misconduct, and shall not trigger any automated penalty from such a score. Detectors flagged an average of 61.3% of essays by non-native English writers as AI-generated in one study and none of 14 tools exceeded 80% accuracy in another ([Liang et al.](https://doi.org/10.1016/j.patter.2023.100779); [Weber-Wulff et al.](https://doi.org/10.1007/s40979-023-00146-z)); the University of Waterloo discontinued Turnitin's AI detection in September 2025 for unreliability and bias ([University of Waterloo](https://uwaterloo.ca/associate-vice-president-academic/discontinuing-use-ai-detection-functionality-turnitin)).  
**NON-02** The platform shall not infer emotion, affect or attention from a learner's face, voice, keystrokes or video, directly or through any integration. The EU AI Act prohibits emotion inference in education institutions and the prohibition has applied since 2 February 2025 ([AI Act](https://eur-lex.europa.eu/eli/reg/2024/1689/oj)).  
**NON-03** The platform shall not require a room scan as a platform-enforced condition of any assessment ([NPR on *Ogletree v. Cleveland State University*](https://www.npr.org/2022/08/25/1119337956/test-proctoring-room-scans-unconstitutional-cleveland-state-university)).  
**NON-04** The platform shall not store biometric templates (face, fingerprint, voice). Where an organization integrates a biometric attendance device, the platform shall accept only the resulting attendance event (SES-20).  
**NON-05** The platform shall not let AI write a final grade, competency decision, unit outcome, misconduct finding or credential without confirmation by a named, authorised human (AIG-06).  
**NON-06** The platform shall not use learner data for behavioural or targeted advertising, shall not sell it, and shall not use tenant content or learner data to train third-party models (PRV-08, AIG-04).  
**NON-07** The platform shall not implement LTI 1.0, 1.1, 1.2 or 2.0 (OAuth 1.0a); 1EdTech lists them as deprecated ([1EdTech deprecation schedule](https://www.1edtech.org/lti-security-announcement-and-deprecation-schedule)).  
**NON-08** The platform shall not store payment card numbers; only gateway tokens and references (PAY-14).  
**NON-09** Graded, timed assessments shall not be attemptable offline (MOB-10).  
**NON-10** The platform shall not rank or sanction trainers automatically from survey ratings alone; a meta-analysis of 97 multisection studies found no significant correlation between student evaluation ratings and learning ([Uttl et al.](https://tools.bard.edu/wwwmedia/files/99971464/11/Studies%20in%20Educational%20Evaluation.pdf)).  
**NON-11** Individual public leaderboards based on grades shall not exist (GAM-06).  
**NON-12** Physical-library lending remains outside scope (RES-11). A multi-instructor marketplace with revenue-share payouts, affiliates and gifting is outside scope unless the owner opens it as a separate phase (decision 3).  
**NON-13** AICC HACP, Open Badges 2.x issuing, Caliper sensor output, Ed-Fi integration and CalDAV are not required; each may be added later as an optional adapter. AICC status was not verified in the research [UV].  

## 6. Functional requirements

Sections 6.1 to 6.16 keep the baseline requirements verbatim (apart from the six marked *(tightened)*) and then list additions under the same prefix. Sections 6.17 onward are new.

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
**ORG-11** The platform shall provide feature flags at platform, organization and course level; every optional module in section 5.1 shall be controlled by a flag, a higher level shall be able to lock a flag for lower levels, and every flag change shall be audited.  
**ORG-12** [M] An organization shall be able to use a custom domain after proving domain ownership; TLS certificates shall be issued and renewed automatically; resolving the organization from the host shall not bypass any tenant-isolation check (TEN-02).  
**ORG-13** Branding (ORG-09) shall cover logo, colours, favicon, sign-in page, email templates, certificate templates, custom terms and privacy pages, and default language; removal of platform branding shall be a plan entitlement (BIL-02).  
**ORG-14** An organization shall define academic/training periods with start date, end date and a grade close date; after the close date, grade edits in that period shall require a permission-gated, reasoned, audited override. Period weights for a final result shall be configurable.  
**ORG-15** The platform shall provide sandbox organizations for integrators and staff training; sandbox data shall be excluded from billing meters, platform statistics and regulator exports, and shall be visibly marked.  
**ORG-16** When an organization leaves the platform, the platform shall provide a full export (IMP-05, IMP-08), then delete or anonymise its data within a contractual period and issue a deletion certificate (PRV-07). Recommended default: export available for 30 days, deletion completed within 90 days [OD].  
**ORG-17** Each organization shall be assigned a data region at provisioning (PRV-12); the region shall be displayed to organization owners and shall not change without an audited migration.  
**ORG-18** Organization administrators shall see which sub-processors (email, SMS, storage, video, conferencing, AI, payment) are active for their organization (PRV-03).  

### 6.2 Accounts, authentication, and profiles

**ACC-01** *(mobile-first)* Users shall be able to accept invitations, authenticate, sign out, reset passwords, update permitted profile details, and manage notification preferences. The sign-in identifier is the verified mobile number with a password; email is optional and is never required to sign in or recover an account (OpenSpec `mobile-auth`).  
**ACC-02** *(tightened)* Multi-factor authentication shall be mandatory for platform administrators, platform support staff, organization owners, organization administrators, and any role holding export, grade-change, role-assignment or credential-revocation permissions; it shall be offered to every user, and an organization may require it for further roles. Accepted factors are defined in SEC-03.  
**ACC-03** *(mobile-first)* The system shall support account verification and secure recovery flows. Verification and self-service password reset use a one-time passcode sent by SMS to the account's mobile number; an administrator can also reset a password or correct a mobile number (OpenSpec `mobile-auth`, `otp-verification`, `user-administration`).  
**ACC-04** Users shall be able to belong to multiple organizations and hold separate roles in each.  
**ACC-05** A user may have a learner profile in one context and staff profile in another without duplicate accounts.  
**ACC-06** Profile fields shall include configurable identity/contact information, preferred display name, language, timezone, and profile photo if enabled.  
**ACC-07** Administrators shall be able to deactivate or suspend accounts and memberships. Suspension shall prevent new access without silently deleting academic records.  
**ACC-08** User-facing activity histories shall be distinguished from security audit logs.  
**ACC-09** The system shall allow lawful account/data export and deletion or anonymization workflows, subject to retention obligations and organization policy.  
**ACC-10** [OD] The platform shall support learner sign-in by a non-email identifier (username or learner number issued by the organization) for learners without an email address; such accounts shall have a staff-assisted recovery path that is audited. Recommended default: enabled per organization.  
**ACC-11** Users shall see their active sessions and devices and be able to revoke any of them; password change, MFA change and suspension shall invalidate other sessions (SEC-05).  
**ACC-12** Authentication policy shall be evaluated per membership: when a user switches into an organization that enforces SSO or MFA (ORG-05, SSO-03), the platform shall require the satisfying authentication before showing that organization's data.  
**ACC-13** Staff impersonation of another user ("view as") shall require a specific permission, display a persistent banner, record the impersonator on every audit entry created, and block changes to credentials, MFA, signatures and assessment attempts.  
**ACC-14** Profiles shall support first-class, validated external identifiers (national ID, passport number and expiry, learner registration numbers issued by regulators) stored with field-level encryption and restricted visibility (SEC-10).  
**ACC-15** A user shall be able to hold date of birth or an age band; the platform shall derive "minor" status from it and the organization's configured age thresholds (PRV-09).  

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
**CRS-16** [M] Staff shall be able to designate a master course linked to associated courses; synchronisation shall push selected changes, and the master's owner shall be able to lock content, points, due dates and availability dates so associated courses cannot edit them. Each sync shall be logged with its result.  
**CRS-17** Dates, availability, time limits and attempt counts on any activity shall be overridable per learner, per group and per batch. Precedence shall be: learner override, then the most generous applicable group/batch override, then the activity default. Overrides shall be audited and visible to staff as a list.  
**CRS-18** Release rules (CRS-07) shall additionally support release relative to each learner's enrolment or batch start date ("N days after start").  
**CRS-19** Authorized staff shall export a single course as a portable package and import it into another organization or instance, choosing whether to include learner data; an export without learner data shall contain no personal data, and an anonymised-learner-data option shall be available for testing.  
**CRS-20** Programs and learning paths shall support a soft deadline (reminders and overdue status only) and a hard deadline (access or eligibility consequence) per enrolment.  
**CRS-21** Lesson rich text shall be stored as a structured document, rendered through an allow-listed schema, and sanitised on write and on render; mathematical content shall be stored as MathML or as LaTeX rendered to MathML, never as images of equations.  
**CRS-22** Lesson types (CRS-05) shall additionally include interactive content (PKG-01), packaged content (PKG-05, PKG-12), external LTI tool (LTI-01), survey (SRV-01), discussion (FRM-01), flashcard deck (PRA-03) and a branching lesson in which the next page depends on the learner's choice or answer.  
**CRS-23** A course shall be flaggable as a practice/sandbox course that is excluded from reports, billing meters and regulator exports.  
**CRS-24** Authors shall be able to set a target duration and a single stated objective per lesson and attach a knowledge check to any lesson; the builder shall warn when a lesson exceeds the organization's target duration.  
**CRS-25** When a completion or release rule is edited after learners have progress, the platform shall show the number of affected learners before saving and shall apply the behaviour defined in CND-09.  

### 6.4 Learning resources, books, and media

**RES-01** Authorized staff shall add a resource by upload, external URL, catalog reference, or embedded provider reference.  
**RES-02** Supported resource metadata shall include title, author/source, description, language, tags, version, publication date, audience, license/rights note, and optional ISBN or catalog number.  
**RES-03** Resources shall be attachable to an organization library, program, course, module, lesson, batch, or session.  
**RES-04** The library shall support search and filtering by title, type, author, language, topic, course, and availability.  
**RES-05** Staff shall replace or supersede a resource while preserving its historical references and version details.  
**RES-06** The system shall support common document formats selected by product policy, with size limits and content validation.  
**RES-07** Private resources shall be delivered only after authorization, through a protected application route or expiring signed URL. Do not expose internal storage paths as public URLs. Laravel filesystem supports private files and temporary URLs; see [Laravel filesystem](https://laravel.com/docs/13.x/filesystem).  
**RES-08** The system shall record file metadata (storage disk/key, original filename, media type, size, checksum if used, uploader, scan state) separately from file bytes.  
**RES-09** *(tightened)* Uploads shall be validated for allowed formats and size; executable content shall not be served inline. Every uploaded file shall be malware-scanned and shall stay in quarantine, not downloadable by any other user, until its scan state (RES-08) is clean (SEC-08).  
**RES-10** The system shall not imply that uploaded books/materials are licensed for redistribution. A rights note and organization policy should support lawful content management.  
**RES-11** Physical-library lending/returns are outside the core requirement unless the product owner confirms that inventory and circulation are needed.  
**RES-12** Each resource shall carry rights metadata: licence type, rights holder, permitted audience, and licence expiry date. On expiry the resource shall become unavailable to learners and its owner shall be notified in advance.  
**RES-13** Download shall be disableable per resource (view-only delivery); the UI shall state that view-only delivery reduces but does not prevent copying.  
**RES-14** Uploads larger than a configured size shall be resumable (multipart direct-to-storage with per-part retry) and shall show progress, file size and remaining time.  
**RES-15** Files shall be served from an origin separate from the application, with `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff` by default; inline rendering shall be limited to an allow-list of types (SEC-08).  
**RES-16** The resource library shall run an accessibility check on uploaded documents where the format allows and show the result to the uploader (A11Y-09).  

#### Video requirements

**VID-01** Staff shall add YouTube URLs and other supported provider URLs to courses or lessons.  
**VID-02** The system shall validate/normalize supported URL patterns and reject unsafe embed URLs.  
**VID-03** Video metadata may include title, description, duration, transcript/captions, language, and thumbnail.  
**VID-04** Video access in the LMS shall be limited to authorized course users, but the LMS cannot enforce YouTube-level privacy for an unlisted URL.  
**VID-05** The authoring UI shall explain the visibility consequences of public, unlisted, and private videos. An unlisted URL can be shared outside the LMS; private videos require YouTube-side account authorization.  
**VID-06** The product shall not claim a video is securely private merely because the LMS hides its URL. If access-controlled playback is required, integrate a suitable host with signed playback or equivalent controls.  
**VID-07** Video progress tracking shall be treated as an engagement signal, not proof of attention or identity. Completion rules must say whether a learner self-marks completion or the provider exposes supported playback events.  
**VID-08** When embedding third-party media, provide a clear user experience for cookies, external processing, and blocked embeds where applicable.  
**VID-09** A prerecorded video shall not be publishable in a lesson without captions unless an authorised role records a waiver with reason; audio-only media shall have a transcript (A11Y-08).  
**VID-10** Third-party video embeds shall load only after the user activates a placeholder (click-to-load), using the provider's privacy-enhanced domain where one exists; the per-organization embed policy shall be configurable. Whether a privacy-enhanced embed is consent-exempt was not confirmed by a regulator source, so consent-gated loading is the default [UV].  
**VID-11** [M] The platform shall support a managed video host through an adapter offering signed playback, adaptive bitrate, a low-bitrate rendition, an audio-only option and server-reported playback events.  
**VID-12** The player shall offer playback speed, resume from last position, keyboard operation, caption controls and, where a transcript exists, a searchable transcript.  
**VID-13** [M] Machine-generated captions and transcripts (AIG-10) shall be marked as machine-generated until a human edits and approves them.  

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
**ENR-12** A course or batch shall support several enrolment methods at once, each individually enabled, disabled and ordered: manual, roster import, self-enrolment with join code (REG-03), rule-based auto-enrolment (ENR-13), linked enrolment from another course, paid enrolment (PAY-02), admission offer acceptance (ADM-10), and LTI/SIS provisioning (ROS-02). Disabling a method shall not delete existing enrolments made by it.  
**ENR-13** Authorized staff shall define audience rules (role, branch, custom field value, employer, destination, group) that automatically enrol matching users, including users who match later; each automatic enrolment shall record the rule that caused it.  
**ENR-14** An enrolment shall support a recorded break in learning with start date, expected return date and reason; during a break no attendance, logbook hours or progress deadlines shall accrue, and on return planned end dates and deadlines shall be recalculated and the change audited.  
**ENR-15** A course shall be able to expose designated lessons for preview or guest access without enrolment; guests shall never see learner data, discussions or assessments.  
**ENR-16** Where commerce is enabled, the link between payment status and enrolment access shall follow configurable rules (grace period, suspend access, block credential) (PAY-06).  
**ENR-17** [M] An enrolment in a program mapped to a qualification shall carry per-unit enrolments with activity start and end dates and a unit outcome (QUA-06).  
**ENR-18** An organization shall be able to sell or allocate a seat block to an employer or sponsor, whose delegated manager assigns learners to seats within the block's size and validity (PAY-11, GDN-10).  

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
**SES-13** Scheduling shall detect clashes for trainer, room, equipment, batch and learner; each clash type shall be configurable as blocking or warning, and overriding a warning shall require a recorded reason (RSC-05).  
**SES-14** Trainers shall be able to open an in-person check-in using a rotating QR code or short session code that is valid only during the session window and accepts one check-in per learner; the trainer shall be able to override any result, and manual marking shall always remain available.  
**SES-15** Attendance shall be recordable offline on a trainer's device and synchronised later with both the device-recorded time and the server-received time stored, and with duplicate protection (MOB-09).  
**SES-16** Attendance rules shall support a percentage basis, an hours basis, or an all-sessions basis per program, with configurable warning levels that notify the learner and assigned staff before the threshold is breached.  
**SES-17** A missed session shall be linkable to a make-up session; the attendance summary shall show how make-up attendance counts toward the rule.  
**SES-18** A session shall support a roster lock time (N hours before start); additions after the lock shall require a permission-gated, reasoned, audited override (PDT-03).  
**SES-19** Calendar feeds (SES-12) shall be iCalendar (RFC 5545) with stable `UID`s, `SEQUENCE` increments on change, cancelled events marked `STATUS:CANCELLED`, correct time-zone data and recurrence with exceptions; tokens shall be unguessable, per user and revocable; meeting join links shall be excludable from feeds ([RFC 5545](https://www.rfc-editor.org/rfc/rfc5545)).  
**SES-20** Where an organization connects an external attendance device, the platform shall accept attendance events through the API with device identifier and capture time, shall store no biometric data, and shall require the organization to record its legal basis before enabling the connection. A Swedish regulator fined a municipality for a facial-recognition attendance trial because less intrusive means existed ([IMY](https://imy.se/en/about-us/arkiv/nyhetsarkiv/facial-recognition-in-school-renders-swedens-first-gdpr-fine)).  
**SES-21** Session notifications should attach an `.ics` invitation so changes and cancellations update the recipient's calendar; one-way push to Google and Microsoft 365 calendars should be supported through user-granted OAuth.  
**SES-22** [M] Trainers shall be able to run in-session polls and quick quizzes whose results are saved to the session record.  
**SES-23** [M] Geofenced check-in shall require explicit organization opt-in, shall use coarse location only, shall retain no location history, and shall always offer a non-location alternative.  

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
**ASM-13** *(tightened)* Answers in online attempts shall autosave per changed answer, and the interface shall show explicit save states (saving, saved with time, offline and will retry, save failed) and submission status (EXM-02).  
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
**ASM-26** *(tightened)* Remote proctoring, identity-document checks, biometrics, or webcam monitoring are optional third-party integrations, off by default, and require separate legal/privacy, accessibility, consent, and retention decisions recorded per organization before enablement; the minimum controls are AIN-08 to AIN-12.  

#### Additions

**ASM-27** Question types (ASM-07) shall additionally include numerical with tolerance and units, calculated/parameterised (values generated per attempt), embedded-answer (cloze), drag-and-drop onto image or hotspot, stimulus groups (one passage or media item with several questions) and non-scored description items. Every drag-based type shall have a non-drag alternative (A11Y-05).  
**ASM-28** For assessments allowing several attempts, staff shall choose the recorded grade as highest, average, first or last attempt, shall be able to enforce a delay between attempts, and shall be able to let each attempt start from the previous attempt's answers.  
**ASM-29** Result review shall be configurable as a matrix of what is shown (the attempt, correctness, marks, specific feedback, general feedback, correct answers, overall feedback) by when (during the attempt, immediately after, later while open, after close).  
**ASM-30** Staff shall choose question behaviour (deferred feedback, immediate feedback, interactive with hints and multiple tries) and navigation (free, or sequential without going back), and questions per page.  
**ASM-31** Staff shall be able to give overall feedback by grade band.  
**ASM-32** Low-intrusion access controls shall include an access code, IP-range or venue restriction, and a supervised-centre mode in which a named invigilator opens the sitting, confirms identity checks and signs off the sitting record (SIG-01).  
**ASM-33** Accommodations (ASM-18) shall include a time multiplier, fixed extra time, extra attempts, extended availability windows and the ability to add time to an in-progress attempt; an accommodation profile on the learner shall apply automatically to every timed assessment and every attempt.  
**ASM-34** An assessment shall distinguish a due date (later attempts are flagged overdue) from a close date (attempts blocked).  
**ASM-35** When a question bank item used by a randomised assessment changes, the assessment owner shall be prompted to adopt or decline the update; attempts already started shall be unaffected (ASM-05, ASM-09).  
**ASM-36** Staff shall see item analysis per question: response distribution, facility (proportion correct) and discrimination, computed only from finalised attempts.  
**ASM-37** Focus-loss, tab-switch, IP and timing events recorded in attempt logs shall be disclosed to learners before the attempt, shown to staff as information only, and shall never trigger an automatic penalty (AIN-06).  
**ASM-38** Timed-attempt behaviour shall conform to the server-authoritative rules in EXM-01..EXM-10.  
**ASM-39** Regrading after an answer-key correction shall be an explicit action that previews the affected attempts and score changes, records the reason, and never lowers a released result without a permission-gated confirmation.  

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
**CMP-10** Where a competency is evidenced repeatedly, the mastery status shall be calculated by a configured method: most recent result, highest result, achieved N times, or decaying average; the method and its parameters shall be stored with each calculated status.  
**CMP-11** One evidence item shall be mappable to many criteria, competencies and units; a coverage view shall show, per learner, which criteria have sufficient evidence and which have gaps.  
**CMP-12** Evidence items shall carry a type (observation, product or work sample, photo or video, witness testimony, third-party report, question-and-answer record, certificate), captured-at time, captured-by, context and an authenticity declaration.  
**CMP-13** A learner shall be able to complete a self-assessment against a competency set before assessment; the result shall be visible to the assessor and shall never count as an assessment decision.  
**CMP-14** Completing a mapped activity shall be able to attach evidence to a competency, send it for review, or mark the competency achieved, as configured per mapping.  
**CMP-15** After an attempt, the learner shall be shown the lessons mapped to the competencies they missed (PRA-05).  
**CMP-16** An organization shall be able to define a skills framework, optionally mapped to an external taxonomy, and show skills on badges and certificates.  
**CMP-17** [M] Before an assessor records a competency decision, the platform shall check the assessor's eligibility under TRN-03.  

### 6.9 Assignments, projects, and learner submissions

**SUB-01** Staff shall create an assignment with instructions, learning outcomes, due date, accepted file types, size limits, individual/group mode, rubric, late policy, and resubmission rules.  
**SUB-02** Learners shall submit text and/or files, view submission receipt, and submit a revision if allowed.  
**SUB-03** Each submission version shall preserve files, submitted time, submitter, and any learner note.  
**SUB-04** Staff shall assess using a score, rubric, written feedback, and/or audio/video feedback where enabled.  
**SUB-05** Group work shall identify members and contribution records if required.  
**SUB-06** Late, missing, excused, and extension statuses shall be explicit.  
**SUB-07** Extension decisions and late-policy overrides shall be auditable.  
**SUB-08** Learners shall only see their own work and permitted group feedback.  
**SUB-09** A submission shall have draft and submitted states; staff shall be able to require an explicit submit action and to revert a submission to draft with a reason.  
**SUB-10** Reopening for a further attempt shall be configurable as manual, automatic after grading, or automatic until a pass.  
**SUB-11** An assignment shall distinguish three dates: open date, due date (later submissions accepted and flagged late) and cut-off date (submissions blocked); a separate "grade by" date shall place the task on the grader's to-do list.  
**SUB-12** An automatic late policy shall be configurable as a deduction of X% per day or per hour late with a lowest-possible-grade floor; an automatic missing-work policy shall assign a configured percentage. Changing either policy after grades exist shall preview the affected grades and require confirmation (GRB-10).  
**SUB-13** Group assignments shall support "one member submits for the group" and "every member must submit", per-group due dates, and individual grade adjustment within a group.  
**SUB-14** Staff shall be able to require a submission statement (own-work declaration) and to set an AI-use policy per assignment (not allowed, allowed with disclosure, allowed), shown to learners with a disclosure field at submission.  
**SUB-15** Assignments shall support word limits, accepted file types and size limits enforced on the server.  
**SUB-16** [M] Learners shall be able to draft inside the platform with draft history retained; paste events shall be indicated to graders as process information, not as a finding (AIN-04).  
**SUB-17** Staff shall be able to record an oral follow-up (viva) linked to a submission, with date, participants, notes and outcome.  

### 6.10 Notes, announcements, messaging, and notifications

**COM-01** Staff shall publish announcements to an organization, program, course, batch, or selected audience.  
**COM-02** Announcements shall support draft, scheduled, published, expired, and archived states.  
**COM-03** Staff shall create private notes on a learner, session, or enrollment with author, timestamp, category, and access scope.  
**COM-04** Private notes shall never appear in learner-facing page props, exports, or notifications unless explicitly converted into learner-visible feedback.  
**COM-05** The system shall support in-app and email notifications for invitations, schedule changes, deadlines, exam availability, grades, announcements, and credential issuance. SMS or messaging-provider integrations may be enabled by organization configuration.  
**COM-06** Users shall configure notification preferences where policy permits; essential security and account notices may remain mandatory.  
**COM-07** Notifications shall record channel, template/version, delivery state, attempt time, and failure information without storing unnecessary sensitive content.  
**COM-08** Notifications triggered by a transaction shall only be dispatched after the transaction commits.  
**COM-09** *(tightened)* Direct messaging and discussion forums are configurable communication modules. When enabled they shall meet the moderation, reporting, retention and role-boundary requirements in FRM-01 to FRM-13 and CPY-03, and the protective defaults for minors in FRM-08.  
**COM-10** Staff messaging must not be represented as emergency support unless a monitored service and response commitment exist.  
**COM-11** Deadline reminders shall be configurable per organization and overridable per course. Recommended default: 7 days before, 48 hours before, and when overdue [OD], matching the cadence documented for Moodle assignments ([Moodle Assignment settings](https://docs.moodle.org/en/Assignment_settings)).  
**COM-12** Staff shall be able to receive notifications of new submissions, overdue work and items awaiting grading, individually or as a digest.  
**COM-13** Users shall be able to choose immediate or digest (daily or weekly) delivery per notification category and to set quiet hours; mobile push notifications shall follow the same preferences.  
**COM-14** Staff shall be able to send a message to a filtered learner segment (for example not yet submitted, below attendance threshold, inactive N days); the filter used shall be stored with the message.  
**COM-15** Reminder escalation shall be configurable so that an unresolved item notifies, in order, the learner, the assigned staff member and a manager, employer contact or guardian where such a link exists and policy permits.  
**COM-16** Notification content sent by email, SMS or push shall not contain grades, health information, accommodation reasons or secrets; such content shall be shown only after sign-in (MSG-04).  
**COM-17** The platform shall record whether a learner has opened released feedback and show this to the grader.  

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
**PRG-10** Learners shall have a unified to-do list and timeline of due work, sessions and expected-completion dates across all their courses.  
**PRG-11** Each course shall show a progress indicator and completion checklist derived from the completion conditions (CND-01).  
**PRG-12** At-risk indicators (PRG-06) shall be rule-based by default (missed sessions, overdue work, inactivity, failed attempts); each flag shall display the rule and data that raised it, shall be visible to staff only, and shall never apply a sanction automatically. An evaluation of a statewide early-warning system could not rule out zero effect on graduation, so flags are prompts for human follow-up, not predictions to act on ([Perdomo et al.](https://arxiv.org/pdf/2304.06205.pdf)).  
**PRG-13** Staff dashboards shall list overrides, extensions and accommodations in force for their learners.  
**PRG-14** A learner shall be able to download a learner record (courses, results, competencies, unit outcomes, attendance summary, credentials) that honours result-release rules.  

### 6.12 Reports, search, and export

**RPT-01** Authorized users shall search learners, courses, batches, sessions, assessments, and resources within their scope.  
**RPT-02** Organization reports shall support filters by period, branch, program, course, batch, instructor, enrollment state, and completion state as relevant.  
**RPT-03** Reports shall include roster, attendance, assessment results, completion, competency status, and credential issuance.  
**RPT-04** Export formats shall include CSV for tabular records and PDF where a formatted report is needed.  
**RPT-05** Exports shall use the same authorization rules as the on-screen report and record actor, scope, time, and export type.  
**RPT-06** Sensitive fields shall be excluded by default and included only with explicit permission.  
**RPT-07** Large exports shall run asynchronously and be delivered through protected, expiring download access.  
**RPT-08** Report definitions shall document formulas, date boundaries, treatment of withdrawn learners, and missing data.  
**RPT-09** Authorized users shall schedule any report for recurring delivery (weekly, monthly, on a date); delivery shall be a notification with a protected download link, never an attachment containing personal data.  
**RPT-10** [M] A report builder shall let authorized users choose entities, columns, filters, grouping and aggregates within their scope and save the definition; saved definitions shall document their formulas (RPT-08).  
**RPT-11** Reports shall support disaggregation by funder, project, employer and configured demographic fields (sex, age band, disability, region), subject to RPT-06 and a minimum cell size below which counts are suppressed. Recommended minimum cell size: 5 [EJ][OD].  
**RPT-12** Exports shall be available as CSV (UTF-8, optional byte-order mark) and XLSX; cells beginning with `=`, `+`, `-` or `@` shall be neutralised against formula injection.  
**RPT-13** Every chart shall have an accessible data-table alternative (A11Y-11).  
**RPT-14** Search (RPT-01) shall filter by organization on every query and shall respect enrolment and release rules for content results.  
**RPT-15** Usage reports shall cover AI calls (AIG-08), SMS, storage, video minutes and active learners against plan limits (BIL-03).  

### 6.13 Credentials and certificates

**CRD-01** Authorized staff shall design certificate templates containing organization identity, award name, recipient name, criteria, issuer, issue date, credential identifier, and branding.  
**CRD-02** Templates shall support configurable text, logos, signature blocks, dates, and course/program references.  
**CRD-03** Credential eligibility shall be rule-based and may require course completion, assessment threshold, attendance threshold, competency sign-off, or authorized manual approval.  
**CRD-04** Manual issuance or eligibility override shall require an authorized role and a recorded reason.  
**CRD-05** *(tightened)* The system shall generate a unique, non-sequential public verification reference carrying at least 128 bits from a cryptographically secure random source; time-ordered identifiers (ULID, UUIDv7) shall not be used for it [EJ].  
**CRD-06** Learners shall access and download issued credentials from their profile.  
**CRD-07** A public verification page shall show only issuer, credential title, recipient name or configured privacy-preserving display, issue date, status, and evidence/criteria approved for public disclosure.  
**CRD-08** Authorized staff shall revoke, expire, correct, and reissue credentials with reason and full audit history. A revoked credential shall remain verifiable as revoked, not disappear without trace.  
**CRD-09** Credential status shall include issued, expired, revoked, and superseded.  
**CRD-10** Credentials shall be associated with the exact course/program version and assessment evidence that qualified the learner.  
**CRD-11** PDF certificates are required. Structured, portable badges aligned to 1EdTech Open Badges 3.0 are a standards-based extension to the credential capability. The standard describes achievement and recipient information with verification support: [Open Badges 3.0 specification](https://standards.1edtech.org/open-badges/specifications/standards/v3p0).  
**CRD-12** The system shall avoid misleading language such as “licensed,” “accredited,” or “government approved” unless the organization has verified authority to make that claim.  
**CRD-13** [M] The platform shall issue credentials as Open Badges 3.0 `OpenBadgeCredential`s conforming to the W3C Verifiable Credentials Data Model 2.0, with issuer profile, `validFrom`, optional `validUntil`, and a subject containing achievement, criteria and optional evidence and alignment to competencies (CMP-02). The Verifiable Credentials 2.0 family became W3C Recommendations on 15 May 2025 ([W3C](https://www.w3.org/news/2025/the-verifiable-credentials-2-0-family-of-specifications-is-now-a-w3c-recommendation)).  
**CRD-14** [M] Verifiable credentials shall be secured with a Data Integrity proof using `eddsa-rdfc-2022` and should also support `ecdsa-sd-2023`, the two suites named in 1EdTech's issuer certification tests ([Open Badges 3.0 certification guide](https://www.imsglobal.org/spec/ob/v3p0/cert/)). Availability of a maintained PHP library for RDF canonicalisation and these suites was not established and is a delivery risk to resolve before commitment [UV].  
**CRD-15** [M] Each organization shall have its own issuer identity and signing keys; private keys shall be held in a managed key store, shall not be exportable by organization users, shall support rotation, and retired public keys shall remain resolvable so earlier credentials still verify, including after the organization leaves the platform (ORG-16).  
**CRD-16** [M] Each verifiable credential shall carry a `credentialStatus` of type `BitstringStatusListEntry`; the platform shall publish signed status-list credentials of at least 131,072 entries with randomly allocated indexes, cacheable and without per-recipient URLs, and shall update them on revocation or suspension within a stated time. Recommended maximum: 15 minutes [EJ]. The size and privacy rules come from the W3C Recommendation ([Bitstring Status List v1.0](https://www.w3.org/TR/vc-bitstring-status-list/)).  
**CRD-17** [M] Learners shall download a verifiable credential as JSON and as a baked image, share a link, and push it to an external wallet or host through the Open Badges 3.0 API.  
**CRD-18** [M] The public verification page (CRD-07) shall perform and display cryptographic verification (proof, issuer key, status list, validity dates), and its result shall match independent verification of the same credential.  
**CRD-19** [M] The recipient identifier in a verifiable credential shall be configurable as email, hashed email, decentralised identifier or name only; the default shall be the most minimal option that the receiving wallet supports.  
**CRD-20** [M] The platform should issue CLR 2.0 credentials aggregating a learner's achievements and may export data conforming to the European Learning Model v3.x for sealing by the organization's own eIDAS seal; the platform shall not claim to seal Europass credentials itself ([Europass](https://europass.europa.eu/en/how-issue-european-digital-credentials-learning)).  
**CRD-21** A credential shall carry a "regulator-recorded" field (yes/no) with the regulator name and reference number; templates and verification pages shall display recognition wording only when this field is yes (CRD-12).  
**CRD-22** A credential template shall define a validity rule: no expiry, fixed date, N months from issue, or end of a calendar period; expiry dates shall be computed at issue and stored.  
**CRD-23** An organization shall be able to require a multi-step approval chain before issuance (for example assessor, centre head, awarding authority); each step shall record approver, time, decision and comment, and issuance shall occur only after the final approval.  
**CRD-24** Certificate PDFs shall be rendered once at issue, stored immutably in private storage with a checksum, and re-served from storage; they shall not be re-rendered from the current template. PDFs shall be tagged for accessibility (PDF/UA) and shall embed fonts for the scripts used.  
**CRD-25** Printed and PDF certificates shall carry the verification reference as text and as a QR code that resolves to the verification page.  
**CRD-26** The platform shall maintain an immutable, exportable register of credentials issued (number, recipient, award, issue date, status, issuer, approvers) for statutory inspection.  
**CRD-27** When the central issuing workflow is unavailable, staff shall be able to queue issuance and produce a printable provisional attendance or completion statement that is marked provisional and carries no verification reference until issuance completes. A reported outage of a government training portal left hundreds of migrants unable to collect mandatory certificates ([Dhaka Tribune](https://www.dhakatribune.com/bangladesh/384697/bmet-server-glitch-leaves-hundreds-of-migrant)) [UV].  

### 6.14 Learner support and case follow-up

**SUP-01** Authorized staff shall record support actions, follow-up dates, and status for a learner where enabled.  
**SUP-02** Support records shall have explicit access categories and shall be excluded from general teacher views unless permission is granted.  
**SUP-03** Staff shall be able to record a referral or action owner and mark it open, in progress, resolved, or closed.  
**SUP-04** The platform shall not label an automated progress alert as a clinical, behavioral, or legal conclusion.  
**SUP-05** Organizations shall define how long support records are retained and who can access them.  
**SUP-06** The platform shall keep a complaints and appeals register covering any subject (grades, conduct findings, RPL decisions, data protection, service), with acknowledgement time, owner, status, decision, reasons and outcome communicated; data-protection complaints shall follow PRV-15.  
**SUP-07** A support record shall be convertible into a periodic progress review with a template, targets and, where the vocational suite is enabled, tripartite signatures (WBL-10).  

### 6.15 Import, migration, and archival

**IMP-01** Authorized administrators shall import learner rosters and selected course/resource metadata from a documented CSV template.  
**IMP-02** Imports shall validate rows, preview changes, detect duplicates, and report row-level errors before finalization.  
**IMP-03** Import jobs shall be idempotent or provide a clear duplicate-handling choice.  
**IMP-04** Bulk actions shall be permission checked and auditable.  
**IMP-05** Authorized users shall export their organization's data in documented formats.  
**IMP-06** Archival shall preserve historical associations and should be reversible where policy allows.  
**IMP-07** Deletion shall distinguish removable drafts from records that must be retained for academic, financial, legal, or credential history.  
**IMP-08** A data portability package shall include a documented mapping of exported entities and identifiers.  
**IMP-09** Imports shall be two-phase: upload, then validation and preview stored against the import job, then confirmation, then application in chunks; a file checksum plus each row's natural key shall make re-running the same file idempotent.  
**IMP-10** Import sources shall include OneRoster CSV (ROS-01), QTI and Common Cartridge packages (QCC-01, QCC-04), SCORM and cmi5 packages (PKG-05, PKG-12), and grade worksheets (MRK-09).  
**IMP-11** Authorized staff shall export an audit evidence pack per learner or per batch containing enrolment documents, attendance, assessment evidence, verification records, signatures and credentials, with an index, as one protected bundle.  
**IMP-12** A legal hold shall be placeable on a learner, batch or organization; held records shall be exempt from scheduled deletion until the hold is released, and placing and releasing a hold shall be audited.  
**IMP-13** Imported HTML and package content shall be sanitised, scanned and protected against archive bombs and path traversal before any user can open it (SEC-08).  

### 6.16 Audit trail

**AUD-01** The system shall log security-relevant and educationally significant events, including authentication changes, role changes, membership changes, enrollment transfers, attendance edits, assessment submissions, grading changes, progress overrides, credential issue/revoke, exports, and support access.  
**AUD-02** Audit entries shall include actor, action, entity, organization, timestamp, and relevant before/after values or reason without copying unnecessary sensitive data.  
**AUD-03** Audit records shall be append-only to normal application roles.  
**AUD-04** Authorized auditors shall filter and export audit history within permitted scope.  
**AUD-05** Audit retention shall be configurable and documented.  
**AUD-06** Audited events (AUD-01) shall additionally include SSO and SCIM configuration and provisioning events, API client creation and write calls, webhook configuration, AI feature use, signature acts, support grants and their use, impersonation, feature-flag changes, retention and deletion runs, legal holds, overrides of clash, roster-lock and eligibility rules, and payment adjustments.  
**AUD-07** The application's database account shall have no update or delete privilege on audit tables; audit storage shall be tamper-evident (for example hash chaining or write-once storage) [EJ].  
**AUD-08** Each audit entry shall record request identifier, source IP and user agent, and, where applicable, the impersonator or support grant under which the actor acted.  
**AUD-09** Security logs shall be retained for at least 12 months and AI event logs for at least 6 months. The 12-month figure is a recommended default [EJ][OD]; the 6-month figure follows the EU AI Act deployer log-retention duty for high-risk systems ([AI Act](https://eur-lex.europa.eu/eli/reg/2024/1689/oj)).  
**AUD-10** The platform shall provide a per-learner record of each disclosure or export of that learner's education record to a party outside the organization's staff, viewable by the organization (PRV-13).  

### 6.17 Roles, permissions and scopes

Competing products treat the permission as the unit, the role as an editable bundle, and the scope as the place a role is assigned, with inheritance and locking from above ([Moodle roles and permissions](https://docs.moodle.org/en/Roles_and_permissions); [D2L roles and permissions](https://community.d2l.com/brightspace/kb/articles/4451-about-roles-and-permissions)). The baseline's fixed role list becomes the set of templates.

**ROL-01** Permissions shall be a fixed, code-defined catalogue; the platform shall publish a permission matrix showing, for each system role template, every permission and the scopes in which it applies.  
**ROL-02** The roles in section 4.1 and 4.3 shall exist as system role templates that organizations cannot delete or weaken below the security rules of section 4.2.  
**ROL-03** Organization owners shall create custom roles by cloning a template and selecting permissions; a custom role shall declare the scope types in which it may be assigned.  
**ROL-04** A role shall be assignable at organization, branch, program, course, batch, group or individual-learner scope; individual-learner scope shall be used for guardians, workplace supervisors and mentors.  
**ROL-05** Assignments shall inherit downward (organization to branch to course/batch); an organization shall be able to lock a permission so lower scopes cannot grant or remove it.  
**ROL-06** No user shall grant a permission they do not hold, and no custom role shall contain platform-level permissions.  
**ROL-07** The following shall be separate permissions, never implied by a broader one: include sensitive fields in exports, change a grade after release, override completion, issue or revoke a credential, view support records, view private notes, manage roles, manage SSO and SCIM, manage API clients and webhooks, impersonate, use each AI feature, approve RPL, verify assessments, sign as supervisor, record manual payments and approve refunds.  
**ROL-08** Every authorization decision shall check, in order, active membership in the record's organization, the permission, and the record scope, and shall deny when any check cannot be evaluated.  
**ROL-09** Role and permission changes shall take effect on the user's next request and shall be audited with before and after values.  
**ROL-10** Organizations shall be able to enforce separation-of-duties rules: an assessor shall not verify their own decisions (always enforced); "trainer is not the assessor" shall be configurable per program.  
**ROL-11** Role assignments shall support start and end dates; an expired assignment shall grant nothing.  
**ROL-12** Platform administration shall be a separate authority from organization roles; platform staff shall reach organization data only through a support grant (PRV-16).  
**ROL-13** A user who is both staff and learner in the same organization shall not see staff views of their own records (business rule 13); the permission matrix tests (TST-03) shall cover this case.  

### 6.18 Single sign-on, provisioning and passkeys

Per-organization SSO collides with the one-account-many-memberships model, so policy is evaluated per membership (ACC-12). Laravel's first-party packages do not include SAML or SCIM, per a vendor source, so those need a community package or a hosted broker; the choice is security-critical ([WorkOS](https://workos.com/blog/top-authentication-solutions-laravel-2026)) [UV].

**SSO-01** [M] Each organization shall configure one or more identity providers using SAML 2.0 (service-provider role, SP- and IdP-initiated, metadata import and export, signed assertions required, certificate rotation with overlap) or OpenID Connect (authorization code with PKCE, discovery, `state` and `nonce`, ID-token validation).  
**SSO-02** [M] An organization shall verify ownership of an email domain before SSO or auto-join by domain is enabled for it.  
**SSO-03** [M] An organization shall be able to enforce SSO for all or selected roles, with a documented break-glass owner sign-in protected by MFA.  
**SSO-04** [M] Just-in-time provisioning shall be configurable: on or off, default role, attribute mapping, and group-to-role and group-to-batch mapping; every mapped privilege assignment shall be audited.  
**SSO-05** [M] The platform shall expose a per-organization SCIM 2.0 service-provider endpoint (Users, Groups, PATCH, filtering, ServiceProviderConfig, Schemas, ResourceTypes) authenticated by revocable per-organization bearer tokens; deprovisioning shall suspend the membership and revoke sessions and API tokens, and shall never delete learning records ([RFC 7644](https://www.rfc-editor.org/rfc/rfc7644)).  
**SSO-06** [M] The platform shall support sign-in with Google and Microsoft through OpenID Connect, with optional restriction to a Workspace domain or Entra tenant.  
**SSO-07** The platform shall support passkeys (WebAuthn) as a sign-in method and as phishing-resistant MFA, with several passkeys per user and a recovery path that does not weaken security. The first-party `laravel/passkeys` package was pre-1.0 (v0.3.0, November 2026) per search-level evidence, so its version shall be pinned and its API isolated behind an adapter ([Packagist](https://packagist.org/packages/laravel/passkeys)) [UV].  
**SSO-08** Identity linking shall use the identity provider's stable subject identifier; linking by email shall be limited to verified domains and shall require confirmation by the existing account holder when an account already exists.  
**SSO-09** Sign-out shall at minimum end the local session; IdP-initiated logout should be supported.  
**SSO-10** All SSO and SCIM configuration changes, sign-ins, provisioning and deprovisioning events shall be audited; IdP secrets and SCIM tokens shall be stored encrypted and displayed once.  
**SSO-11** Session lifetime, idle timeout and re-authentication for sensitive actions shall be configurable per organization within the platform limits in SEC-05.  

### 6.19 Self-registration and join codes [Module]

**REG-01** An organization shall choose its onboarding model: invitation only, self-registration with approval, or automatic join for verified email domains.  
**REG-02** *(mobile-first)* Self-registration shall verify the email address or phone number, rate-limit attempts, use an accessible abuse check (A11Y-06), and place the registrant in an approval queue unless automatic join applies. The mobile number is verified first, by SMS passcode; email verification applies only when an email is given. Self-registration is not offered until this module is built; until then administrators create every account (OpenSpec `mobile-auth`).  
**REG-03** Staff shall generate a join code or link for a course or batch with expiry, maximum uses and the role granted; a code may place the user directly into a group. Codes shall be revocable and their use audited.  
**REG-04** Invalid, expired and exhausted codes shall return the same generic message, and code entry shall be rate-limited per account and per IP.  
**REG-05** Where the registrant is below the organization's consent age, the account shall remain inactive until the consent required by PRV-09 is recorded.  
**REG-06** [OD] The platform shall support both self-service creation of new organizations (with email verification, abuse controls and a trial plan) and platform-administrator-created organizations; the platform owner shall be able to switch self-service creation off. Recommended default: both enabled.  

### 6.20 Guardian, sponsor, employer and observer access [Module]

Three linking patterns exist in the market: administrator-assigned roles relative to a learner, learner-generated single-use pairing codes, and emailed invitations whose summaries deliberately exclude grades ([Moodle Parent role](https://docs.moodle.org/en/Parent_role); [Canvas pairing codes](https://community.canvaslms.com/docs/DOC-14789); [Google guardian summaries](https://support.google.com/edu/classroom/answer/6386354?hl=en)).

**GDN-01** A guardian link shall be creatable by an administrator, by emailed invitation, or by a pairing code generated by the learner; a pairing code shall be single-use and shall expire. Recommended default expiry: 7 days [OD].  
**GDN-02** One guardian shall be linkable to several learners and one learner to several guardians; bulk linking by import shall be supported.  
**GDN-03** Each organization shall configure a visibility matrix stating, per record type (schedule, attendance, work due and missing, grades, feedback, announcements, competency results, credentials), what a guardian sees. Recommended default: grades and feedback hidden, everything else in the list visible [OD].  
**GDN-04** Guardian access shall be read-only; a guardian shall not submit work, post, message learners, or act for the learner, except to give or withdraw consent (PRV-09).  
**GDN-05** A guardian shall have a dashboard that aggregates across all courses of each linked learner.  
**GDN-06** A guardian shall choose a daily or weekly summary and per-event alerts within what the visibility matrix allows.  
**GDN-07** Staff shall see whether and when a linked guardian last signed in.  
**GDN-08** A learner who has reached the organization's age of majority shall control the link: they shall be able to refuse, grant and revoke guardian or sponsor access, and an existing guardian link shall end at that age unless the learner confirms it. The age is configurable; recommended default 18 [OD].  
**GDN-09** Every link creation, change and removal shall be audited.  
**GDN-10** An employer, sponsor or funder contact shall see, for the learners in their seat block or funded cohort only, attendance, progress, completion and credential status; grade detail and feedback shall require the learner's recorded consent.  
**GDN-11** A guardian, sponsor or observer shall never receive private notes, support records, accommodation reasons or another learner's data in any page, export, notification or API response.  
**GDN-12** An observer role shall give read-only access to a defined course or batch for a defined period, for inspectors, mentors and auditors.  

### 6.21 Gradebook

The standard academic gradebook is a tree of weighted categories with selectable aggregation, drop rules, extra credit, excused items, grading periods and a posting policy that separates "graded" from "visible" ([Moodle grade aggregation](https://docs.moodle.org/en/Grade_aggregation); [Moodle grade categories](https://docs.moodle.org/en/Grade_categories); [D2L grading systems](https://community.d2l.com/brightspace/kb/articles/3521-grading-systems-types)). ASM-24 stated the principle; these requirements define the mechanism.

**GRB-01** Each course shall have a gradebook of grade items organised in nested categories, each category carrying a weight within its parent.  
**GRB-02** Category aggregation shall be selectable from sum of points, weighted mean, simple mean, highest and lowest; the organization shall choose which methods are offered.  
**GRB-03** A category shall support "drop the lowest N" and "keep the highest N", with individual items markable "never drop"; the gradebook shall refuse a drop rule where items in the category differ in weight or maximum, and shall say why.  
**GRB-04** An item shall be markable as extra credit: it adds to the total but not to the maximum, and is never dropped.  
**GRB-05** Excused items shall be excluded from calculation; ungraded items shall be treated as excluded or as zero according to a per-course setting shown to learners.  
**GRB-06** Grades shall display as points, percentage, a letter scheme, pass/fail or a competency scale; schemes shall be definable at organization and course level, and rounding shall be documented and applied once, at display.  
**GRB-07** Each course shall have a posting policy, automatic or manual, with a default set at organization level and an override per item. Recommended organization default: manual [OD]; one institution overrides the vendor default to manual because unintended release is judged more harmful than delay ([Indiana University](https://www.kb.indiana.edu/d/beid)) [UV].  
**GRB-08** Under manual posting staff shall post to everyone, to graded learners only, or to selected batches or groups, and shall be able to hide posted results again. Posting and hiding shall govern the score, comments, annotations, rubric results and feedback files together; none of these shall reach a learner's page props, notifications or API responses while hidden.  
**GRB-09** Grade edits in a closed grading period shall follow ORG-14.  
**GRB-10** Changing a gradebook rule, scale, weight, late policy or missing policy after grades exist shall show a preview of affected learners and results, require confirmation, be audited, and never alter the stored evidence of an issued credential (CRD-10).  
**GRB-11** Every grade cell shall expose its history (ASM-21).  
**GRB-12** Grade items shall be creatable from native assessments, assignments, attendance rules, LTI line items (LTI-07), packaged content (PKG-08) and manual entries.  
**GRB-13** A course shall be able to require a minimum result in a named item or category as a condition of passing, independent of the overall total.  
**GRB-14** Learners shall see how their result is calculated; staff shall be able to hide the running overall grade from learners.  
**GRB-15** Grades shall be exportable and importable as CSV with a preview and row-level validation, and pushable to a student information system where ROS-04 is enabled.  

### 6.22 Marking workflow, moderation and feedback tools

**MRK-01** Each submission shall move through marking states: not marked, in marking, marking completed, in review, ready for release, released. Learners shall see results only at released, subject to GRB-08.  
**MRK-02** An assignment shall support anonymous marking: markers see participant numbers until an authorised user reveals identities, and results and rubric feedback stay hidden until then; the reveal shall be audited.  
**MRK-03** Staff shall allocate specific markers and reviewers to specific learners; a marker shall see only their allocation where the organization requires it.  
**MRK-04** An assignment shall support several markers per submission with a required number of marks; the final mark shall be set manually, or as the maximum or the average, with a documented rounding rule; a difference between markers above a configured threshold shall route the submission to moderation.  
**MRK-05** A moderator shall see all provisional marks and comments, set the final mark, and record a reason; markers shall not see each other's provisional marks until moderation where blind marking is configured.  
**MRK-06** Markers shall annotate submitted PDF and common document formats in the browser (point comment, highlight, text, strikeout, drawing, area), with files converted on the server; every annotation shall also be available as text for assistive technology.  
**MRK-07** Markers shall keep a reusable comment library, personal and shared at course level.  
**MRK-08** Rubrics and marking guides shall be saved in a library as templates with draft and ready states; each activity shall hold its own copy; editing a rubric that has been used shall flag existing assessments for review and shall not silently change recorded scores; raw rubric scores shall scale proportionally to the activity maximum; non-scoring rubrics and free-form criterion comments shall be supported.  
**MRK-09** Staff shall download a grading worksheet, enter marks and comments offline and upload it, and shall upload feedback files in bulk matched to learners; both uploads shall preview and validate before applying.  
**MRK-10** A grading queue shall list work awaiting marking across a staff member's courses with filters by course, batch, state, due date and "grade by" date.  
**MRK-11** A marker shall be able to return work for revision with a comment and a new due date (SUB-10).  
**MRK-12** AI-drafted feedback, where enabled, shall follow AIG-11 and shall never set a workflow state beyond "in marking".  

### 6.23 Peer and self assessment

Peer review, self-assessment and staff moderation steps are standard in Moodle, Canvas and Open edX ([Moodle Workshop](https://docs.moodle.org/en/Workshop_activity); [Open edX ORA](https://docs.openedx.org/en/ulmo/educators/how-tos/course_development/exercise_tools/Manage_ORA_Assignment.html)).

**PAS-01** A peer-assessment activity shall run in phases: setup, submission, assessment, grading evaluation, closed. Staff shall be able to move it forward and back, and the switch from submission to assessment shall be schedulable.  
**PAS-02** Reviews shall be allocated manually, randomly or on a schedule, with a configured number of reviews per submission; for group work, review within the same group shall be allowed or excluded by setting; allocation shall stay within the batch or group where separation applies.  
**PAS-03** Peer review shall be named or anonymous; the setting shall be fixed once reviews are allocated; authorised staff shall always see reviewer identity.  
**PAS-04** Reviews shall use a rubric or structured form; completing the form completes the review.  
**PAS-05** A learner shall be able to receive two results: one for their submission and one for the quality of their reviewing, each with a configured weight.  
**PAS-06** Staff shall decide whether learners who did not submit may review.  
**PAS-07** Staff shall be able to provide example submissions with reference assessments for learners to practise on before reviewing peers.  
**PAS-08** An activity shall support a configurable sequence of self-assessment, peer assessment and staff assessment steps; an authorised staff member shall always be able to override the resulting mark, with reason (ASM-21).  
**PAS-09** Peer comments shall be reportable and removable under the moderation rules in FRM-07.  
**PAS-10** A self-assessment or peer assessment shall never, by itself, record a competency decision or unit outcome.  

### 6.24 Completion conditions and conditional release

One condition engine serves content release, completion, credential eligibility and automation triggers, as Brightspace does with release conditions ([Carleton University](https://carleton.ca/brightspace/instructors/creating-release-conditions/)) [UV]; the condition catalogue follows Moodle ([activity completion](https://docs.moodle.org/en/Activity_completion_settings); [restrict access](https://docs.moodle.org/en/Restrict_access_settings)).

**CND-01** Each activity shall have a completion mode: none, manual ("mark as done" by the learner), or automatic on conditions. Automatic conditions shall include: viewed; submitted; received a grade; received a passing grade; all attempts used; minimum number of attempts; end of a branching lesson reached; minimum time spent; N forum posts, discussions or replies; packaged-content status (PKG-08); survey submitted; session attended; minimum approved workplace hours (WBL-06).  
**CND-02** Completion states shall be not started, in progress, complete, complete with pass, complete with fail, and exempt (extends PRG-05).  
**CND-03** An activity shall be able to carry an expected completion date shown on the learner's timeline (PRG-10).  
**CND-04** An availability condition shall be built from: date from and until; completion of a named activity or of the previous activity; grade range on an item or course total (minimum inclusive, maximum exclusive); membership of a group, batch or branch; value of a standard or custom profile field; offset from enrolment or batch start (CRS-18); credential held; competency or unit status. Conditions shall nest with ALL, ANY and NOT.  
**CND-05** For each condition the author shall choose whether a locked item is hidden entirely or shown as locked with the reason; items hidden from a learner shall also be absent from that learner's gradebook.  
**CND-06** The same engine and the same condition definitions shall be used by content release (CRS-07), completion (CRS-13), credential eligibility (CRD-03), automatic enrolment (ENR-13) and automation rules (AUT-02).  
**CND-07** After a source activity is graded, the platform shall be able to release different follow-up items to learners in different score ranges, optionally letting the learner choose between alternatives.  
**CND-08** Availability shall be enforced on the server for page data, file downloads, packaged-content launches, API responses and search results.  
**CND-09** Once any learner has completed an activity, its completion settings shall lock. Unlocking shall require confirmation and a choice between keeping existing completions (default) and recalculating; manual completions and overrides shall never be removed by recalculation; when a prerequisite is added after learners have progressed, staff shall choose whether to re-lock content for those learners. All such changes shall be audited.  
**CND-10** Staff shall bulk-edit completion and availability settings and set course defaults for new activities.  
**CND-11** Overriding a learner's completion shall require the override permission, a reason and an audit entry (PRG-04).  

### 6.25 Groups, discussion forums and messaging

**GRP-01** A course or batch shall contain groups, and groups shall be bundled into group sets; a learner shall belong to at most one group per set.  
**GRP-02** Groups shall be created manually, randomly, by import, by join code (REG-03) or by learner self sign-up with capacity and a closing time. Self sign-up shall close automatically when a group assignment using that set is published, because leaving it open after publication has exposed other groups' submissions in another product ([UW–Madison known issue](https://kb.wisc.edu/90894)) [UV].  
**GRP-03** Each activity shall have a group mode: none, separate (members see only their group) or visible (members see other groups read-only), and may be restricted to named groups or sets (CND-04).  
**GRP-04** A group may have a designated leader, assigned by staff, at random, or as the first to join.  
**GRP-05** [M] A group shall be able to have a shared space with discussion and files, subject to FRM-07.  

**FRM-01** [M] A course, batch or group shall have discussion forums of type standard, question-and-answer (a learner must post before seeing others' posts) or announcement-only.  
**FRM-02** [M] Forums shall support threads, replies, mentions, per-thread subscription and digest notifications (COM-13).  
**FRM-03** [M] Staff shall pin threads, lock threads manually or automatically after a period of inactivity, and send a private reply visible only to a post's author.  
**FRM-04** [M] A discussion shall be gradable (MRK-01), with separate due dates for the initial post and for the required replies.  
**FRM-05** [M] Forum participation shall be usable as a completion condition (CND-01).  
**FRM-06** [M] Lessons shall support lesson-level questions with an "accepted answer" and a "teacher answered" marker.  
**FRM-07** [M] Moderation shall include: report content with reason codes; hide or remove with reason; lock; mute or suspend a user; edit history; keyword filters; attachment scanning (RES-09); an appeal by the affected user; and a moderator audit log.  
**FRM-08** [M] For learners identified as minors, private learner-to-learner messaging shall be off, and all messages involving a minor shall be visible to a designated safeguarding role; these two rules shall not be configurable off.  
**FRM-09** [M] Forum visibility shall follow batch and group separation (GRP-03).  
**FRM-10** [M] Forum and message retention shall be set in the retention schedule (PRV-06); an organization may keep a batch community open to alumni after the batch closes.  
**FRM-11** [M] Direct messaging shall respect role boundaries configured by the organization (by default a learner may message staff of their own courses only), shall offer block and report, and shall display the notice required by COM-10.  
**FRM-12** [M] Forums shall be text-first: images compressed, no auto-playing media.  
**FRM-13** [M] The platform may offer collaborative activity types (single-question poll, glossary, wiki, learner-built record collection); each shall follow FRM-07 and CND-01.  

### 6.26 Surveys and course evaluations

**SRV-01** Staff shall build surveys from Likert scales, single and multiple choice, free text, and rating questions, and attach a survey to a program, course, batch, session or trainer.  
**SRV-02** A survey shall be anonymous or identified, fixed before launch. For an anonymous survey the platform shall store only that a user has completed it, with no link between the user and the answers, and shall not expose timestamps or metadata that could re-identify a respondent.  
**SRV-03** Results of an anonymous survey shall not be displayed until a minimum number of responses is reached. Recommended minimum: 5 [EJ][OD].  
**SRV-04** Surveys shall be triggerable on a schedule: at a point in the course, at course end, and at a configured interval after completion.  
**SRV-05** An organization may require survey completion before a credential is released; the gate shall use only the completion flag (SRV-02).  
**SRV-06** Organizations shall keep reusable survey templates and shall see results by course, batch, trainer and branch over time, export them (RPT-05), and log follow-up actions.  
**SRV-07** Trainer-level results shall always be shown with response counts and response rate (NON-10).  
**SRV-08** A pre-course and post-course knowledge check shall be pairable to report learning gain per batch.  
**SRV-09** A delayed follow-up survey shall be sendable to the learner and, with consent, to an employer or supervisor contact (EMP-06).  
**SRV-10** Surveys shall be deliverable in-app, by emailed link and, where enabled, by SMS link (MSG-05), and shall meet A11Y-01.  

### 6.27 Interactive and packaged content, LTI, QTI, Common Cartridge and OneRoster

SCORM is frozen (last release SCORM 2004 4th Edition, 2009) yet still the dominant packaged format; ADL recommends xAPI and cmi5 for new work ([ADL SCORM](https://adlnet.gov/past-projects/scorm)) [UV]. xAPI 2.0 is IEEE 9274.1.1-2023 ([ADL](https://adlnet.gov/news/2023/11/22/xAPI-Officially-Becomes-a-Published-IEEE-Standard)) [UV], while cmi5 remains the 2016 "Quartz" edition defined against xAPI 1.0.3 ([cmi5 specification](https://github.com/AICC/CMI-5_Spec_Current/blob/quartz/cmi5_spec.md)); whether the IEEE cmi5 project has published was not confirmed [UV]. No maintained, turnkey Laravel SCORM runtime was found, so the player is custom work or a commercial engine, with SCORM 2004 sequencing the costliest part [EJ].

#### Interactive content (H5P) and packages

**PKG-01** [M] Authors shall create or upload H5P interactive content into a reusable content bank and place it as a lesson activity or embed it in lesson text; when embedding, the author shall choose a copy or a link, and edits to a linked item shall propagate everywhere it is linked. Administrators shall enable and disable content types.  
**PKG-02** [M] H5P results shall feed completion (CND-01) and optionally the gradebook; the authoring UI shall state that H5P activities are unsuitable for high-stakes summative assessment, as Moodle advises ([Moodle H5P](https://docs.moodle.org/en/H5P)).  
**PKG-03** All third-party HTML and JavaScript content (H5P, SCORM, cmi5, imported web content) shall be served from an origin isolated from the application session, with a controlled bridge for run-time communication.  
**PKG-04** [M] Package files shall be versioned and tied to the course version (CRS-09); replacing a package shall create a new version, and existing registrations shall continue on their version unless an explicit migration is confirmed.  
**PKG-05** [M] The platform shall import SCORM 1.2 and SCORM 2004 (2nd, 3rd and 4th Edition) packages (ZIP with `imsmanifest.xml` at the root), validate the manifest, reject path traversal and oversize archives, and report errors per package.  
**PKG-06** [M] The platform shall provide the SCORM 1.2 `API` and SCORM 2004 `API_1484_11` run-time objects and persist the full data model per learner, per SCO and per attempt, including status, score, session and total time, suspend data, location, interactions, objectives and learner preferences.  
**PKG-07** [M] For multi-SCO SCORM 2004 packages the platform shall either implement sequencing and navigation or list, at import, each sequencing feature in the package that it does not support, and shall block publication of a package whose required sequencing it cannot honour. Recommended default: support single-SCO packages and simple forward flow first, full sequencing as a declared later increment [OD].  
**PKG-08** [M] SCORM completion, success and score, and cmi5 `moveOn` satisfaction, shall map to activity completion and gradebook items by explicit, documented rules chosen per activity.  
**PKG-09** [M] The platform should pass the ADL SCORM conformance test suite for each edition it claims and shall retain the test logs; ADL's suite is self-run [UV].  
**PKG-10** [M] Launch tokens shall be single-use, short-lived and stored hashed.  

#### xAPI and cmi5

**PKG-11** [M] The platform shall provide an organization-scoped Learning Record Store conforming to xAPI 2.0 and accepting xAPI 1.0.3 clients, with Statements, State, Activity Profile, Agent Profile and About resources, statement immutability and voiding, and per-credential scopes; it should be verified with the ADL LRS conformance test suite. Sources disagree on whether xAPI 2.0 is a breaking change from 1.0.3, so accepting both version headers is required [UV].  
**PKG-12** [M] The platform shall import cmi5 course structures (`cmi5.xml`, 32-bit and 64-bit ZIP), launch assignable units with the `endpoint`, `fetch`, `actor`, `registration` and `activityId` parameters, implement the one-time fetch-token exchange, write the `LMS.LaunchData` state document and `cmi5LearnerPreferences` profile, issue `launched`, `satisfied`, `abandoned` and `waived` statements, and evaluate `moveOn`.  
**PKG-13** [M] The launch `actor` and the actor in any statement sent outside the platform shall be a pseudonymous account identifier, not an email address, unless the organization configures otherwise.  
**PKG-14** [M] The platform shall be able to forward statements to an organization-configured external LRS; forwarding shall be opt-in, asynchronous, retried with backoff, logged, and shall never block a learner's transaction.  
**PKG-15** The platform shall record learning activity as an internal, organization-scoped, append-only event stream with a documented schema, from which xAPI statements are serialised; emitted events shall be labelled as activity signals, not outcomes (PRG-08).  

#### LTI 1.3

A certified platform must implement LTI 1.3 Core and all three Advantage services; "LTI Advantage Complete" is the only platform option ([1EdTech certification guide](https://www.imsglobal.org/spec/lti/v1p3/cert/)).

**LTI-01** [M] The platform shall act as an LTI 1.3 Platform conforming to LTI Advantage Complete: Core 1.3, Deep Linking 2.0, Names and Role Provisioning Services 2.0, and Assignment and Grade Services 2.0.  
**LTI-02** [M] Organization administrators shall register tools manually (issuer, client ID, login-initiation URL, redirect URIs, key-set URL or key, deployment ID); LTI Dynamic Registration should be supported, noting that its final status at 1EdTech was not confirmed [UV].  
**LTI-03** [M] Launches shall use OpenID Connect third-party-initiated login with `state` and a single-use `nonce`, RS256-signed ID tokens, exact-match redirect-URI validation and short expiry; symmetric signing shall not be used.  
**LTI-04** [M] The platform shall publish a key-set (JWKS) endpoint, rotate signing keys with overlapping key IDs, and hold private keys in a managed secret store.  
**LTI-05** [M] The platform shall expose an OAuth 2.0 token endpoint accepting client-credentials grants with signed JWT client assertions, issue short-lived scope-limited tokens, and reject replayed assertions.  
**LTI-06** [M] Each registration shall have a unique client ID, and each organization its own deployment namespace.  
**LTI-07** [M] Scores posted by tools shall enter the gradebook as audited grade events (ASM-21) and only on line items the tool owns or is bound to.  
**LTI-08** [M] The membership service shall return only members of the launched context whose data the tool is permitted to receive.  
**LTI-09** [M] Per tool, and overridable per placement, administrators shall control which personal data is released (name, email, roles, none); the default shall be none beyond the pseudonymous subject and role.  
**LTI-10** [M] Tools shall be launchable in a frame or a new window; the platform shall follow current 1EdTech guidance for third-party-cookie restrictions. That guidance document was not retrieved in the research and must be read before design [UV].  
**LTI-11** [M] Only tools approved by the organization shall be placeable in courses; approval shall record the privacy and accessibility review required by A11Y-12 and PRV-11.  
**LTI-12** [M] Every launch shall be logged with tool, user, context and data released.  
**LTI-13** [M] The platform may additionally act as an LTI 1.3 Tool so its courses can be launched from another LMS, with Deep Linking and grade return.  
**LTI-14** [OD] The product should obtain 1EdTech LTI Advantage Complete platform certification, which requires 1EdTech membership and annual recertification. Recommended default: pursue after general availability.  

#### QTI and Common Cartridge

QTI 3.0 (final, May 2022) is the current assessment-interchange standard; files from other systems are mostly older versions, so import is broader than export ([1EdTech QTI versions](https://www.1edtech.org/standards/qti/versions)) [UV]. Common Cartridge 1.4 was still labelled Candidate Final in the latest page found ([1EdTech Common Cartridge](https://www.1edtech.org/standards/cc)) [UV].

**QCC-01** The platform shall import QTI 3.0 and QTI 2.1/2.2 item and test packages into question banks, producing a validation report that lists unsupported interactions per item before the import is confirmed (IMP-02).  
**QCC-02** The platform shall export question banks and assessments as QTI 3.0 packages for the question types in ASM-07, without loss on re-import.  
**QCC-03** The platform should import QTI 1.2 assessments as found inside Common Cartridge packages.  
**QCC-04** The platform shall import Common Cartridge 1.1 to 1.4 packages (`.imscc`), mapping modules and folders to modules, web content and files to lessons and resources, web links to link lessons, discussion topics and assignments to native equivalents, QTI assessments to quizzes, and LTI links to LTI resource links.  
**QCC-05** The platform shall import Thin Common Cartridge packages and should export courses as Common Cartridge 1.3 or 1.4.  
**QCC-06** QTI is an interchange format, not the internal model: imported items shall become native question-bank items (ASM-06) with their source and original identifier retained.  
**QCC-07** Package imports shall run as background jobs with a per-item result log (IMP-13).  

#### OneRoster

OneRoster 1.2 requires OAuth 2.0 client-credentials bearer tokens and leaves sync semantics to implementers ([OneRoster 1.2](https://www.imsglobal.org/spec/oneroster/v1p2)) [UV].

**ROS-01** The platform shall import OneRoster 1.2 CSV bulk rostering files, and should accept OneRoster 1.1 CSV, with validation, preview and row-level errors.  
**ROS-02** [M] The platform shall act as a OneRoster 1.2 Rostering REST consumer per organization, with scheduled and on-demand sync, delta sync by last-modified date, and a sync log.  
**ROS-03** Each synced record shall keep its external `sourcedId` and source system as an immutable key; removals and `tobedeleted` status from the source shall suspend or withdraw, never delete learning records.  
**ROS-04** [M] The platform should push final results and line items to a student information system through the OneRoster Gradebook service; pass-back shall be opt-in per course and audited.  
**ROS-05** For each synced field the organization shall declare the source of truth; the sync shall never overwrite a platform-owned field and shall report conflicts and probable duplicates for staff resolution.  
**ROS-06** [M] The platform should expose a OneRoster 1.2 Rostering provider API, restricted by scope, so approved tools can read rosters.  
**ROS-07** SIS credentials shall be stored encrypted per organization and never sent to the browser.  

### 6.28 Live virtual classroom integration [Module]

Embedding a virtual classroom, with join-log attendance and recording links flowing back, is standard; provider attendance is a signal that still needs human confirmation because identity matching fails on mismatched emails and short joins ([University of Michigan on Zoom attendance reports](https://teamdynamix.umich.edu/TDClient/30/Portal/KB/Article/10288/Zoom-Attendance-Reports-to-Gradebook-in-Canvas)).

**LIV-01** The platform shall provide a provider-neutral conferencing adapter and shall support Zoom, Microsoft Teams and Google Meet; it should support BigBlueButton and Jitsi for self-hosted deployments. BigBlueButton and Jitsi interface details were not verified in the research [UV].  
**LIV-02** Scheduling, rescheduling or cancelling an online or hybrid session shall create, update or cancel the provider meeting and store the provider meeting ID and join URL (SES-02, SES-09).  
**LIV-03** Join links shall be shown only to authorised participants; where the provider supports it, trainers shall receive the host role and learners the attendee role, and learners shall join from the session page without a separate sign-in.  
**LIV-04** After a meeting ends the platform shall import the provider's participant report, match participants to enrolled learners, list unmatched and ambiguous participants for manual mapping, and propose attendance using a configurable minimum-duration threshold. Proposed attendance shall become a record only when a trainer confirms it, shall never overwrite an existing record silently, and the confirmation shall be audited (SES-06).  
**LIV-05** The platform shall list provider recordings, and transcripts where available, against the session, with organization-configured visibility and retention; by default only a link is stored, and importing the file into private storage shall be an explicit organization choice.  
**LIV-06** Participants shall be told before joining when a session will be recorded.  
**LIV-07** Provider webhooks shall be signature-verified, processed idempotently and logged; where webhooks are unavailable the platform shall poll with backoff.  
**LIV-08** Connections shall be either organization-level (administrator installs for the organization) or per-user (trainer hosts with their own account); tokens shall be stored encrypted with minimal scopes and be revocable; disconnecting shall not delete historical session or attendance records.  
**LIV-09** The UI shall state when a capability is unavailable because of the provider plan or administrator policy; a plain meeting URL shall always remain available (SES-02).  
**LIV-10** Live captions shall be enabled where the provider offers them (A11Y-08).  

### 6.29 AI features and governance [Module]

Vendor practice has converged on a guardrail pattern: off by default, enabled per tenant then per course then per role, provider-agnostic, disclosed to users, and human-approved before anything reaches a learner or a gradebook ([Moodle AI placements](https://docs.moodle.org/501/en/AI_placements); [Moodle AI subsystem](https://docs.moodle.org/501/en/AI_subsystem); [Campus Technology on D2L Lumi](https://campustechnology.com/Articles/2025/08/14/D2L-Lumi-AI-Updates-Add-Personalized-Study-Supports.aspx)). Independent evidence supports the caution: in a field experiment with about 1,000 students, an unrestricted chat interface raised practice scores 48% but lowered unassisted exam scores 17%, while a hint-only tutor raised practice scores 127% and left exam scores level with control ([Bastani et al.](https://papers.ssrn.com/abstract=4895486)); a purpose-built, course-specific tutor outperformed in-class active learning in one university course ([Kestin et al.](https://pmc.ncbi.nlm.nih.gov/articles/PMC12179260/)). Under the EU AI Act, AI that determines admission, evaluates learning outcomes, assigns education level or monitors test behaviour is high-risk; the Digital Omnibus moved those obligations to 2 December 2027, and sources differ slightly on the Omnibus adoption dates and on the scope of the deferral of machine-readable marking ([AI Act](https://eur-lex.europa.eu/eli/reg/2024/1689/oj); [FPF timeline](https://fpf.org/blog/the-ai-act-implementation-timeline-what-changes-under-the-ai-omnibus)) [UV].

**AIG-01** Every AI feature shall be off by default and enabled per organization, with further switches per course and per role; the platform shall be fully functional with all AI features off.  
**AIG-02** The platform shall keep an inventory of AI features, each with intended purpose, provider and model, data sent, retention, the point of human control, and its EU AI Act classification; a per-feature "AI facts" disclosure drawn from the inventory shall be visible to administrators and to learners.  
**AIG-03** The AI layer shall be provider-agnostic: provider and model shall be configurable per organization, including a self-hosted option, with an ordered fallback.  
**AIG-04** Tenant content and learner data shall not be used to train third-party models; this shall be enforced by contract and by provider configuration, and each AI provider shall be listed as a sub-processor with its processing region (PRV-03).  
**AIG-05** A user shall accept the organization's AI usage notice before first use; AI features shall be age-gated by organization setting and shall be disableable for minors.  
**AIG-06** Every AI-generated artefact (question, rubric, outline, summary, feedback draft, translation, caption, alt text) shall be labelled as AI-generated, stored as a draft, and published only after review by an authorised human; AI shall never set a final grade, competency decision, unit outcome, misconduct finding, admission decision or credential (NON-05).  
**AIG-07** A user shall be told at first interaction that they are interacting with AI, and AI-generated content shown to learners shall be marked as such.  
**AIG-08** Each AI call shall be logged with user, feature, course, provider and model, token count and time; retention of prompts and outputs shall be configurable; organizations shall see usage and quota reports; per-organization and per-user rate limits and spend caps shall be enforced; logs shall be exportable to the organization and retained per AUD-09.  
**AIG-09** Staff shall be able to draft quiz questions (with answer key and rationale) from selected course material into the question bank as unpublished items, and to draft rubrics and course outlines.  
**AIG-10** Learners shall be able to request a summary, a simpler explanation or a translation of lesson content; staff shall be able to generate machine captions and transcripts for video, editable by a human (VID-13).  
**AIG-11** A grader shall be able to request a feedback draft generated from their own notes and the rubric, shown beside the submission and editable; it shall never be released automatically; the platform shall record model and version, the AI suggestion, the human decision and any override reason, and the learner shall be told that AI assisted. Appeals (ASM-23) shall be decided by a human.  
**AIG-12** A course-grounded tutor shall answer only from the material of the learner's enrolled course, cite the lesson it used, give hints rather than final answers on graded work by default, be unavailable inside assessment attempts, and make transcripts readable by the course's teachers, which learners shall be told before use.  
**AIG-13** Semantic search over course content shall respect enrolment and release rules (CND-08).  
**AIG-14** Predictive risk scores shall not be provided by default. If an organization enables one, it shall show its factors to staff, be visible to staff only, exclude special-category data as inputs, trigger no automatic adverse action, be monitored for differential error across learner groups, and require a recorded impact assessment before enablement (PRV-11).  
**AIG-15** A feature that determines admission, evaluates learning outcomes, assigns a level or detects prohibited behaviour in tests shall be classified as a high-risk candidate in the inventory and shall not be offered to organizations in the EU without the conformity work required from 2 December 2027; the date shall be re-verified against EUR-Lex before planning [UV].  
**AIG-16** Personal data sent to an AI provider shall be limited to what the feature needs; learner identifiers shall be pseudonymised, and special-category data shall not be sent.  
**AIG-17** Content authored by learners or imported from third parties shall be treated as untrusted input to AI features; an AI feature shall take no state-changing action without explicit confirmation by the acting user [EJ].  
**AIG-18** The platform may offer AI role-play practice for vocational soft skills, administrative assistants with per-action confirmation, and natural-language reporting; each shall be a separate inventory entry and flag.  

### 6.30 Academic integrity

Similarity checking by integration and question-pool randomisation are standard; remote proctoring and AI-text detection carry documented legal, bias and reliability problems. A French administrative court suspended a university's use of a proctoring app with facial recognition ([EFF](https://www.eff.org/deeplinks/2023/03/after-students-challenged-proctoring-software-french-court-slaps-testwe-app)), and class actions under Illinois law have targeted capture of facial geometry by proctoring tools ([Faegre Drinker](https://www.faegredrinker.com/en/insights/publications/2021/3/exam-proctoring-software-targeted-in-new-wave-of-bipa-class-action-litigation)). For vocational training, observed practical assessment (section 6.8) is the strongest integrity control.

**AIN-01** [M] An organization shall be able to connect a text-similarity provider; the report shall be shown to graders as advisory, learner visibility shall be configurable, learners shall be told at submission that the check runs, and retention of submissions by the provider shall be controllable.  
**AIN-02** The platform shall offer an internal similarity check across submissions within a course or batch (text comparison and identical file hashes) that needs no third party.  
**AIN-03** No similarity, process or integrity signal shall change a grade or status automatically.  
**AIN-04** Draft history and paste indicators (SUB-16) and oral follow-up records (SUB-17) shall be available to graders as process evidence.  
**AIN-05** A misconduct case shall follow a workflow of allegation, evidence, learner response, decision and appeal; the learner shall see the evidence relied on; every step shall be audited; no finding shall be made without a named human decision-maker.  
**AIN-06** Non-biometric integrity signals (focus loss, tab switch, IP address, timing) shall be disclosed to learners, covered by the retention schedule, and presented to staff as information.  
**AIN-07** Before an attempt starts the learner shall be shown exactly what is captured, by whom, for how long it is kept and how to exercise their rights (extends ASM-10, ASM-11).  
**AIN-08** [M] Remote proctoring and lockdown-browser controls shall be available only through third-party integrations, shall be off by default, and shall be enabled per organization and per assessment only after a recorded impact assessment and legal sign-off (PRV-11).  
**AIN-09** [M] Every proctored assessment shall have a configured non-proctored or in-person alternative for learners who cannot or will not use the proctoring tool.  
**AIN-10** [M] No integration shall create a face template or perform face recognition without the learner's explicit, separate, revocable consent given after written notice that states the destruction schedule; NON-02 and NON-03 apply to integrations.  
**AIN-11** [M] Flags from proctoring tools shall be advisory; a human shall review the evidence before any outcome, and the learner shall be able to contest it (AIN-05).  
**AIN-12** [M] Proctoring media and identity images shall be held in a separate encrypted store with role-restricted access and a short fixed retention, with deletion evidence; the vendor shall be a listed sub-processor with its region stated. Recommended retention: 30 days after the appeal window closes [EJ][OD]; no authoritative guidance on a proportionate period was found.  

### 6.31 Gamification, retrieval practice and learner tools

Meta-analyses find gamification has positive but highly variable effects (one careful review reports g = .49 on cognitive outcomes), and a semester-long course gamified with badges, a leaderboard and coins produced lower motivation and exam scores than its control ([Sailer & Homner](https://link.springer.com/article/10.1007/s10648-019-09498-w); [Hanus & Fox](https://doi.org/10.1016/j.compedu.2014.08.019)). Practice testing and distributed practice rank highest among studied learning techniques, with a classroom effect of d = 0.54 for spacing ([Donoghue & Hattie](https://www.frontiersin.org/articles/10.3389/feduc.2021.581216/full); [Behavioral Sciences 2025](https://pmc.ncbi.nlm.nih.gov/articles/PMC12189222/)). Retrieval practice is therefore core and gamification optional.

**GAM-01** [M] Gamification shall be switchable off per organization and per course.  
**GAM-02** [M] Points and badges shall be awardable only for events the organization defines (lesson completion, on-time submission, attendance, mastery).  
**GAM-03** [M] A learner shall be able to set a weekly learning goal and see a streak with configurable grace days; streaks shall never affect grades or eligibility, and reminders shall be opt-out.  
**GAM-04** [M] Gamification data shall be excluded from transcripts, results, learner records and regulator exports.  
**GAM-05** [M] Leaderboards shall be off by default; when enabled they shall be opt-in per learner, limited to a top-N or "learners near you" view, use a learner-chosen display name, and prefer team or batch totals over individuals.  
**GAM-06** [M] No leaderboard shall be based on grades.  
**GAM-07** [M] For minors, leaderboards and streak reminders shall be off unless the organization enables them, and no gamification element shall be used to encourage disclosure of personal data (PRV-10).  

**PRA-01** Learners shall be able to take ungraded practice quizzes drawn from the question bank with immediate feedback and unlimited attempts; questions marked "assessment only" shall be excluded, and practice shall be visibly separate from graded attempts.  
**PRA-02** Practice results shall not enter the gradebook and shall be treated as activity signals (PRG-08).  
**PRA-03** A course shall be able to carry flashcard decks authored by staff; AI-drafted cards shall follow AIG-06.  
**PRA-04** Flashcards shall be scheduled for spaced review, with a daily "due for review" list that works offline (MOB-07).  
**PRA-05** After an attempt, the platform shall recommend the lessons mapped to the competencies or topics the learner missed.  
**PRA-06** The platform may offer adaptive sequencing that changes path order automatically; if offered it shall explain each change to the learner and to staff and shall fall under AIG-14 and AIG-15.  

**LTL-01** Learners shall be able to bookmark lessons and resources.  
**LTL-02** Learners shall be able to keep private notes and highlights attached to a lesson or media timestamp, export them, and share them only by their own action; these notes shall be invisible to staff and included in the learner's data export (PRV-05).  
**LTL-03** Learners shall be able to switch on a data-saver mode (MOB-03) that persists across sessions.  

### 6.32 Mobile, offline and low-connectivity delivery

A dedicated app with explicit download-and-sync is the proven route for offline learning; Moodle's app allows offline quiz attempts only when the teacher enables them and the quiz is untimed with deferred feedback, and logs offline actions with sync time only ([Moodle app offline features](https://docs.moodle.org/501/en/Moodle_app_offline_features)). Browsers on iOS do not support the Background Sync API, so a web app's queued uploads go only when the app is reopened ([MDN](https://developer.mozilla.org/en-US/docs/Web/Progressive_Web_Apps/Guides/Offline_and_background_operation)). For the lowest-connectivity learners, text messages alone showed no average learning effect in a Botswana trial, while messages plus a weekly phone call raised numeracy by 0.12 standard deviations ([Angrist, Bergman & Matsheng](https://docs.iza.org/dp14009.pdf)).

**MOB-01** Every learner function shall be usable at a viewport 320 CSS pixels wide on a low-end Android phone; no learner function shall require a desktop.  
**MOB-02** Learner pages shall meet a page-weight budget. Recommended budget: initial JavaScript at most about 200 kB compressed [EJ].  
**MOB-03** Low-data behaviour shall include a low-bitrate video rendition, an audio-only option, a downloadable PDF or transcript alternative to video, image compression, file sizes shown before download, and a data-saver mode.  
**MOB-04** The web application shall be installable as a progressive web app that caches the application shell and downloaded content; where the browser cannot sync in the background, the UI shall tell the user that queued items will send when the app is next opened.  
**MOB-05** Mobile push notifications shall be supported with per-category opt-out and quiet hours (COM-13).  
**MOB-06** A learner shall be able to download an offline pack per course or module, see the storage it uses, and remove it; a pack shall contain only content available to that learner at download time and shall expire with the enrolment.  
**MOB-07** Progress, practice attempts, flashcard reviews, draft submissions and logbook entries made offline shall queue and synchronise with documented conflict rules; a Wi-Fi-only sync option shall exist.  
**MOB-08** Every event captured offline shall store the device-recorded time and the server-received time, and the audit trail shall show both.  
**MOB-09** Offline attendance capture shall follow SES-15.  
**MOB-10** Graded, timed assessments shall be online only (NON-09). An untimed, deferred-feedback quiz may be made offline-eligible by its owner.  
**MOB-11** [OD] Where offline submission or reliable background sync on iOS is required, the platform shall provide store-distributed mobile apps; the default shall be one shared app in which the user enters an organization code, and a per-organization branded build may be offered as a plan entitlement. Recommended default: Android first.  
**MOB-12** [M] A shared-device mode shall support fast user switching and automatic sign-out for training-centre labs.  
**MOB-13** Downloaded content and queued data shall be removed from the device on sign-out and at enrolment end, and should be encrypted on the device where the platform allows [EJ].  
**MOB-14** The platform may deliver micro-lessons and quizzes through messaging channels (MSG-05); such delivery shall not be the sole channel for assessed learning.  

### 6.33 Commerce and tenant plan billing

Tenant plan billing and learner course fees are separate concerns. Providers in cash-heavy markets need manual payment recording and instalment tracking as first-class flows [EJ]. A platform that collects for others may become a marketplace facilitator liable for sales tax, VAT or GST ([Stripe](https://docs.stripe.com/tax/tax-for-marketplaces)), which is why each organization uses its own merchant account by default. Capabilities of regional gateways for refunds and recurring billing must be checked per provider; tax rules on digital education services and PCI DSS applicability were not researched [UV].

#### Course fees [Module]

**PAY-01** Courses, programs and batches shall be priceable, with one currency per organization.  
**PAY-02** Checkout shall create an order and, only after server-side verification of payment with the gateway, an enrolment; gateway notifications shall be handled idempotently; failed and abandoned payments shall have explicit states; a receipt shall be issued.  
**PAY-03** Payments shall go through a provider abstraction (create payment, verify, receive notification, refund, reconcile) with gateways pluggable per organization, including an international card processor and regional mobile-money or wallet gateways; each organization shall connect its own merchant account so that funds do not pass through the platform.  
**PAY-04** Authorised staff shall record manual payments (cash, bank deposit, mobile-money reference) with reference number, attachment and audit entry.  
**PAY-05** Fee schedules shall support instalment plans with due dates, reminders and overdue handling.  
**PAY-06** The effect of payment status on access shall be configurable: grace period, suspension of access, and blocking of credential release; a learner's access to records of work already completed shall not be removed.  
**PAY-07** Coupons shall support percentage or fixed value, expiry, usage caps and course scope.  
**PAY-08** Invoices shall be numbered sequentially per organization and carry the organization's tax details; a tax rate shall be configurable as inclusive or exclusive. The platform shall not represent that it determines an organization's tax liability.  
**PAY-09** Refunds and partial refunds shall require a reason and an approval by a second authorised user above a configurable amount, and shall be audited.  
**PAY-10** Scholarships, fee waivers and sponsor-paid enrolments shall be recordable, including rule-based waivers by learner category, with the rule stored on the order.  
**PAY-11** An employer or sponsor shall be able to buy N seats, receive one invoice, assign learners to the seats and see those learners as GDN-10 allows.  
**PAY-12** The platform should support bundles and subscriptions and may support free trials and preview lessons (ENR-15).  
**PAY-13** Financial reports and a reconciliation export shall be available to authorised finance roles.  
**PAY-14** The platform shall never store card numbers or card security codes.  
**PAY-15** [M] Stipends and allowances shall be recordable with award, conditions (for example an attendance threshold), disbursement schedule and payment status; payment-account details shall be stored encrypted (SEC-10).  

#### Tenant plans

**BIL-01** [M] The platform shall define plans with limits on active learners, storage, video minutes, SMS, AI usage and optional modules, and shall meter usage against them.  
**BIL-02** [M] Entitlements shall be evaluated separately from role authorization (ORG-10) and shall never grant access to data.  
**BIL-03** [M] Organizations shall see their usage against limits; each meter shall have a defined soft-limit warning and hard-limit behaviour; no limit shall interrupt an assessment attempt in progress or block a learner's access to their issued credentials.  
**BIL-04** [M] Plans shall support trial, upgrade and downgrade.  
**BIL-05** [M] On non-payment the organization shall enter a read-only grace state before any suspension, and no data shall be deleted for non-payment without the notice and export period in ORG-16. Recommended grace: 30 days [OD].  

### 6.34 Vocational training suite [Module]

Vocational systems model competency as a regulator-defined hierarchy with a per-unit outcome code distinct from a grade, separate RPL and credit-transfer pathways, a quality-assurance layer run by someone other than the assessor, and signed declarations ([OneFile features](https://onefile.co.uk/features); [NCVER, Reporting a final outcome](https://www.ncver.edu.au/__data/assets/pdf_file/0029/3371177/Reporting-a-final-outcome.pdf)). Evidence here mixes regulator pages with vendor-stated claims and search-level summaries; figures tied to one jurisdiction are examples of configuration, not constants.

#### Qualification frameworks and units

**QUA-01** The platform shall model standards as a configurable multi-level tree with per-organization level labels (for example framework, qualification, unit of competency, element, performance criterion), without hard-coding any national framework.  
**QUA-02** A unit shall carry code, title, level, nominal hours, core or elective status, version or release, supersession link, and its knowledge evidence, performance evidence and assessment conditions.  
**QUA-03** A qualification shall carry packaging rules (for example N core units plus M electives from named groups) that drive program completion (CRS-13).  
**QUA-04** Frameworks shall be importable from a documented structured file, versioned, and shall record which units supersede which.  
**QUA-05** Units and criteria shall be mappable to courses, lessons, assessments, instruments and evidence (extends CMP-02).  
**QUA-06** Each learner shall have a per-unit enrolment with activity start and end dates and a unit outcome from a controlled set: not yet started, continuing, achieved, not achieved, withdrawn, RPL granted, RPL not granted, credit transfer. Organizations shall map the set to a regulator's codes. A learner who is not yet competent but will resubmit shall remain "continuing" until the final decision. Only three codes of the Australian national code set were confirmed in the research, so no national code table is built in [UV].  
**QUA-07** Each unit shall have an instrument library (observation checklist, questioning, third-party report, portfolio, product or work sample, simulation) and a matrix mapping each instrument to the criteria it covers; a coverage report shall list criteria that no instrument assesses.  
**QUA-08** A unit shall not be recorded as achieved until every criterion required by its rules has a recorded decision and the declarations required by SIG-01 are signed.  
**QUA-09** A statement of partial attainment listing achieved units shall be issuable as a credential (CRD-03).  
**QUA-10** Organizations shall define level scales for language and trade proficiency and map mock tests to the sections of an external test (PDT-09).  

#### Recognition of prior learning and credit transfer

**RPL-01** An RPL application shall follow a workflow: application, evidence portfolio, assessor mapping of evidence to criteria, decision per unit with reasons, and audit trail.  
**RPL-02** RPL decisions shall use the same criteria-coverage rules (QUA-08) and assessor eligibility checks (TRN-03) as taught assessment.  
**RPL-03** A credit-transfer request shall hold the prior certificate or transcript, the method, date and person who authenticated it with the issuer, the units granted, and the reason for any refusal.  
**RPL-04** RPL and credit-transfer outcomes shall set unit outcomes (QUA-06) and shall adjust planned duration, required hours and fees by a stored rule whose calculation is shown.  
**RPL-05** Where a credential would be awarded wholly by RPL or credit transfer, issuance shall require an additional approval step (CRD-23).  
**RPL-06** An applicant or learner shall be able to complete a skills scan (self-rating with evidence and comments per criterion), which an employer contact may comment on and the provider shall confirm as the agreed starting point.  
**RPL-07** A learner or staff member shall be able to submit a record of external or prior training for approval and inclusion in their record (RCT-06).  
**RPL-08** RPL and credit-transfer decisions shall be appealable through SUP-06.  

#### Internal and external verification, validation

**VER-01** A sampling plan shall state the percentage of learners and units to sample, the assessment methods to include, the balance of interim and summative sampling, and any higher rate for named assessors.  
**VER-02** Internal verifiers shall see a queue of assessment decisions ready for sampling; the sample shall be drawn randomly within the plan and supplemented by targeted selections.  
**VER-03** A sampling record shall hold the verifier's agreement or disagreement, feedback to the assessor, actions with owners and due dates, and the verifier's signed declaration (SIG-01).  
**VER-04** A disagreement shall return the decision to assessment with history preserved (CMP-07); credential issuance for a learner shall be blocked while a sampled unit of theirs has an open verification action.  
**VER-05** A user shall not verify a decision they made as assessor.  
**VER-06** Each training product shall have a validation schedule with a configurable maximum interval, named validators with their credentials, a sample, outcomes and tracked rectification actions; the person who designed or delivered the product shall not be the sole determiner of the outcome. Recommended maximum interval: 5 years, following an Australian standard read at search-summary level ([WA fact sheet](https://www.wa.gov.au/government/publications/fact-sheet-assessment-validation)) [UV][OD].  
**VER-07** Standardisation meetings between assessors shall be recordable with attendees, items reviewed and outcomes. No source describing this in a product was found [EJ].  
**VER-08** An external verifier shall be given time-boxed, read-only access limited to a defined sample (ROL-11), and their visit report, actions and any sanctions shall be recorded.  
**VER-09** Reports shall show sampling coverage by assessor and unit and overdue verification actions.  

#### Work-based learning

England's funding guidance shows what an auditable hours record needs: entries quantifiable in hours with dates and times, a plan signed by provider, employer and learner, no hours recorded during a break in learning, and a signed explanation when actual hours fall short of plan ([GOV.UK off-the-job training guidance](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2)).

**WBL-01** The platform shall hold host-employer records: legal name, registration number, sector, address, contacts, agreement dates, placement capacity, safety and insurance check, and status.  
**WBL-02** A placement shall link learner, host employer and program with start and end dates, required hours or days, supervisors, schedule, agreement document and status (proposed, confirmed, active, suspended, completed, terminated, with reason).  
**WBL-03** A workplace supervisor shall be an external user limited to their assigned learners, able to mark attendance, approve or return logbook entries and sign milestones; a supervisor without an account shall be able to act through SIG-05.  
**WBL-04** A logbook entry shall hold date, start and end time, hours, activity chosen from a list mapped to units, description, media evidence, learner declaration, supervisor decision (approved or needs review), decision time and comments.  
**WBL-05** An approved logbook entry shall be immutable; a correction shall be a new audited version requiring fresh approval.  
**WBL-06** An hours ledger shall show required, planned, logged and approved hours per learner, with manual adjustments requiring a reason; hours shall be classified (on-the-job, off-the-job, classroom, self-study) with an eligibility flag per category; minimum-hours rules shall be stored per program with effective dates, not as constants.  
**WBL-07** Milestones defined by the provider and mapped to units shall be signed off by the supervisor with a written summary and signature, and shall be exportable.  
**WBL-08** A workplace visit by a trainer or assessor shall be recordable with planned and actual date, mode, attendees, observations, safety check, actions, next visit date and signatures.  
**WBL-09** A training plan shall be versioned and signed and dated by provider, employer and learner; a change shall create a new version requiring re-signature (SIG-04).  
**WBL-10** Periodic progress reviews shall use a template with targets and tripartite signatures.  
**WBL-11** No hours shall be recordable for dates inside a break in learning (ENR-14).  
**WBL-12** Staff and the learner shall be alerted when no eligible learning activity has been recorded within a configurable period.  
**WBL-13** Where approved hours at the end of the programme are below planned hours, the platform shall require a signed statement explaining the difference before completion is recorded.  
**WBL-14** Learners shall be able to keep a reflective learning journal linked to units.  

#### Trainer credentials and resources

Regulators require credentialled, industry-current trainers and assessors, and one vendor system blocks assignment of trainers whose evidence has lapsed ([aXcelerate Trainer Matrix](https://www.axcelerate.com.au/features/trainer-matrix)). Resource-booking behaviour in vocational products was not sourced; RSC requirements are engineering judgement informed by adjacent timetabling products [EJ].

**TRN-01** The platform shall keep a register of staff credentials: type, issuer, number, issue and expiry date, evidence file, verifier and status.  
**TRN-02** A matrix shall record which trainers and assessors may train or assess which units and courses, and on which credentials that rests.  
**TRN-03** Assigning a trainer or assessor without a current matching credential, or recording an assessment decision as such a person, shall be blocked or warned according to organization policy; an override shall require a permission, a reason and an audit entry.  
**TRN-04** Staff and their managers shall be reminded of expiring credentials at configurable lead times.  
**TRN-05** Staff shall log industry-currency and professional-development activity with hours, date and evidence (RCT-06), and shall see their own evidence status.  
**TRN-06** Trainer availability, leave and maximum weekly load shall be recordable and used by clash detection; a substitute shall be assignable to a session with the change notified (SES-09).  

**RSC-01** The platform shall keep a register of rooms, workshops and labs with capacity, type, branch and safety limits.  
**RSC-02** The platform shall keep a register of bookable equipment with maintenance and calibration dates; equipment overdue for either shall be unavailable for booking.  
**RSC-03** A session shall book rooms and equipment; cancelling or rescheduling the session shall release or move the bookings.  
**RSC-04** Practical sessions shall be checkable against configurable trainer-to-learner and learner-to-workstation ratios.  
**RSC-05** Clash detection shall cover trainer, room, equipment, batch and learner; the organization shall set each clash type as blocking or warning (SES-13).  
**RSC-06** Reports shall show utilisation by room, equipment and trainer and seat capacity per program and intake.  
**RSC-07** The platform may record consumables planned and issued per practical session.  

#### Admissions and intake

**ADM-01** An intake round for a program or batch shall define application dates, seat quotas by category and the selection method.  
**ADM-02** The platform shall publish configurable expression-of-interest and application forms; an applicant shall be a record distinct from a learner.  
**ADM-03** Application statuses shall include draft, submitted, under review, shortlisted, test scheduled, interview scheduled, selected, waitlisted, offered, accepted, declined, rejected and withdrawn, each change recording actor, time and reason.  
**ADM-04** Eligibility rules (age range, education level, prior certificate, language level, medical fitness, destination-specific criteria) shall be evaluated per criterion with pass or fail shown, and an override shall require a reason.  
**ADM-05** An entrance, aptitude or placement test shall be assignable to applicants using the assessment engine (section 6.7).  
**ADM-06** Interviews shall be schedulable with a panel scoring sheet; the platform shall produce a ranked list from documented scoring rules, and selection shall be a recorded human decision.  
**ADM-07** A document checklist per program shall define each document's type, whether it is mandatory, file, number, issue and expiry date, verification status, verifier and rejection reason.  
**ADM-08** The platform shall record how identity was verified and shall detect probable duplicates across applicants and existing learners; verification against a national identity service shall be available only through an optional adapter with a recorded legal basis.  
**ADM-09** Enrolment agreements and consent forms shall be issued in a stated version and signed electronically (SIG-01).  
**ADM-10** Accepting an offer shall create the enrolment and carry verified data and documents into the learner record; data of unsuccessful applicants shall be deleted on the retention schedule (PRV-06).  
**ADM-11** Sponsors, funders and referring agencies shall be entities linked to learners and batches, with funded-seat quotas and reporting tags.  
**ADM-12** Equity data collected for funder reporting (sex, age band, disability, region, returnee status) shall be optional for the applicant unless required by law, restricted in visibility, and excluded from selection views.  
**ADM-13** Staff shall be able to complete an application on behalf of an applicant, with the assisting staff member recorded.  

#### Employment outcomes and tracer studies

**EMP-01** The platform shall keep a database of employers and recruiting agencies: type, licence number and expiry, country, sector, contacts, verification status and verifier.  
**EMP-02** A job demand shall record employer, occupation, destination, positions, required qualification or units, language level, wage, contract length, reference, approval status and validity dates.  
**EMP-03** The platform shall list learners whose competencies, language results and document readiness meet a job demand's requirements; the list shall be a suggestion for staff and shall show why each learner matched.  
**EMP-04** An employment outcome shall record learner, employer, occupation, country, start date, wage band, contract type, source (provider-arranged, self, agency), evidence, verification method and date, and status (offered, joined, left, returned).  
**EMP-05** Graduate follow-up waves shall be configurable per program. Recommended default: 3, 6 and 12 months after completion [OD]; a single wave at six months is the minimal design described in European Training Foundation material ([ETF](https://www.etf.europa.eu/sites/default/files/event/Introduction%20to%20tracer%20study_EN.pdf)) [UV].  
**EMP-06** Each follow-up shall record status (wage employed, self-employed, overseas employed, further training, unemployed and seeking, inactive, unreachable), income band, job relevance and qualification-fit ratings, the contact attempts made and the response channel.  
**EMP-07** Post-training contact and any sharing of learner data with employers or agencies shall require the learner's recorded, withdrawable consent.  
**EMP-08** Placement and retention rates per batch, program and funder shall be reported with their formula and denominator stated (RPT-08).  

#### Pre-departure and migrant-worker training

Pre-departure orientation is a short, attendance-gated course whose certificate is a legal precondition for emigration clearance in several countries. Nepal's regulator requires candidates to be entered in its system by 1:00 pm the day before training, after inspections found most of the visited institutes not conducting sessions and some issuing certificates without training ([Kathmandu Post](https://kathmandupost.com/national/2021/03/28/pre-departure-orientation-training-providers-found-not-even-conducting-training-for-migrant-workers)). Details of Bangladesh's programme rest on a third-party guide, not an official circular [UV]. External language tests are scored and time-limited: JFT-Basic judges 200–250 points as A2 ([Japan Foundation](https://www.jpf.go.jp/jft-basic/e/about/index.html)), and an EPS-TOPIK pass is reported as valid for two years [UV].

**PDT-01** Programs shall be composable from templates by destination country and occupation (generic orientation, country module, occupation module, language course).  
**PDT-02** A learner migration profile shall hold passport number and expiry, destination country, occupation, recruiting agency, employer or demand reference, visa status, national registration number and planned departure date, with restricted visibility (ACC-14).  
**PDT-03** A session roster shall lock a configurable number of hours before the session; later additions shall require an audited override (SES-18).  
**PDT-04** A program shall support a full-attendance rule (all sessions, or a minimum number of hours) as a credential condition, with make-up sessions counted as SES-17 defines.  
**PDT-05** Where organization policy requires, attendance shall be captured by check-in and check-out through a device or code (SES-14, SES-20), storing capture method, device and time, and flagging mismatches between check-in, check-out and trainer marking.  
**PDT-06** Anomaly reports shall list sessions without a venue, sessions where all check-ins share the same timestamp, check-ins outside the session window, and credentials issued without captured attendance.  
**PDT-07** Where organization policy requires captured attendance, a credential shall not be issuable on trainer-marked attendance alone without an approved exception (CRD-04).  
**PDT-08** A document-readiness checklist (passport, visa, contract, medical fitness, police clearance, bank account, registration, orientation certificate, skill certificate, language score) shall track expiry dates and show an overall departure-ready status.  
**PDT-09** External test results shall be recordable with test name, level, score, date, result reference, validity or expiry, evidence file and verification status, and shall be usable in eligibility rules (ADM-04) and conditions (CND-04).  
**PDT-10** An exemption or waiver (for example for returnees) shall be a recorded decision with reason and approver.  
**PDT-11** Inspections of a centre or session shall be recordable with date, inspector, findings and actions.  
**PDT-12** The platform may model post-arrival and pre-return orientation stages as further program templates.  

#### Regulator and funder reporting

Regulator reporting is a file-standard problem: fixed code sets, validation before submission, and a snapshot of what was submitted ([NCVER sample files](https://ncver.edu.au/rto-hub/avetmiss-validation-software-avs/sample-avetmiss-8-nat-files)) [UV].

**RGR-01** Regulator and funder reports shall be defined as configurable templates with mappings from platform values to the recipient's code sets (outcome codes, funding source, delivery mode, demographics); templates shall be pluggable per jurisdiction.  
**RGR-02** A pre-submission validation run shall list row-level errors and warnings and shall block marking a submission as final while errors remain.  
**RGR-03** A submission register shall record what was sent, to whom, for which period, the file hash, who sent it and when, and each resubmission.  
**RGR-04** A reporting period shall be lockable; continuing learners shall roll over into the next period automatically with their unit outcomes preserved.  
**RGR-05** Funder indicator reports shall show enrolled, completed, assessed, certified and placed counts per project or contract with the disaggregation in RPT-11.  
**RGR-06** The retention schedule (PRV-06) shall support per-record-type periods long enough for statutory registers. Examples read at search-summary level: 30 years for records of certificates issued and at least 2 years after completion for submitted assessments in Australia ([ASQA](https://asqa.gov.au/node/1761)) [UV]; funder contracts shall be able to override with longer periods.  
**RGR-07** Delivery by a subcontractor or partner provider shall be recordable per batch and reportable.  
**RGR-08** Where a regulator offers an interface, an adapter shall be able to push rosters before sessions and credentials after issue, and store the regulator's reference (CRD-21).  

#### Recertification, mandatory training and CPD

Recertification is a recurring obligation tied to a person and role. Users of one major LMS reported that learners were not automatically re-enrolled before expiry and that a recertification window could not be configured ([Docebo community](https://community.docebo.com/docebo-superadmins-46/certifications-retraining-issues-with-re-enrollments-for-annual-compliance-16018)) [UV], so the rules are stated explicitly.

**RCT-01** A credential template shall be able to define a recertification cycle: the renewal window opens N days before expiry, the holder is assigned the refresher path automatically with a due date, and the holder's state is one of current, due, overdue, expired or lapsed, with a configurable grace period and a choice of shortened refresher or full retake.  
**RCT-02** Mandatory training shall be assignable by audience rule (ENR-13), including to people who join the audience later.  
**RCT-03** A compliance dashboard shall show the percentage current, due and overdue by team, branch and employer.  
**RCT-04** Reminders shall escalate as COM-15 defines.  
**RCT-05** Publishing a new course version shall be able to trigger recertification for holders of credentials earned on earlier versions, as an explicit choice at publication.  
**RCT-06** A CPD ledger shall record activity, provider, category, hours or credits, date, evidence and verification, with period targets and carry-over, for staff and for learners.  
**RCT-07** A skills matrix shall show, per person, required against actual proficiency for a role profile and list the gaps.  
**RCT-08** A credential holder shall be able to apply for renewal with evidence of practice, decided by an authorised reviewer.  
**RCT-09** A line manager or employer supervisor shall have a team view limited to the people assigned to them (ROL-04).  

#### Portfolios and signed declarations

UK funding guidance accepts electronic evidence and digital signatures only if the signatures are irrefutable and the original has not been altered ([GOV.UK](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2)). The legal status of electronic signatures on training records in other jurisdictions was not researched [UV].

**PFO-01** A learner shall have a portfolio view of their evidence, submissions and credentials across courses and enrolments.  
**PFO-02** A learner shall be able to curate a showcase and share it by a link that is scoped to the chosen items, expiring and revocable.  
**PFO-03** A portfolio shall be exportable as a bundle with an index and the mapping of evidence to criteria.  
**PFO-04** Learners shall keep read access to their portfolio after completion for the period in the retention schedule; evidence that supports an assessment decision shall not be deletable by the learner while its retention period runs.  

**SIG-01** The platform shall capture signed declarations for: a learner's own-work statement, an assessor's decision, an internal verifier's sampling record, a supervisor's or witness's confirmation, a training plan, an enrolment agreement and an invigilator's sitting record.  
**SIG-02** A signature record shall hold signer identity and role, the authentication method used at signing, time, IP address and device, and a cryptographic hash of the exact record version signed; a drawn signature image shall be optional.  
**SIG-03** Signing shall require re-authentication at the moment of signing (password, passkey or one-time code).  
**SIG-04** A signed record shall lock; any amendment shall create a new version that requires re-signature, with earlier versions and signatures preserved.  
**SIG-05** A person without an account shall be able to sign through a single-use, expiring link confirmed by a one-time code sent to a verified contact.  
**SIG-06** Assisted signing for people who cannot sign unaided shall record the assisting staff member as witness [EJ].  
**SIG-07** The platform shall be able to verify a signed record by recomputing its hash, and shall not describe its signatures as "qualified" or as having a specific legal status.  

### 6.35 Automation rules

Rule-based automation triggered by completion, expiry and inactivity appears across corporate and academic products ([TalentLMS features](https://www.talentlms.com/features); [UVM on Brightspace Intelligent Agents](https://www.uvm.edu/it/kb/article/brightspace-intelligent-agents/)) [UV].

**AUT-01** Authorised staff shall define rules made of a trigger (an event or a schedule), conditions and actions.  
**AUT-02** Conditions shall use the engine in CND-04, including NOT, so that a rule can select learners who have not met a condition.  
**AUT-03** Triggers shall include enrolment, completion, credential issue, expiry approaching, inactivity for N days, score in a range, attendance below a threshold and a date.  
**AUT-04** Actions shall include notify, enrol or assign, add to a group, create a follow-up task or support record, award a badge and call a webhook. A rule shall never withdraw, fail, suspend, revoke or otherwise act adversely on a learner; it may only create a task for a human.  
**AUT-05** A rule shall offer a dry run that shows who would match, shall keep a run log, and shall be rate-limited and protected against loops.  
**AUT-06** Rules shall be scoped to an organization, permission-controlled, and audited on creation, change and each run.  

### 6.36 Public API and webhooks

LTI, OneRoster, Open Badges and SCIM each require the platform to run OAuth 2.0 token endpoints or bearer-protected APIs, so one token, consent and audit model serves the public API and the standards endpoints. Whether Laravel Passport can serve the JWT-client-assertion grant LTI needs without modification was not verified [UV]. Webhook signing follows the widely copied Standard Webhooks convention, read from implementer descriptions and OWASP rather than the specification itself ([OWASP Webhook Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Webhook_Security_Cheat_Sheet.html)) [UV].

**API-01** The platform shall provide a documented, organization-scoped REST/JSON API covering at least users and memberships, courses, batches, enrolments, sessions, attendance, assessments and grades, completion, unit outcomes and credentials, published as an OpenAPI 3.1 description.  
**API-02** The API shall be explicitly versioned, with no breaking change within a version and a published deprecation policy signalled in responses. Recommended minimum notice: 12 months [OD].  
**API-03** API access shall use OAuth 2.0: authorization code with PKCE for user-delegated applications and client credentials for server-to-server use; tokens shall be short-lived, scope-limited with separate read and write scopes per resource, bound to one organization, revocable and stored hashed; personal access tokens, if offered, shall carry the same controls.  
**API-04** Organization administrators shall create, rotate and revoke API clients and see each client's last use; every call shall be attributable to a client and, where delegated, a user; write operations shall be audited (AUD-06).  
**API-05** Errors shall use problem details ([RFC 9457](https://www.rfc-editor.org/rfc/rfc9457)) with stable machine-readable types; validation errors shall identify fields.  
**API-06** Collections shall use cursor pagination with a bounded page size, documented filtering and sorting, and "updated since" queries for synchronisation.  
**API-07** Mutating endpoints shall accept an idempotency key so that a retried request has no second effect (ASM-15, IMP-03).  
**API-08** Rate limits shall be enforced per client and per organization, documented, and signalled with HTTP 429 and `Retry-After`; bulk operations shall run as asynchronous jobs with status endpoints.  
**API-09** The platform shall deliver webhooks for a documented event catalogue including enrolment created and changed, session scheduled, changed and cancelled, attendance recorded, submission received, grade released, course completed, unit outcome recorded and credential issued and revoked, dispatched only after the originating transaction commits.  
**API-10** Webhook deliveries shall be signed with HMAC-SHA256 over message ID, timestamp and raw body, carry a unique message ID and timestamp, support secret rotation with overlapping signatures, and be retried with exponential backoff, with a delivery log, manual replay and automatic disabling of persistently failing endpoints. Recommended retry period: 72 hours [EJ][OD].  
**API-11** Webhook endpoints shall be HTTPS only; the platform shall refuse delivery to private, loopback and link-local addresses and shall not follow redirects to them; payloads shall carry identifiers and event type, with detail fetched through the API under scope.  
**API-12** Integrators shall have a sandbox organization (ORG-15) and example payloads.  
**API-13** The standards endpoints (LTI services, OneRoster, SCIM, Open Badges API, xAPI LRS) shall share the platform's token issuance, organization scoping, rate limiting and audit.  
**API-14** API responses shall obey the same authorization, field-visibility and release rules as the user interface; private notes, support records and hidden grades shall be absent unless a specific scope and permission grant them.  
**API-15** The organization context of an API call shall come from the token, never from a client-supplied identifier alone.  

### 6.37 Privacy, consent, age and retention

In almost every regime examined the school or provider is the controller and the platform a processor acting on documented instructions, so the product must let each organization meet its own duties ([GDPR](https://eur-lex.europa.eu/eli/reg/2016/679/oj); [US Department of Education on school officials](https://studentprivacy.ed.gov/faq/who-school-official-under-ferpa)). Several regimes are moving and shall be treated as configuration, not constants: the amended US COPPA rule became fully applicable on 22 April 2026 ([Federal Register](https://www.federalregister.gov/documents/2025/04/22/2025-05904/childrens-online-privacy-protection-rule)); the UK complaints duty commenced 19 June 2026 ([gov.uk](https://www.gov.uk/guidance/data-use-and-access-act-2025-plans-for-commencement)); India's operative duties fall due about mid-May 2027, with the exact date unconfirmed ([Bar & Bench](https://www.barandbench.com/news/centre-notifies-digital-personal-data-protection-rules-2025-how-different-are-they-from-the-draft-rules)); Australia's Children's Online Privacy Code was due for registration by 10 December 2026 with final text unconfirmed ([OAIC](https://www.oaic.gov.au/privacy/privacy-registers/privacy-codes/childrens-online-privacy-code)); the status of Bangladesh's ordinance is disputed between sources ([CCIA](https://ccianet.org/wp-content/uploads/2026/04/CCIA-Views-on-Bangladeshs-Personal-Data-Protection-Ordinance.pdf)); and the EU proposal to move breach notification from 72 to 96 hours was not law as of October 2026 ([Bright Defense](https://www.brightdefense.com/news/eu-digital-omnibus-seeks-96-hour-gdpr-breach-deadline/)). Clause numbers cited from statute were not all re-fetched and need a spot-check before being quoted in contracts [UV].

**PRV-01** The platform's terms and product behaviour shall treat each organization as controller of its learner data and the platform as processor; the platform shall be controller only for account, billing and security telemetry, and shall use learner data for no purpose other than providing the service to the organization.  
**PRV-02** A standard data-processing agreement with international-transfer clauses shall be available to every organization.  
**PRV-03** The platform shall publish its sub-processor list, notify organizations of changes in advance with a route to object, and show each organization which sub-processors are active for it (ORG-18). Recommended notice: 30 days [OD].  
**PRV-04** The platform shall export, per organization, a processor record of processing: categories of data and data subjects, recipients, transfers, retention and security measures.  
**PRV-05** The platform shall provide a data-subject request workflow: log the request, record the identity check, compute the due date from the organization's jurisdiction settings, allow an extension with reason, and store completion evidence. Default clocks shall be one month (GDPR and UK GDPR), 45 days (US FERPA access) and 15 days (Brazil LGPD), editable per organization. A request received by the platform shall be forwarded to the organization within a stated period; recommended 5 working days [OD]. The per-learner export shall contain profile, enrolments, attendance, submissions, grades, feedback, messages, consents, learner notes (LTL-02) and the disclosure record (PRV-13), in machine-readable form and a human-readable copy, excluding other people's data; whether staff-only notes about the learner are included shall be an explicit, recorded decision by the organization for each request, never a silent omission.  
**PRV-06** Each organization shall have a retention schedule by record class (account, applications, submissions, grades and transcripts, credentials and registers, evidence, proctoring media, messages, logs, backups); a scheduled job shall delete or anonymise expired records and produce a report; no record class shall be retained indefinitely without a stated reason; deletion shall propagate to backups within a stated maximum. Recommended maximum: 35 days [EJ][OD].  
**PRV-07** At contract end the platform shall return and delete the organization's data and issue a deletion certificate (ORG-16).  
**PRV-08** The following shall hold and shall not be configurable: no behavioural or targeted advertising; no sale of personal data; no profiling of learners except for the organization's educational purpose; no third-party trackers or analytics on learner pages unless the organization enables a named one.  
**PRV-09** The platform shall hold a consent and age model: date of birth or age band; a consent age configurable per jurisdiction (13 to 16 in the EU by member state, 13 in the UK and under US COPPA, 18 in India); a guardian link with a recorded relationship check; a consent record (who consented, to which notice version, when, by what method, and any withdrawal); and a mode in which the organization consents in place of the parent, limited to educational purposes.  
**PRV-10** For users identified as under 18, profile visibility, messaging, location features and optional analytics shall be off by default; privacy notices shall be available in child-readable language; consent and settings screens shall not use nudging design. These defaults follow the UK Age Appropriate Design Code ([ICO](https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/childrens-information/childrens-code-guidance-and-resources/age-appropriate-design-a-code-of-practice-for-online-services/)) [UV].  
**PRV-11** The platform shall supply an impact-assessment pack (data-flow diagram, data inventory, risk and mitigation template) and shall require a recorded impact assessment before an organization enables proctoring, AI scoring or prediction, any biometric integration, or national-identity verification.  
**PRV-12** An organization's primary database, object storage, backups, logs and search indexes shall stay in its chosen region; the platform shall publish every cross-region flow (support access, email, SMS, AI, conferencing).  
**PRV-13** The platform shall keep, per learner, a record of each disclosure or export of the education record to parties outside the organization's staff (AUD-10).  
**PRV-14** A learner or guardian shall be able to request correction of a record; the decision shall be recorded, and a statement of disagreement shall be attachable to the record.  
**PRV-15** Each organization shall have a data-protection complaint channel with acknowledgement and tracked response (SUP-06).  
**PRV-16** Platform support access to an organization's data shall require a support grant that is time-boxed, approved by or notified to the organization, reasoned, read-only by default, fully logged, and visible to the organization. Recommended maximum duration: 24 hours per grant [OD].  
**PRV-17** The platform shall notify affected organizations of a personal-data breach without undue delay and within a contractual limit sized to its strictest customer, giving nature, data categories, approximate numbers, likely consequences and measures taken, and shall keep a breach register per organization. Recommended limit: 48 hours from awareness [OD]; the strictest clocks found were 72 hours for controllers under GDPR and seven calendar days for contractors under New York rules ([NYSED](https://www.nysed.gov/data-privacy-security)) [UV].  
**PRV-18** Privacy notices and consent texts shall be versioned per organization, and the version shown to a user shall be recorded.  

### 6.38 Accessibility conformance

"Target WCAG 2.2 AA" was the right baseline but buyers need evidence. EN 301 549 V4.1.1, aligned to WCAG 2.2, was published on 2 September 2026, yet until it is cited in the EU Official Journal the earlier version based on WCAG 2.1 gives presumption of conformity ([Deque](https://www.deque.com/blog/en-301-549-v4-1-1-is-final-what-changed-what-it-means-and-what-you-should-do/)). US public entities must meet WCAG 2.1 AA under the ADA Title II rule from 26 April 2027 or 26 April 2028 depending on size ([ADA.gov](https://www.ada.gov/title-ii-web-rule/)). Whether the European Accessibility Act covers an LMS bought by an organization for its own learners is contested in secondary sources and unresolved here [UV].

**A11Y-01** All learner and staff web interfaces, emails, generated PDFs and mobile views shall conform to WCAG 2.2 Level A and AA, which also satisfies WCAG 2.1 AA ([WCAG 2.2](https://www.w3.org/TR/WCAG22/)).  
**A11Y-02** The platform shall publish an Accessibility Conformance Report (VPAT 2.5 INT edition) for each major release and a public accessibility statement listing known gaps, a contact and a response time, and shall commission an independent audit. Recommended audit frequency: annually [OD].  
**A11Y-03** Automated accessibility checks shall run in continuous integration on every page template with zero serious or critical violations as a release gate, and each release shall pass a manual keyboard and screen-reader script (NVDA, JAWS, VoiceOver, TalkBack) covering the journeys in section 11.  
**A11Y-04** Pointer targets shall be at least 24 by 24 CSS pixels; sticky headers, timers and banners shall never obscure the focused element; help shall appear in a consistent location; no flow shall ask for information the user already entered in it.  
**A11Y-05** Every drag interaction (ordering and matching questions, drag-and-drop questions, course builder, calendar, grade worksheet) shall have a keyboard-operable, non-drag alternative.  
**A11Y-06** Sign-in, MFA and abuse checks shall work with paste and password managers and shall not depend on a cognitive test without an alternative.  
**A11Y-07** In timed assessments the remaining time shall be announced to assistive technology at sensible thresholds, the timer shall be hideable, a session-timeout warning shall give at least 20 seconds to extend, and an idle or session timeout shall never destroy an in-progress attempt or its saved answers (EXM-08).  
**A11Y-08** Prerecorded video shall have captions (VID-09), audio shall have a transcript, visual-only information shall have audio description or a descriptive transcript, live sessions shall support captions, and the media player and any embedded third-party player shall be keyboard-operable with caption controls.  
**A11Y-09** The authoring tools shall produce semantic headings, lists and tables, prompt for alternative text, table headers, meaningful link text and language of parts, offer accessible templates by default, and include an accessibility checker for lessons and uploaded documents that reports to the author ([ATAG 2.0](https://www.w3.org/TR/ATAG20/)).  
**A11Y-10** Each question type shall be operable by keyboard and screen reader; images in questions shall require alternative text or a decorative marking; where a type cannot be made accessible for a learner, staff shall be able to assign an alternative item.  
**A11Y-11** The interface shall reflow at 320 CSS pixels and 400% zoom, tolerate text-spacing overrides, honour reduced-motion preferences, support right-to-left layouts, never use colour alone for status, and give every chart a data-table alternative.  
**A11Y-12** Accessibility of third-party integrations (proctoring, video, conferencing, LTI tools) shall be a recorded approval criterion, and a non-accessible proctoring tool shall require the alternative in AIN-09.  
**A11Y-13** On every client-side page navigation the application shall set a unique document title and move focus to the page heading or announce the title through a polite live region; closing a dialog shall return focus to its trigger; a failed form submission shall focus an error summary and associate each error with its field; autosave state shall be announced politely; the navigation progress bar shall not be the only loading indicator; deferred content shall expose a busy state. Inertia documents none of these behaviours, so they are application requirements ([Inertia scroll management](https://inertiajs.com/docs/v3/advanced/scroll-management)).  
**A11Y-14** Users shall be able to report an accessibility barrier from any page, and reports shall be tracked to resolution.  

### 6.39 Security controls and assurance

The baseline's security bullets (section 8.1) are retained; these requirements make them verifiable. OWASP ASVS 5.0.0 has about 350 requirements in 17 chapters and three levels ([OWASP ASVS](https://owasp.org/www-project-application-security-verification-standard/)); the choice of Level 2 is an inference from common practice [EJ]. Password and authenticator rules follow NIST SP 800-63B-4 ([NIST](https://pages.nist.gov/800-63-4/sp800-63b.html)). Broken access control remains first in the OWASP Top 10:2025 ([OWASP](https://owasp.org/Top10/2025/0x00_2025-Introduction/)).

**SEC-01** The application shall be verified against OWASP ASVS 5.0.0 Level 2, with Level 3 applied to tenant isolation, support access, assessment-attempt integrity and credential signing; a requirement-by-requirement trace shall be maintained [EJ].  
**SEC-02** Passwords shall be at least 15 characters when a password is the only factor and at least 8 when used with MFA; at least 64 characters shall be accepted, with Unicode and spaces; there shall be no composition rules and no periodic forced change; new passwords shall be checked against a list of common and compromised values; paste and password managers shall work; passwords shall be stored with a salted password-hashing scheme (Argon2id or bcrypt); sign-in and recovery errors shall not reveal whether an account exists.  
**SEC-03** MFA shall be mandatory as ACC-02 states and available to all users. Accepted factors shall be passkeys (WebAuthn) and time-based one-time codes; SMS codes shall be a restricted fallback only; emailed codes shall not count as a second factor; recovery codes shall be stored hashed; an MFA reset shall be a verified, audited process.  
**SEC-04** Per-account and per-IP limits with lockout or backoff shall apply to sign-in, far below the NIST ceiling of 100 consecutive failures; rate limits shall also cover password reset, invitation, verification, join codes, public credential lookup, export requests and assessment submission, with per-attempt limits for assessments rather than per-IP limits because schools share addresses.  
**SEC-05** Sessions shall have idle and absolute timeouts by role. Recommended limits: privileged roles 1 hour idle and 24 hours absolute; learners 30 days absolute [OD], within the NIST guidance. Sensitive actions (role change, export, MFA change, grade release, credential revocation, signing) shall require recent re-authentication; sessions shall rotate on sign-in, privilege change and organization switch; cookies shall be `Secure`, `HttpOnly` and `SameSite`.  
**SEC-06** Tenant isolation shall be proven by the automated suite in TEN-10, which shall be a release gate and in penetration-test scope.  
**SEC-07** Web hardening shall include a content security policy without inline script execution, HSTS, frame-ancestors, referrer and permissions policies, integrity attributes on third-party scripts, sanitisation of all rich text (CRS-21), server-side request forgery controls on every URL the server fetches (RES-01, VID-02, API-11), mass-assignment protection, and a review that shared page props leak no data.  
**SEC-08** Uploaded files shall land in quarantine; a background job shall verify type by content, size and checksum and scan for malware; only files with a clean scan state shall be downloadable by anyone other than the uploader (RES-09); archive depth and expansion shall be limited; images shall be re-encoded; SVG, HTML and macro-enabled documents shall follow a stated policy; signed download URLs shall have a stated lifetime. Recommended lifetime: 5 minutes [EJ].  
**SEC-09** Application errors shall fail closed, shall show no stack traces to users, and shall leave assessment submission recoverable and idempotent.  
**SEC-10** TLS 1.2 or later shall protect external traffic and connections to database, cache and queue; encryption at rest shall be required for database, object storage and backups; identity documents, external identifiers, accommodation reasons and payment-account details shall be encrypted at field level; keys shall be held in a managed key service and rotated; secrets shall not be stored in the repository or images and shall be rotated on staff exit; secret scanning shall run in continuous integration.  
**SEC-11** Each release shall have locked dependencies, a software bill of materials, dependency and container scanning, and reviewed changes on protected branches; static and dynamic security testing shall run in continuous integration. Recommended patch deadline for critical vulnerabilities: 7 days [EJ][OD].  
**SEC-12** A security event catalogue (authentication success and failure, MFA changes, permission denials, cross-organization denials, exports, administrative and support actions, configuration changes) shall be logged to storage separate from the application database, time-synchronised, retained per AUD-09, and monitored with alerts on defined anomalies; a fail-closed tenant-scope exception shall raise an alert.  
**SEC-13** An independent penetration test covering multi-tenant and assessment flows shall be performed at least annually and after major change; a vulnerability disclosure policy and a `security.txt` file shall be published ([RFC 9116](https://www.rfc-editor.org/rfc/rfc9116)); remediation deadlines by severity shall be defined; a summary report shall be shareable with customers under confidentiality.  
**SEC-14** [OD] The owner shall decide and record a certification roadmap (SOC 2 Type II and/or ISO/IEC 27001, with 27701 where privacy certification is wanted, and the 1EdTech TrustEd Apps rubrics). Recommended default: SOC 2 Type II first for US buyers or ISO/IEC 27001 first elsewhere.  
**SEC-15** Production personal data shall not be used in non-production environments unless anonymised; administrative interfaces shall be network-restricted; database accounts shall have least privilege, with a separate migration account.  
**SEC-16** Invitation, recovery, signing and verification links shall be signed, single-purpose and expiring; invitation links shall be bound to the invited address.  
**SEC-17** Pages containing learner personal data, grades or assessment content shall use history encryption or an equivalent so that the browser's back button after sign-out cannot reveal them.  

### 6.40 Email, SMS and cookie compliance

A platform sending invitations and reminders for many organizations is a bulk sender in mailbox-provider terms. Provider rules summarised by vendors require SPF and DKIM, a DMARC policy, one-click unsubscribe on marketing mail and a spam-complaint rate below 0.3% ([Google sender guidelines](https://support.google.com/a/answer/81126); [Red Sift](https://redsift.com/guides/bulk-email-sender-requirements)) [UV]. Country-specific SMS registration and consent rules were not researched [UV].

**MSG-01** Every message template shall be classified as service or promotional. Promotional messages shall require a recorded lawful basis or consent, carry one-click unsubscribe headers ([RFC 8058](https://www.rfc-editor.org/rfc/rfc8058)), and include sender identity and postal address; the suppression list shall take effect immediately.  
**MSG-02** The platform's sending domains shall publish aligned SPF, DKIM and DMARC records; bounces and complaints shall feed the suppression list; complaint rates shall be monitored per organization, and an organization exceeding a threshold shall be throttled.  
**MSG-03** [M] An organization shall be able to send from its own domain after a verification flow for SPF and DKIM, with fallback to the platform sender on failure.  
**MSG-04** Messages shall carry no secrets and no more personal data than needed (COM-16); links shall expire.  
**MSG-05** [M] SMS and WhatsApp shall be available as notification channels for reminders, results-available notices and credential links, using templates, with usage metered per organization (BIL-01).  
**MSG-06** [M] For each recipient of SMS or WhatsApp messages the platform shall hold an opt-in record with time and source, honour stop and help keywords, and apply quiet hours.  
**MSG-07** [M] A minor's phone number shall be messaged only with the consent PRV-09 requires.  
**MSG-08** [M] Sender registration requirements per destination country shall be confirmed per organization before the channel is enabled; they were not researched [UV].  
**MSG-09** Only strictly necessary cookies shall be set by default; any non-essential storage shall require consent through a banner where refusing is as easy as accepting; a cookie inventory shall be published; no third-party advertising or analytics shall load on learner pages (PRV-08).  

### 6.41 Copyright, takedown and content moderation

As a host of uploaded content the platform needs a notice-and-takedown process: the US safe harbour requires a registered agent, expeditious removal, a counter-notice procedure and a repeat-infringer policy ([US Copyright Office](https://www.copyright.gov/512/)), and the EU Digital Services Act requires hosting services to offer notice-and-action and a statement of reasons ([DSA](https://eur-lex.europa.eu/eli/reg/2022/2065/oj)). That a closed, invitation-only LMS is a hosting service rather than an "online platform" under the DSA is an inference from the Regulation's definitions, not regulator guidance [UV]. Educational copyright exceptions vary by country, so requirements stay exception-neutral.

**CPY-01** The platform shall publish a notice form and address for copyright and illegal-content reports, register a designated agent where required, and run a workflow of acknowledge, assess, disable access (not hard delete), notify the uploader and organization with reasons, receive a counter-notice, and restore or uphold; every step shall be timestamped and audited.  
**CPY-02** The platform shall adopt a repeat-infringer policy and shall be able to disable a content item or suspend an uploader across the organization boundary under a documented, audited procedure.  
**CPY-03** The terms and acceptable-use policy shall state moderation rules and tools; organizations shall moderate their own forums and messages (FRM-07); a documented escalation path shall exist for child-safety and threat-to-life content, including notification of authorities.  
**CPY-04** Third-party copyrighted material shall be accessible only to enrolled users of the course it is attached to and shall be removed from learner access at licence expiry (RES-12).  
**CPY-05** The owner shall record the legal-entity facts the service needs (representatives, published points of contact, transparency-reporting decision) and a decision on whether an enabled public catalogue changes the service's regulatory category.  
**CPY-06** The terms shall state that learner submissions and organization content remain theirs and that the platform's licence is limited to operating the service (NON-06).  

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
15. **Human decision:** No grade, competency decision, unit outcome, admission decision, misconduct finding or credential is final without a named, authorised human; AI output, similarity scores, integrity signals, risk flags and automation rules only inform or propose.
16. **Release covers everything:** While a result is unposted, its score, comments, annotations, rubric results and feedback files are all withheld, in every channel.
17. **Provider data is a proposal:** Attendance derived from conferencing logs, devices or check-in codes becomes a record only on the rules of LIV-04, SES-14 and SES-20; trainer confirmation or override is always possible and audited.
18. **Verification independence:** Nobody verifies their own assessment decision; a validator is never the sole determiner for a product they designed or delivered.
19. **Signed records lock:** A signed record cannot change; an amendment is a new version needing new signatures.
20. **Two clocks offline:** Anything captured offline keeps both device time and server-received time; the server time governs deadlines.
21. **Server time governs assessments:** Deadlines are computed and enforced on the server; client clocks are display only.
22. **Consent before contact and sharing:** Post-training contact, employer sharing, guardian or sponsor visibility of grades, messaging channels and optional analytics need a recorded, withdrawable basis.
23. **Minors by default protected:** Features that expose a minor to others (messaging, leaderboards, public profiles) are off until an organization enables them within the limits of FRM-08 and PRV-10.
24. **Recognition is evidenced:** Recognition wording appears only with a stored regulator reference.
25. **Entitlement is not authorization:** A plan limit never grants access and never interrupts an assessment in progress or a learner's access to issued credentials.
26. **Optional means off:** A module not enabled for an organization exposes no routes, data or jobs for it.
27. **Suspension, not deletion:** Deprovisioning by SSO, SCIM or roster sync suspends memberships; learning records stay under the retention schedule.
28. **Retention is scheduled:** Every record class has a period; deletion honours legal holds and statutory registers and propagates to backups.
29. **Adverse automation is forbidden:** No automated process withdraws, fails, suspends or revokes; it creates a task for a person.
30. **External content is isolated and untrusted:** Packaged content, imported HTML and tool launches run outside the application origin and receive the minimum personal data.

## 8. Non-functional requirements

The baseline statements in 8.1 to 8.6 are retained; seven were made specific in place and now point to numbered requirements. Section 8.7 adds measurable targets.

### 8.1 Security and privacy

- Server-side authorization for every request, background operation, export, and file download.
- Tenant-scoped data access patterns and database constraints where appropriate.
- HTTPS in all deployed environments; secure cookies, CSRF protection, rate limiting, password hashing, session invalidation, and secure recovery.
- MFA mandatory for privileged staff (ACC-02, SEC-03).
- Principle of least privilege and auditable role changes.
- Private file storage by default, generated storage keys, type/size validation, and mandatory malware scanning (RES-09, SEC-08).
- Encryption in transit (TLS 1.2 or later); encryption at rest required for database, object storage and backups (SEC-10).
- Avoid logging passwords, tokens, full assessment answers, private note contents, or unnecessary identity documents.
- Document data retention, deletion, backup, breach response, and access request procedures.
- Use OWASP authentication, authorization, file upload, and logging guidance as design inputs: [Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html), [Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html), [File Upload](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html), [Logging](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html).

### 8.2 Performance and scale

Measurable service targets are stated in section 8.7. Baseline requirements:

- Common authenticated pages shall meet the latency targets in NFR-01 at design load.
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
- Recovery point and recovery time objectives are set in NFR-06 and shall be confirmed or amended by the owner before production launch.
- Display recoverable errors and preserve learner work where feasible.

Laravel documents transaction support through its database layer and queue-based background work; use after-commit dispatch for work dependent on committed state. [Laravel database](https://laravel.com/docs/13.x/database), [Laravel queues](https://laravel.com/docs/13.x/queues), [Laravel notifications](https://laravel.com/docs/13.x/notifications).

### 8.4 Accessibility and usability

- Conform to WCAG 2.2 Level A and AA for learner and staff workflows, with the evidence required by A11Y-01 to A11Y-03.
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

### 8.7 Measurable service targets

No primary source publishing standard latency, availability or recovery targets for a SaaS LMS was found. Every figure below is a proposed default from engineering judgement aligned with common web-vitals thresholds, to be confirmed by the owner and by load-test evidence [EJ][OD].

**NFR-01** At design load, server-side response times shall be: page and data responses p95 at most 400 ms and p99 at most 1 s; assessment autosave p95 at most 200 ms and p99 at most 500 ms; assessment submission p95 at most 500 ms; public credential verification p95 at most 300 ms.  
**NFR-02** On a mid-range Android device over a 4G profile, largest contentful paint shall be at most 2.5 s and interaction-to-next-paint at most 200 ms at the 75th percentile.  
**NFR-03** Monthly availability shall be at least 99.9%, measured by external synthetic checks on sign-in and public verification; planned maintenance and deployments shall avoid organization-declared assessment windows.  
**NFR-04** Queue wait shall be p95 at most 60 s for notifications and at most 10 s for assessment scoring; an export of 50,000 rows shall complete within 5 minutes; any failed job on the assessment queue shall raise an alert.  
**NFR-05** The platform shall publish a capacity statement of the form "X concurrent active assessment candidates and Y concurrent authenticated users per organization at the NFR-01 latencies", with X and Y set from decision 13 and proven by load test (TST-07).  
**NFR-06** Recovery point objective shall be at most 5 minutes for the database and at most 24 hours for full regional loss; recovery time objective shall be at most 1 hour for a single-zone or database failure and at most 4 hours for regional recovery.  
**NFR-07** Backups shall be encrypted, held in a separate account and region within the organization's residency boundary, protected from alteration, and restored in a drill at least quarterly with timings and referential consistency of files and database recorded.  
**NFR-08** When the monthly availability budget is exhausted, feature releases shall pause in favour of reliability work.  
**NFR-09** A public status page and an incident-communication procedure shall exist.  
**NFR-10** An environment running live assessments shall not use scale-to-zero compute, and capacity shall be pre-scaled for scheduled assessment windows.  

## 9. Application architecture and separation of business logic

Sections 9.1 to 9.6 are the baseline text with documentation links moved to Laravel 13. Sections 9.7 to 9.9 add the tenancy design, timed-assessment robustness and the testing strategy.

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

Laravel's service container supports dependency injection for application actions and policies. Inertia is the server-driven page bridge; use its current documentation and matching Laravel adapter for forms and file uploads. [Laravel container](https://laravel.com/docs/13.x/container), [Inertia.js](https://inertiajs.com/).

### 9.7 Tenancy design

For a product whose users belong to several organizations and whose platform needs cross-organization operations, a single database with a non-nullable `organization_id` on every tenant-owned table is the fitting model; MySQL has no row-level security, so database-enforced isolation comes from composite keys. `stancl/tenancy` v4 has no tagged release and v3 is oriented to database-per-tenant ([Packagist](https://packagist.org/packages/stancl/tenancy)); `spatie/laravel-multitenancy` 4.3.2 supports Laravel 13 and single-database setups ([Packagist](https://packagist.org/packages/spatie/laravel-multitenancy)). The design below is the researchers' recommended default, not a sourced prescription [EJ]. Several Laravel facilities it relies on (Context, scoped bindings, scoped disks, single-server scheduling) were not re-opened in the documentation and need confirmation [UV].

**TEN-01** The system of record shall be one MySQL database with a shared schema; every tenant-owned table shall carry a non-null `organization_id`. Database-per-tenant is the rejected alternative; keeping `organization_id` everywhere preserves the option of moving a large organization to dedicated infrastructure later.  
**TEN-02** The organization shall be identified by a slug in the URL path (`/{organization}/...`), with membership verified on every request; public credential verification shall live outside the organization prefix; slugs shall be immutable or redirected, with reserved words blocked; a custom domain (ORG-12) shall resolve to the same checks. Subdomain identification is the recorded alternative.  
**TEN-03** Tenancy shall be implemented by a small in-house kernel: a resolving middleware, a request- and job-scoped current-organization context, a model trait that applies a global scope and fills `organization_id` on create, and a queue middleware that restores context. `spatie/laravel-multitenancy` 4.x is the recorded alternative.  
**TEN-04** The tenant scope shall fail closed: with no current organization a tenant query shall throw, never run unfiltered.  
**TEN-05** The following shall be treated as scope bypass risks with mandatory mitigations: raw and query-builder access; joins and relationship existence queries; removal of global scopes (confined to an allow-listed set of platform classes, enforced by an architecture test); `exists` and `unique` validation rules (always constrained by organization); route-model binding (children resolved through the organization); upserts and bulk updates; soft-deleted lookups; and search results.  
**TEN-06** Every tenant-owned table shall have a unique key on `(organization_id, id)`, and child tables shall reference parents by composite foreign key `(organization_id, parent_id)`, so that a cross-organization relationship cannot be stored; business keys shall be unique per organization; secondary indexes shall lead with `organization_id`.  
**TEN-07** Queued jobs shall carry `organization_id` in their payload, set and clear the context through middleware, re-load models, re-check state and re-authorise user-initiated actions; lock and rate-limit keys shall include the organization; bulk imports and exports shall use a separate queue so one organization cannot delay assessment finalisation for another.  
**TEN-08** Cache keys for tenant data shall be prefixed by organization; authorization results shall never be cached across organizations; object-storage keys shall begin with an organization prefix and use generated names; every search query shall filter by organization; broadcast channels shall be private and named per organization.  
**TEN-09** The session shall store only the current organization identifier; membership status shall be re-checked on every request so that suspension takes effect immediately; scheduled work shall iterate organizations and dispatch one job per organization, evaluating due times in each organization's time zone.  
**TEN-10** A leak-prevention suite shall be a release gate: every feature test seeded with two organizations; every tenant route exercised as a user of organization B against organization A's identifiers, expecting "not found"; page props asserted free of foreign organization identifiers; a schema test failing when a table lacks `organization_id` unless allow-listed as global; an architecture test that every tenant model uses the tenancy trait; download, export and signed-URL tests; job tests run with no ambient context; and the same checks for the API, webhooks, LRS, LTI services and SCIM.  
**TEN-11** Internal keys shall be integers; anything exposed in URLs or page props shall use a separate time-ordered public identifier; credential verification references shall follow CRD-05.  

### 9.8 Timed-assessment robustness

No Laravel or Inertia source prescribes an assessment architecture; this design is derived from framework primitives the research verified (after-commit dispatch, unique and overlap locks, standalone HTTP requests in Inertia 3) and is engineering judgement throughout [EJ] ([Laravel queues](https://laravel.com/docs/13.x/queues); [Inertia v3 upgrade guide](https://inertiajs.com/docs/v3/getting-started/upgrade-guide)).

**EXM-01** At attempt start the server shall store the start time and a deadline computed as the earlier of (start + duration + accommodation) and (window close + late allowance), in UTC. Every response shall carry server time and the deadline; the client countdown shall be display only and shall re-synchronise on each save.  
**EXM-02** Each changed answer shall be saved by a small background request shortly after input, with a periodic flush and a save on blur, tab hide and page hide; each save shall carry a per-question increasing sequence number and an idempotency key; the server shall upsert on (attempt, question) and ignore a write whose sequence is not greater than the stored one; unsent answers shall be kept in browser storage and replayed on reconnect or reload; saving shall never block navigation between questions (ASM-13).  
**EXM-03** The server shall reject and log any answer written after the deadline plus a configurable grace. Recommended grace: 30 seconds [OD].  
**EXM-04** Pausing or extending an attempt shall move the deadline through an audited adjustment event and shall never edit the start time.  
**EXM-05** An attempt shall hold one active session token; opening it in another tab or device shall be refused or shall take over and invalidate the earlier one, by policy, with the event logged; a stale tab shall not overwrite newer answers.  
**EXM-06** Finalisation shall run in one transaction that locks the attempt row, returns the existing receipt if the attempt is already final, and otherwise records submission at server time and snapshots answers; scoring shall be dispatched after commit (ASM-15).  
**EXM-07** Expiry shall be enforced by three paths that call the same idempotent action: on any request after the deadline, by a delayed job created at start, and by a recurring sweep.  
**EXM-08** Session or idle timeout during an attempt shall require re-authentication and return the learner to the attempt with saved answers and the correct remaining time.  
**EXM-09** The save and submit path shall do constant work per request: no synchronous scoring, notifications or change-capture hooks; scoring and notifications shall run on a dedicated queue with reserved capacity; periodic flushes shall be jittered so a cohort that started together does not save in the same second.  
**EXM-10** If the server is unreachable at the deadline the client shall keep the local copy, tell the learner that the last server-saved state is what will be submitted under the configured expiry behaviour (ASM-17), and offer a "report a problem" route that staff resolve with an audited extension or reopening.  
**EXM-11** Real-time features (live counts, invigilator dashboards) shall be enhancements only; timing, saving and submission shall work over plain HTTP.  
**EXM-12** Optimistic interface updates shall not be used for submission, grading, signing or payment.  

### 9.9 Testing and quality strategy

Pest 5 requires PHP 8.4 or later and offers browser, architecture, type-coverage and mutation testing ([Pest](https://pestphp.com/docs/installation)); Larastan 3.15 supports Laravel 13 ([Packagist](https://packagist.org/packages/larastan/larastan)). Thresholds below are engineering judgement [EJ].

**TST-01** Domain services (scoring, completion, eligibility, capacity, gradebook calculation, hours ledger) shall have unit tests that need no HTTP request.  
**TST-02** Each action and route shall have feature tests asserting status, page component and the exact set of page-prop keys, so that over-serialisation fails a test (section 9.6, COM-04).  
**TST-03** A permission matrix test (role by action by scope) shall be generated from the permission catalogue (ROL-01).  
**TST-04** The tenant-isolation suite (TEN-10) shall block release on any failure.  
**TST-05** Browser tests shall cover every journey in section 11 and assessment resilience (offline, reload, second tab, changed client clock).  
**TST-06** Architecture tests shall enforce: controllers do not build queries or send mail or notifications; domain code does not depend on HTTP or Inertia; tenant models use the tenancy trait; global-scope removal only in allow-listed classes; no environment reads outside configuration; all jobs implement the tenant-context contract.  
**TST-07** Load tests shall script steady browsing, an assessment start storm, sustained autosave, a submission storm at the deadline, and bulk import or export concurrent with autosave, with NFR thresholds encoded so regression fails the run; they shall run before launch and before any large scheduled assessment.  
**TST-08** Static analysis shall run at a strict level on PHP and TypeScript, with accessibility lint rules and formatting checks. Recommended: PHPStan level 8 from the first commit.  
**TST-09** Continuous integration shall run on PHP 8.4 with a MySQL 8.4 service, never SQLite, because constraints, composite keys, JSON and full-text behave differently; a nightly run shall cover PHP 8.5 and MySQL 9.7 LTS; dependency audits and a migration up-and-down check shall run on every change.  
**TST-10** Mutation testing shall cover scoring, completion, eligibility and gradebook code.  
**TST-11** Where conformance is claimed (SCORM, LRS, LTI, Open Badges), the corresponding public test suite shall be run and its logs retained (PKG-09, PKG-11, LTI-14, CRD-14).  
**TST-12** Every acceptance criterion in section 11 shall map to at least one automated test.  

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

### Additions to the conceptual model

- **Identity, access and tenancy:** `roles`, `permissions` (catalogue), `role_permissions`, `role_assignments` (scope type, scope id, start, end), `feature_flags`, `identity_providers`, `external_identities`, `scim_tokens`, `passkeys`, `sessions`, `support_grants`, `guardian_links`, `pairing_codes`, `join_codes`, `consents`, `privacy_notice_versions`, `organization_domains`, `academic_periods`.
- **Curriculum and content:** `availability_conditions`, `completion_rules`, `activity_overrides`, `master_course_links`, `content_bank_items`, `packages`, `package_versions`, `package_items` (SCO or assignable unit), `package_registrations`, `package_attempts`, `runtime_data`, `xapi_statements`, `xapi_documents`, `learning_events`, `flashcard_decks`, `flashcards`, `flashcard_reviews`, `learner_notes_private`, `bookmarks`.
- **Groups, communication and surveys:** `groups`, `group_sets`, `group_memberships`, `forums`, `threads`, `posts`, `moderation_reports`, `moderation_actions`, `messages`, `surveys`, `survey_questions`, `survey_responses` (no user link when anonymous), `survey_completions`, `message_templates`, `channel_opt_ins`, `suppression_list`, `automation_rules`, `automation_runs`.
- **Assessment and grading:** `gradebook_categories`, `grade_items`, `grade_schemes`, `posting_events`, `marking_allocations`, `provisional_marks`, `moderation_records`, `annotations`, `comment_library`, `rubric_templates`, `peer_review_activities`, `peer_allocations`, `peer_reviews`, `accommodation_profiles`, `attempt_events`, `attempt_adjustments`, `misconduct_cases`, `similarity_reports`, `appeals`.
- **Interoperability:** `lti_registrations`, `lti_deployments`, `lti_placements`, `lti_resource_links`, `lti_line_items`, `lti_launch_logs`, `nonce_cache`, `oauth_clients`, `api_tokens`, `webhook_endpoints`, `webhook_deliveries`, `sis_connections`, `sis_sync_runs`, `external_ids`, `conference_connections`, `conference_meetings`, `conference_participants`, `recordings`.
- **AI:** `ai_features` (inventory), `ai_provider_configs`, `ai_calls`, `ai_artefacts` (draft, reviewer, decision), `ai_notice_acceptances`.
- **Engagement and commerce:** `point_events`, `badges_awarded`, `goals`, `streaks`, `offline_packs`, `sync_queue_events`, `prices`, `orders`, `payments`, `payment_events`, `manual_payments`, `instalment_plans`, `coupons`, `invoices`, `refunds`, `fee_waivers`, `seat_blocks`, `stipends`, `plans`, `subscriptions`, `usage_meters`.
- **Vocational:** `frameworks`, `standard_nodes` (tree with level label), `packaging_rules`, `unit_enrolments`, `unit_outcomes`, `instruments`, `instrument_criteria`, `evidence_items`, `evidence_mappings`, `rpl_applications`, `credit_transfers`, `skills_scans`, `sampling_plans`, `sampling_records`, `verification_actions`, `validation_cycles`, `standardisation_meetings`, `external_verifier_visits`, `host_employers`, `placements`, `supervisors`, `logbook_entries`, `hours_ledger`, `milestones`, `workplace_visits`, `training_plans`, `progress_reviews`, `staff_credentials`, `trainer_matrix`, `cpd_entries`, `rooms`, `equipment`, `resource_bookings`, `intake_rounds`, `applicants`, `applications`, `eligibility_results`, `interview_scores`, `document_checklists`, `documents`, `funders`, `employers`, `job_demands`, `employment_outcomes`, `tracer_waves`, `tracer_responses`, `migration_profiles`, `external_test_results`, `inspections`, `report_templates`, `code_mappings`, `submission_register`, `recertification_cycles`, `role_profiles`.
- **Credentials, signatures and privacy operations:** `issuer_keys`, `status_lists`, `credential_approvals`, `credential_register`, `signatures`, `signed_record_versions`, `portfolio_showcases`, `data_subject_requests`, `retention_schedules`, `retention_runs`, `legal_holds`, `disclosure_log`, `breach_register`, `takedown_notices`, `complaints`.

### Additional data rules

- Apply the composite-key pattern of TEN-06 to every table above except global catalogues (`permissions`, `plans`, `ai_features`).
- Emulate "unique among active rows" with a generated column that is null when inactive, since MySQL has no filtered unique index; MySQL 8.4 requires foreign keys to reference a full unique key by default, which the composite pattern satisfies. These MySQL behaviours were stated from prior knowledge and were not re-read in the manual [UV].
- Store instants in UTC with microsecond precision and the IANA zone on organization, user and session; store date-only deadlines as dates with an explicit policy ("end of day in the batch time zone") resolved at evaluation; expand recurring sessions in the event's local zone so a 09:00 class stays at 09:00 across daylight-saving changes.
- Keep grades as append-only `grading_events` with the current grade as a projection; keep `xapi_statements`, `audit_logs`, `signatures`, `credential_register` and `submission_register` append-only.
- Use an integer version column for optimistic locking on course content, assessments, questions, rubrics and gradebook settings, surfacing a conflict to the user as a reload-or-merge prompt.
- Store anonymous survey answers without any user key; store completion separately.

## 11. Key user journeys and acceptance criteria

Journeys 11.1 to 11.4 are the baseline journeys; 11.3 gains further acceptance criteria. Journeys 11.5 onward are new.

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

**Additional acceptance for 11.3 (timed assessment):** a double submit yields one finalised attempt; a submit racing automatic expiry yields one finalised attempt; an answer written after deadline plus grace is rejected and logged; a stale tab cannot overwrite newer answers; reloading mid-attempt restores answers and the correct remaining time; changing the device clock does not extend time; an accommodation changes only that learner's deadline; a session timeout does not end the attempt.

### 11.5 Cross-organization isolation

1. A user who is staff in organization B requests any organization A resource by identifier through pages, downloads, exports, search, API, webhooks, LRS and LTI services.

**Acceptance:** every request returns "not found" without revealing existence; no page prop, job, cache entry, notification or signed URL carries organization A data; the suite of TEN-10 passes before every release.

### 11.6 Mark, moderate and release an assignment

1. Staff configure anonymous marking, two markers and manual posting.
2. Markers annotate, score with the rubric and complete marking; a discrepancy above threshold routes to a moderator.
3. The moderator sets the final mark; an authorised user reveals identities and posts results to one batch.

**Acceptance:** before posting, the learner's pages, notifications, exports and API responses contain no score, comment, annotation or rubric result; after posting to one batch, learners in other batches still see nothing; every mark change shows marker, time, prior value and reason.

### 11.7 Change a release rule after learners have progressed

1. A teacher adds a prerequisite and edits a completion condition on a module some learners have completed.
2. The platform shows affected learners and asks whether to keep completions and whether to re-lock.

**Acceptance:** with "keep" chosen no existing completion or issued credential changes; manual completions survive any recalculation; the change and the choice are audited.

### 11.8 Add packaged content and an external tool

1. An author imports a SCORM package and a cmi5 package and places an approved LTI tool with grade return.
2. Learners launch each; results flow to completion and gradebook.

**Acceptance:** a package with path traversal is rejected; packaged content cannot read the application session; the launch token cannot be reused; the tool receives no name or email unless the registration allows it; a score posted to a line item the tool does not own is refused; an LTI 1.1 launch is impossible.

### 11.9 Link a guardian

1. A learner generates a pairing code; the guardian redeems it and opens the dashboard.

**Acceptance:** the code works once and expires; the guardian sees only record types the visibility matrix allows and never private notes; an adult learner can revoke the link and access ends on the next request; every step is audited.

### 11.10 Enforce SSO and deprovision

1. An owner verifies a domain, configures an identity provider and enforces SSO for staff.
2. The identity provider deactivates a teacher through SCIM.

**Acceptance:** an unverified-domain assertion cannot link to an existing account; switching into the SSO-enforced organization requires the SSO sign-in; deactivation suspends the membership and revokes sessions and tokens within one request cycle; the teacher's grading history remains.

### 11.11 Draft feedback with AI

1. An organization enables AI feedback drafting for one course; a grader accepts the AI notice and requests a draft from their notes.
2. The grader edits and releases the feedback.

**Acceptance:** with the flag off no AI route responds; the draft is labelled and cannot be released without the grader's action; the call log records model, tokens and user; the learner is told AI assisted; no grade is written by the AI call.

### 11.12 Achieve a unit of competency

1. A learner is granted one unit by RPL and assessed on another by observation and questioning.
2. The assessor, whose credential is current, records decisions and signs; an internal verifier samples and agrees; the approval chain completes; the certificate is issued.

**Acceptance:** a unit cannot be marked achieved while a required criterion lacks a decision; an assessor with an expired credential is blocked or warned per policy and any override is audited; the verifier cannot be the assessor; an open verification action blocks issuance; amending a signed decision creates a new version needing new signatures.

### 11.13 Record work-based learning

1. Staff create a placement; the learner logs hours offline with photos; the supervisor approves by signed link; a visit and a milestone are recorded.

**Acceptance:** the entry shows device and server times; an approved entry cannot be edited; hours inside a break in learning are refused; the ledger shows required, planned, logged and approved hours; completion is refused below the minimum approved hours without a recorded exception.

### 11.14 Run a pre-departure orientation batch

1. Staff create the batch from destination templates; the roster locks before day one; learners check in and out by code each day; certificates pass the approval chain.

**Acceptance:** a late roster addition needs an audited override; a learner missing a session is not eligible until a make-up is attended; the anomaly report lists any session whose check-ins share one timestamp; the certificate shows recognition wording only if a regulator reference is stored.

### 11.15 Take attendance from an online session

1. A trainer schedules a session with an integrated meeting; after it ends the participant report is imported.

**Acceptance:** attendance appears as a proposal, not a record; unmatched participants are listed; confirming writes audited records; an existing manual mark is never silently replaced; with the provider disconnected, the session still works with a plain URL.

### 11.16 Study offline and synchronise

1. A learner downloads a module pack, studies and answers practice questions offline, then reconnects.

**Acceptance:** locked content is absent from the pack; progress and practice sync once without duplicates; a graded timed assessment cannot be started offline; the pack disappears when the enrolment ends.

### 11.17 Pay for a course

1. A learner pays through a gateway; another pays cash recorded by staff with an instalment plan.

**Acceptance:** a repeated gateway notification creates one payment and one enrolment; an unverified client-side "success" creates no enrolment; the manual payment has reference, attachment and audit entry; an overdue instalment applies only the configured consequence; no card number is stored.

### 11.18 Answer a data-subject request and apply retention

1. A learner requests their data; staff verify identity and produce the export; later the retention job runs.

**Acceptance:** the request shows its due date and outcome; the export contains no other person's data; the staff-notes decision is recorded; the retention report lists what was deleted; records under legal hold and statutory registers are untouched.

### 11.19 Handle a copyright notice

1. A rights holder files a notice; platform staff disable access and notify the uploader; a counter-notice arrives.

**Acceptance:** the item is disabled, not deleted; the uploader receives reasons; every step is timestamped; restoring returns the item to its previous attachments.

### 11.20 Recertify

1. A credential with a 12-month validity and a 30-day renewal window approaches expiry.

**Acceptance:** the holder is assigned the refresher automatically when the window opens; states move through due, overdue and expired on the right dates; the dashboard counts match the underlying records; completing the refresher issues a new credential that supersedes the old one.

### 11.21 Admit an applicant

1. An applicant applies, uploads documents, sits a placement test, is ranked, receives an offer and signs the agreement.

**Acceptance:** each eligibility criterion shows pass or fail; an override has a reason; equity data is absent from selection views; accepting the offer creates one enrolment; a rejected applicant's data is deleted on schedule.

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

### Additions

- **Public and account:** self-registration and join-code entry; SSO and passkey sign-in; application and expression-of-interest forms; checkout; accessibility statement; notice-and-takedown form; status page link; shared portfolio showcase.
- **Organization staff:** roles and permission matrix; feature flags; SSO, SCIM and domain verification; API clients and webhooks; sub-processor and data-region view; gradebook and posting; marking workspace with annotation, comment library and moderation; peer-assessment management; condition builder with affected-learner preview; groups and group sets; forums and moderation queue; survey builder and results; content bank and package manager; LTI tool registry; question import and export; conferencing connections and attendance proposals; AI settings, AI facts and usage; automation rules; payments, invoices, seat blocks and plan usage; qualification frameworks and unit mapping; RPL and credit-transfer queue; verification sampling and validation schedule; placements, logbooks, visits and hours ledger; trainer matrix and credential register; rooms, equipment and clash resolution; admissions pipeline; employers, job demands, outcomes and tracer waves; migration profiles and readiness; regulator templates and submission register; recertification and compliance dashboard; data-subject requests, retention schedule, legal holds and breach register.
- **Learner:** to-do and timeline; practice quizzes and flashcards; private notes and bookmarks; offline packs and data-saver; portfolio and showcase; logbook and journal; skills scan and RPL application; consent and privacy settings; session and device list; AI tools where enabled; payments and receipts; goals and streaks where enabled.
- **Guardian, sponsor, supervisor, verifier:** guardian dashboard; sponsor seat-block view; supervisor approval and signing; external-verifier sample view.
- **Platform administration:** organizations and plans; support grants; sub-processor register; takedown and repeat-infringer cases; platform feature flags; health and queue status.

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

### Additions

- Identity providers (SAML 2.0, OpenID Connect), SCIM clients, social sign-in (Google, Microsoft)
- LTI 1.3 tools; optional LTI tool role toward other platforms
- SCORM and cmi5 content; H5P; external Learning Record Stores
- Student information systems through OneRoster 1.2
- Conferencing providers (Zoom, Microsoft Teams, Google Meet; BigBlueButton and Jitsi as should)
- Calendar providers (Google, Microsoft 365) for one-way push
- AI model providers, including a self-hosted option
- Text-similarity providers; optional proctoring and lockdown-browser vendors
- Payment gateways (international card processor and regional mobile-money gateways)
- SMS and WhatsApp providers; push-notification services
- Key-management service for credential-signing keys; external wallets and hosts through the Open Badges 3.0 API
- Regulator and funder interfaces through adapters; optional national-identity verification
- Attendance devices through the API

Every integration in this list shall sit behind an adapter (section 8.6), be listed as a sub-processor where it processes personal data (PRV-03), verify inbound webhooks by signature, and degrade to the stated fallback when unavailable.

## 14. Operational and deployment requirements

The baseline left the Laravel major open. It is now fixed, because Laravel 13 (released 17 March 2026, PHP 8.3 to 8.5) is the only major still receiving bug fixes, while Laravel 12 is security-only until 24 February 2027 ([Laravel release notes](https://laravel.com/docs/releases)). PHP 8.4 leaves active support on 31 December 2026 and has security support until 31 December 2028 ([PHP supported versions](https://www.php.net/supported-versions.php)); it remains the right constraint because it sits inside Laravel 13's range and is the expected minimum for Laravel 14, which is provisional ([Laravel News](https://laravel-news.com/laravel-14)). MySQL 8.4 and 9.7 are the two current LTS series ([MySQL releases](https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html)). Inertia 3 was released on 26 March 2026 ([Inertia](https://inertiajs.com/docs/v3/getting-started/index)). Package choices below are recommended defaults [EJ]; versions are as observed in the research and several were seen only at search-summary level [UV].

**OPS-01** The runtime shall be PHP 8.4; continuous integration shall also run the test suite on PHP 8.5 so the runtime can be raised without a rewrite.  
**OPS-02** The framework shall be Laravel 13.x at its latest minor; Laravel 12 shall not be used. The upgrade policy shall be to adopt each new Laravel major within about six months of release and never to run a major in production past its bug-fix window [EJ]. The newly announced "Laravel Rust" framework is out of scope.  
**OPS-03** MySQL 8.4 LTS shall be the minimum supported server and the feature set the schema is written against; MySQL 9.7 LTS shall be a permitted, CI-tested target; InnoDB, foreign keys, check constraints and transactions shall be used; local, CI and production shall run the same MySQL major and minor.  
**OPS-04** The frontend shall use Inertia.js 3.x. Recommended adapter: React 19 with TypeScript in strict mode, Tailwind CSS 4 and shadcn/ui, started from the official React starter kit with its Teams option (modelled as Organization), Fortify authentication and Wayfinder routing [OD]. Wayfinder was at 0.1.x beta, so its version shall be pinned ([Packagist](https://packagist.org/packages/laravel/wayfinder)). Vue 3 is the equally supported alternative. The adapter choice changes no server-side requirement.  
**OPS-05** Server-side rendering shall be used only for public pages (credential verification, catalogue, landing) and disabled for authenticated routes, so the rendering process is not on the assessment path [EJ].  
**OPS-06** Queues shall run on Redis or Valkey with a queue supervisor, or on managed queues; after-commit dispatch shall be the connection default (COM-08); queues shall be separated by priority (assessments, default, notifications, bulk); every job shall declare tries, backoff and timeout and be idempotent on a natural key; payloads carrying personal data shall be encrypted; failed jobs shall be retained, alerted on and pruned on schedule. The database queue driver is acceptable only for local development.  
**OPS-07** One scheduler entry shall run scheduled tasks, each guarded against overlap and against running on more than one node; long work shall be dispatched to queues.  
**OPS-08** Recommended components [EJ]: streaming CSV and XLSX libraries for imports and exports; `spatie/laravel-pdf` 2.x with a Chromium-in-container driver for certificates and a pure-PHP driver as fallback; private S3-compatible object storage with multipart direct uploads; ClamAV as a scanning side-car; a ProseMirror-based editor storing JSON with server-side allow-list rendering and `symfony/html-sanitizer` for imported HTML; an application-owned append-only audit table as the system of record, with a model-change package only as a supplement; Pennant for feature flags; Cashier only if plan billing by card is enabled.  
**OPS-09** Logs shall be structured, carry request identifier, organization identifier and user identifier, and redact passwords, tokens, cookies, answer bodies, note bodies and document numbers; traces shall propagate from request to queued job; metrics shall cover rate, errors and duration per route, queue depth and wait, database connections, slow queries, and active attempts and autosave error rate.  
**OPS-10** A liveness endpoint without dependencies and a restricted readiness endpoint checking database, cache, queue heartbeat, storage and scheduler heartbeat shall exist; external synthetic checks shall cover sign-in and public verification.  
**OPS-11** Deployments shall be zero-downtime from an immutable build with migration, switch, cache warm-up, worker reload, smoke checks and automatic rollback; maintenance mode shall not be used for routine releases; deployments shall be frozen during declared assessment windows.  
**OPS-12** Schema changes shall follow expand-and-contract: add, backfill in chunked jobs, switch, and remove in a later release; every migration shall be reviewed for locking and tested against a production-sized copy.  
**OPS-13** Secrets shall come from a secrets manager; the application key shall have a rotation procedure; the application database account shall have no schema-change rights and no delete right on audit tables (AUD-07).  
**OPS-14** Environments shall be local, CI, staging (production-like, anonymised data only) and production; request-recording debug tools shall not run in production because they capture learner data.  
**OPS-15** [OD] Hosting shall be decided between a managed Laravel platform and self-managed servers after checking region availability against PRV-12 and the need to run side-cars (Chromium, scanner, upload service). Serverless functions shall not be the default because of request-time and upload limits [EJ]. Recommended default: a managed platform if a region satisfying residency exists, otherwise self-managed in the required region.  
**OPS-16** A long-running application server shall be enabled only after the context-leak tests of TEN-10 pass under it.  
**OPS-17** Interface strings shall be translated through translation files shared to the client; locale formatting shall use platform internationalisation APIs; right-to-left support shall use logical CSS properties and the document direction; full courses shall be modelled as separate language variants rather than field-level translations.  
**OPS-18** The baseline operational statements remain in force: separate web and worker processes; private object storage for submissions and restricted resources; environment-specific configuration; centralised error monitoring, uptime checks, queue-failure monitoring and capacity monitoring; and definition of production domains, email deliverability, data residency, backup retention and disaster recovery before launch, now specified by MSG-02, PRV-12, NFR-06 and NFR-07.  

## 15. Product decisions — resolved with recommended defaults

The baseline listed 18 open decisions. Each now has a recommended default, which applies until the owner records a different choice. Items 19 to 30 are new decisions the research surfaced. All defaults are [OD].

| # | Decision | Recommended default | Where specified |
|---|---|---|---|
| 1 | Organization model | Both self-service signup and administrator-created organizations; self-service switchable off | REG-06 |
| 2 | Frontend adapter and SSR | React 19 with TypeScript; SSR for public pages only | OPS-04, OPS-05 |
| 3 | Public catalogue and marketplace | Public catalogue available as an optional per-organization feature; no multi-instructor marketplace or payouts | CRS-11, NON-12, PAY |
| 4 | Physical book lending | Out of scope | RES-11 |
| 5 | Direct messaging and forums | Forums and lesson Q&A specified and on for adult-only organizations; direct messaging off by default; both off where minors are enrolled until enabled | COM-09, FRM |
| 6 | Payments | Tenant plan billing for hosted SaaS; course fees as an optional module with manual payments first-class and each organization's own merchant account | BIL, PAY |
| 7 | Learner data fields | Minimal core profile; first-class encrypted external identifiers; everything else as custom fields with sensitivity classes | ACC-14, ORG-07 |
| 8 | Jurisdictions, ages, consent, residency, retention | Configurable per organization: consent age, request clocks, retention schedule, region; no jurisdiction hard-coded; counsel confirms per market | PRV-05, PRV-06, PRV-09, PRV-12 |
| 9 | Issuer authority and standards-based credentials | PDF certificates core; Open Badges 3.0 as an optional module with per-organization issuer keys; recognition wording only with a regulator reference | CRD-13..CRD-21 |
| 10 | Video privacy | Third-party embeds with click-to-load by default; managed signed playback as an optional module | VID-10, VID-11 |
| 11 | Identity verification and proctoring | No proctoring by default; supervised-centre mode and low-intrusion controls core; third-party proctoring only after a recorded impact assessment, with an alternative path | ASM-32, AIN-08..AIN-12 |
| 12 | Languages, RTL, accessibility target | Unicode and RTL-capable from the start; WCAG 2.2 A and AA with a published conformance report | A11Y-01, A11Y-02, OPS-17 |
| 13 | Scale targets | To be supplied by the owner; the capacity statement template and load tests are fixed, the numbers are not | NFR-05, TST-07 |
| 14 | Import sources | CSV, OneRoster 1.2 CSV, QTI 2.1/2.2/3.0, Common Cartridge 1.1–1.4, SCORM, cmi5 | IMP-10, QCC, ROS, PKG |
| 15 | External integrations | Public API and webhooks core; regulator, employer and identity integrations through optional adapters | API, RGR-08, ADM-08 |
| 16 | Guardian and sponsor access | Optional module; grades and feedback hidden by default; adult learners control the link | GDN-03, GDN-08, GDN-10 |
| 17 | Grade scales, attendance policy, pass rules, validity, appeals | Per-organization configuration through gradebook schemes, attendance rule bases, credential validity rules and the appeals register; manual posting as default | GRB-06, GRB-07, SES-16, CRD-22, SUP-06 |
| 18 | Support, moderation, escalation | Support grants at most 24 hours; organizations moderate their own spaces; platform escalation path for child-safety and threat-to-life content | PRV-16, FRM-07, CPY-03 |
| 19 | Tenancy model | Single database, shared schema, path-based identification, in-house kernel | TEN-01..TEN-03 |
| 20 | AI | Off by default; staff authoring aids, summarise/explain/translate and captions first; tutor optional; no predictive scores by default | AIG |
| 21 | SCORM 2004 sequencing depth | Single-SCO and simple flow first; unsupported sequencing declared at import | PKG-07 |
| 22 | Certifications to pursue | SOC 2 Type II or ISO/IEC 27001 by market; 1EdTech LTI and Open Badges certification after general availability | SEC-14, LTI-14 |
| 23 | Mobile apps | Responsive web and installable web app first; shared store app, Android first, when offline submission is needed | MOB-04, MOB-11 |
| 24 | Non-email learner sign-in | Enabled per organization with staff-assisted recovery | ACC-10 |
| 25 | Hosting | Managed platform if a compliant region exists, otherwise self-managed | OPS-15 |
| 26 | Service targets | The NFR-01 to NFR-07 figures, pending load-test evidence | Section 8.7 |
| 27 | Breach-notification limit to organizations | 48 hours from awareness | PRV-17 |
| 28 | Vocational suite packaging | Enabled as a whole or per requirement group | Section 5.1 |
| 29 | Gamification | Off by default; no grade-based or individual public leaderboards | GAM |
| 30 | Tracer waves | 3, 6 and 12 months | EMP-05 |

Organization-level configuration captures these where policies legitimately differ. As in the baseline, core security and historical-integrity rules are not configurable away; this specification adds the non-requirements of section 5.2 and business rules 15 to 30 to that protected set.

## 16. Change log versus the baseline document

| Area | Change |
|---|---|
| Baseline requirements | All 176 retained with unchanged IDs. Tightened in place: ACC-02 (MFA mandatory for privileged roles), RES-09 (malware scanning required, quarantine until clean), ASM-13 (autosave required with explicit states), ASM-26 (proctoring off by default with minimum controls), COM-09 (forums and messaging specified, protective defaults), CRD-05 (128-bit random verification reference) |
| Same-prefix additions | 128 new requirements under existing prefixes: ORG-11..18, ACC-10..15, CRS-16..25, RES-12..16, VID-09..13, ENR-12..18, SES-13..23, ASM-27..39, CMP-10..17, SUB-09..17, COM-11..17, PRG-10..14, RPT-09..15, CRD-13..27, SUP-06..07, IMP-09..13, AUD-06..10 |
| New requirement groups | 50 groups, 527 requirements: ROL, SSO, REG, GDN, GRB, MRK, PAS, CND, GRP, FRM, SRV, PKG, LTI, QCC, ROS, LIV, AIG, AIN, GAM, PRA, LTL, MOB, PAY, BIL, QUA, RPL, VER, WBL, TRN, RSC, ADM, EMP, PDT, RGR, RCT, PFO, SIG, AUT, API, PRV, A11Y, SEC, MSG, CPY, NFR, TEN, EXM, TST, OPS, NON |
| Sections 1–5 | Third product mode added; goals, terminology and actors extended; capability map items 16–30; core-versus-module table; explicit non-requirements |
| Section 7 | Business rules 15–30 added |
| Section 8 | Seven baseline bullets made specific in place (MFA, encryption at rest, scanning, latency, service targets, RPO/RTO, WCAG conformance); section 8.7 adds numeric targets, all labelled as proposed defaults |
| Section 9 | Links moved to Laravel 13; tenancy design, timed-assessment robustness and testing strategy added |
| Section 10 | Domain model extended; additional data rules |
| Section 11 | Further acceptance criteria for the exam journey; 17 new journeys |
| Sections 12–13 | New interface areas and integration boundaries |
| Section 14 | Laravel 13.x, Inertia 3.x, MySQL 8.4 LTS (9.7 LTS permitted) fixed; baseline statement that the Laravel major was left open is superseded |
| Section 15 | All 18 decisions given recommended defaults; 12 new decisions |
| References | Laravel links moved from 12.x to 13.x; standards, legal, research and vendor sources added |

## 17. References

Links marked in the text with [UV] were read at search-summary level, come from vendors or third-party guides, or were stated from background knowledge; see section 0.3. The Laravel 13 pages for authorization, container, database, filesystem and notifications are the 13.x successors of the baseline's 12.x links and were not each re-opened in the research.

**Technical baseline**
- [Laravel release notes and support policy](https://laravel.com/docs/releases) · [Laravel 13 starter kits](https://laravel.com/docs/13.x/starter-kits) · [Laravel 13 queues](https://laravel.com/docs/13.x/queues) · [Laravel 13 deployment](https://laravel.com/docs/13.x/deployment)
- [Laravel authorization](https://laravel.com/docs/13.x/authorization) · [service container](https://laravel.com/docs/13.x/container) · [database](https://laravel.com/docs/13.x/database) · [filesystem](https://laravel.com/docs/13.x/filesystem) · [notifications](https://laravel.com/docs/13.x/notifications)
- [PHP supported versions](https://www.php.net/supported-versions.php) · [MySQL releases](https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html) · [Inertia.js v3](https://inertiajs.com/docs/v3/getting-started/index) · [Inertia v3 upgrade guide](https://inertiajs.com/docs/v3/getting-started/upgrade-guide) · [Inertia scroll management](https://inertiajs.com/docs/v3/advanced/scroll-management)
- [Laravel 14 (provisional)](https://laravel-news.com/laravel-14) · [Pest](https://pestphp.com/docs/installation) · [Larastan](https://packagist.org/packages/larastan/larastan) · [stancl/tenancy](https://packagist.org/packages/stancl/tenancy) · [spatie/laravel-multitenancy](https://packagist.org/packages/spatie/laravel-multitenancy) · [laravel/wayfinder](https://packagist.org/packages/laravel/wayfinder) · [laravel/passkeys](https://packagist.org/packages/laravel/passkeys) · [spatie/laravel-pdf](https://packagist.org/packages/spatie/laravel-pdf)

**Interoperability and identity standards**
- [1EdTech LTI deprecation schedule](https://www.1edtech.org/lti-security-announcement-and-deprecation-schedule) · [LTI Advantage certification guide](https://www.imsglobal.org/spec/lti/v1p3/cert/) · [QTI versions](https://www.1edtech.org/standards/qti/versions) · [Common Cartridge](https://www.1edtech.org/standards/cc) · [OneRoster 1.2](https://www.imsglobal.org/spec/oneroster/v1p2)
- [ADL SCORM](https://adlnet.gov/past-projects/scorm) · [xAPI as IEEE standard](https://adlnet.gov/news/2023/11/22/xAPI-Officially-Becomes-a-Published-IEEE-Standard) · [cmi5 specification](https://github.com/AICC/CMI-5_Spec_Current/blob/quartz/cmi5_spec.md)
- [Open Badges 3.0 specification](https://standards.1edtech.org/open-badges/specifications/standards/v3p0) · [Open Badges 3.0 certification guide](https://www.imsglobal.org/spec/ob/v3p0/cert/) · [W3C Verifiable Credentials 2.0](https://www.w3.org/news/2025/the-verifiable-credentials-2-0-family-of-specifications-is-now-a-w3c-recommendation) · [Bitstring Status List v1.0](https://www.w3.org/TR/vc-bitstring-status-list/) · [Europass digital credentials](https://europass.europa.eu/en/how-issue-european-digital-credentials-learning)
- [RFC 5545 iCalendar](https://www.rfc-editor.org/rfc/rfc5545) · [RFC 7644 SCIM](https://www.rfc-editor.org/rfc/rfc7644) · [RFC 9457 problem details](https://www.rfc-editor.org/rfc/rfc9457) · [RFC 8058 one-click unsubscribe](https://www.rfc-editor.org/rfc/rfc8058) · [RFC 9116 security.txt](https://www.rfc-editor.org/rfc/rfc9116)

**Security, privacy, accessibility and law**
- [OWASP ASVS](https://owasp.org/www-project-application-security-verification-standard/) · [OWASP Top 10:2025](https://owasp.org/Top10/2025/0x00_2025-Introduction/) · [NIST SP 800-63B-4](https://pages.nist.gov/800-63-4/sp800-63b.html) · [OWASP Webhook Security](https://cheatsheetseries.owasp.org/cheatsheets/Webhook_Security_Cheat_Sheet.html)
- [OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html) · [Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) · [File Upload](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) · [Logging](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)
- [GDPR](https://eur-lex.europa.eu/eli/reg/2016/679/oj) · [EU AI Act](https://eur-lex.europa.eu/eli/reg/2024/1689/oj) · [AI Act timeline after the Omnibus](https://fpf.org/blog/the-ai-act-implementation-timeline-what-changes-under-the-ai-omnibus) · [Digital Services Act](https://eur-lex.europa.eu/eli/reg/2022/2065/oj) · [US Copyright Office §512](https://www.copyright.gov/512/)
- [FERPA school-official guidance](https://studentprivacy.ed.gov/faq/who-school-official-under-ferpa) · [COPPA rule amendments](https://www.federalregister.gov/documents/2025/04/22/2025-05904/childrens-online-privacy-protection-rule) · [NYSED data privacy](https://www.nysed.gov/data-privacy-security) · [UK DUAA commencement](https://www.gov.uk/guidance/data-use-and-access-act-2025-plans-for-commencement) · [ICO Children's Code](https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/childrens-information/childrens-code-guidance-and-resources/age-appropriate-design-a-code-of-practice-for-online-services/) · [OAIC Children's Online Privacy Code](https://www.oaic.gov.au/privacy/privacy-registers/privacy-codes/childrens-online-privacy-code)
- [WCAG 2.2](https://www.w3.org/TR/WCAG22/) · [ATAG 2.0](https://www.w3.org/TR/ATAG20/) · [EN 301 549 V4.1.1 analysis](https://www.deque.com/blog/en-301-549-v4-1-1-is-final-what-changed-what-it-means-and-what-you-should-do/) · [ADA Title II web rule](https://www.ada.gov/title-ii-web-rule/)
- [Google sender guidelines](https://support.google.com/a/answer/81126) · [*Ogletree* coverage](https://www.npr.org/2022/08/25/1119337956/test-proctoring-room-scans-unconstitutional-cleveland-state-university) · [Swedish DPA facial-recognition decision](https://imy.se/en/about-us/arkiv/nyhetsarkiv/facial-recognition-in-school-renders-swedens-first-gdpr-fine)

**Learning products and practice**
- [Moodle activities](https://docs.moodle.org/en/Activities) · [grade aggregation](https://docs.moodle.org/en/Grade_aggregation) · [assignment settings](https://docs.moodle.org/en/Assignment_settings) · [quiz settings](https://docs.moodle.org/en/Quiz_settings) · [activity completion](https://docs.moodle.org/en/Activity_completion_settings) · [restrict access](https://docs.moodle.org/en/Restrict_access_settings) · [Workshop](https://docs.moodle.org/en/Workshop_activity) · [roles](https://docs.moodle.org/en/Roles_and_permissions) · [Parent role](https://docs.moodle.org/en/Parent_role) · [H5P](https://docs.moodle.org/en/H5P) · [AI placements](https://docs.moodle.org/501/en/AI_placements) · [app offline features](https://docs.moodle.org/501/en/Moodle_app_offline_features)
- [Canvas pairing codes](https://community.canvaslms.com/docs/DOC-14789) · [Google guardian summaries](https://support.google.com/edu/classroom/answer/6386354?hl=en) · [Open edX ORA](https://docs.openedx.org/en/ulmo/educators/how-tos/course_development/exercise_tools/Manage_ORA_Assignment.html) · [D2L roles](https://community.d2l.com/brightspace/kb/articles/4451-about-roles-and-permissions) · [TalentLMS features](https://www.talentlms.com/features)

**Research evidence**
- [Bastani et al., generative AI and learning](https://papers.ssrn.com/abstract=4895486) · [Kestin et al., AI tutoring RCT](https://pmc.ncbi.nlm.nih.gov/articles/PMC12179260/) · [Liang et al., detector bias](https://doi.org/10.1016/j.patter.2023.100779) · [Weber-Wulff et al., detector accuracy](https://doi.org/10.1007/s40979-023-00146-z) · [Perdomo et al., early-warning systems](https://arxiv.org/pdf/2304.06205.pdf)
- [Sailer & Homner, gamification meta-analysis](https://link.springer.com/article/10.1007/s10648-019-09498-w) · [Donoghue & Hattie, learning techniques](https://www.frontiersin.org/articles/10.3389/feduc.2021.581216/full) · [Uttl et al., student evaluations](https://tools.bard.edu/wwwmedia/files/99971464/11/Studies%20in%20Educational%20Evaluation.pdf) · [Angrist et al., low-tech remote learning](https://docs.iza.org/dp14009.pdf)

**Vocational, work-based and migration training**
- [GOV.UK off-the-job training guidance](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2) · [NCVER, reporting a final outcome](https://www.ncver.edu.au/__data/assets/pdf_file/0029/3371177/Reporting-a-final-outcome.pdf) · [ASQA certification records](https://asqa.gov.au/node/1761) · [WA assessment validation fact sheet](https://www.wa.gov.au/government/publications/fact-sheet-assessment-validation)
- [OneFile features](https://onefile.co.uk/features) · [aXcelerate Trainer Matrix](https://www.axcelerate.com.au/features/trainer-matrix) · [aXcelerate Work-Based Learning](https://www.axcelerate.com.au/work-based-learning)
- [ILO on Bangladesh's Overseas Employment Platform](https://www.ilo.org/resource/article/registration-return-strengthening-overseas-employment-governance-bangladesh) · [Kathmandu Post on pre-departure orientation controls](https://kathmandupost.com/national/2021/03/28/pre-departure-orientation-training-providers-found-not-even-conducting-training-for-migrant-workers) · [Japan Foundation JFT-Basic](https://www.jpf.go.jp/jft-basic/e/about/index.html) · [ETF tracer-study introduction](https://www.etf.europa.eu/sites/default/files/event/Introduction%20to%20tracer%20study_EN.pdf)

This document is a product and engineering requirements specification. Applicable education, employment, privacy, accessibility, consumer protection, copyright, AI and credential regulations must be confirmed for the jurisdictions and learner populations where the platform will operate.

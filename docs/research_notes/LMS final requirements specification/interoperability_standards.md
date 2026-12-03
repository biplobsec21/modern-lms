# E-learning Interoperability and Identity Standards for an LMS Requirements Specification (as of December 2026)

Reader notes:

- Baseline: the existing spec (`/Users/tuktakkaj/Herd/LMS/learning-management-platform-requirements.md`) mentions only Open Badges 3.0 (CRD-11), iCalendar feeds (SES-12), YouTube embeds (VID-01..08) and CSV import/export (IMP-01, RPT-04). It has no requirements for packaged content (SCORM/cmi5/xAPI), LTI, QTI/Common Cartridge, OneRoster, SSO/SCIM, video-conferencing integration, or a public API/webhooks. ACC-01..03 cover only password login plus MFA.
- Source marking: findings marked **[fetched]** were read from the linked page in this research session. Findings marked **[search summary]** come from a search-result summary of the linked page, not a full read. Findings marked **[background, not re-fetched]** are stable facts from published specifications that I link to but did not re-open in this session; the report writer should treat them as lower-confidence on version/date detail.
- "Suggested requirement statements" under each *Inferences* heading are my drafting proposals, not quotations from any standard. Suggested IDs (INT-xx, SSO-xx, API-xx) are placeholders.

---

## 1. SCORM 1.2 / SCORM 2004, xAPI (IEEE 9274.1.1 / xAPI 2.0), cmi5, AICC: status, what an LMS must support to import and launch packaged content, and data it must store

### Takeaway
SCORM is frozen (last release SCORM 2004 4th Edition, 2009) but still the dominant packaged-content format, so an LMS must import and run SCORM 1.2 and SCORM 2004; ADL recommends xAPI plus cmi5 for new work. xAPI 2.0 is a published IEEE standard (IEEE 9274.1.1-2023), while cmi5 is still the 2016 "Quartz" edition built on xAPI 1.0.3, with its IEEE version (P9274.3.1) still an unpublished active project as far as I could find.

### Cited Findings

**SCORM**
- ADL's SCORM page states the most recent release is SCORM 2004 4th Edition (2009); ADL "now recommends xAPI and cmi5 for new e-learning implementations, but continues to support SCORM adoption", and maintains documentation for SCORM 1.2, SCORM 2004 3rd Edition and SCORM 2004 4th Edition. **[search summary]** — [ADL SCORM (past projects)](https://adlnet.gov/past-projects/scorm)
- Passing the ADL Conformance Test Suite is the criterion for claiming SCORM conformance; the tests are self-run ("honor system") and submitting logs to ADL earns the "SCORM Adopter" label. **[search summary]** — [ADL SCORM (past projects)](https://adlnet.gov/past-projects/scorm)
- The SCORM 2004 4th Edition test suite has about 189 test packages (per Moodle's developer documentation). **[search summary]** — [Moodle dev docs: SCORM 2004 compliance test instructions](https://docs.moodle.org/dev/SCORM_2004_compliance_test_instructions)
- SCORM 2004 4th Edition run-time data model includes `cmi.completion_status` and `cmi.success_status`, and 4th Edition added shared inter-SCO storage (`adl.data`). **[search summary]** — [SCORM 2004 4th Edition Testing Requirements v1.1 (ADL PDF)](https://demo.adlnet.gov/assets/uploads/SCORM_2004_4ED_v1_1_TR_20090814.pdf); [scorm.com on 4th Edition](https://scorm.com/blog/scorm-2004-4th-edition/)
- A forum user reports that ADL does not offer independent certification for SCORM 2004 4th Edition. This is a user comment, not an ADL statement. **[search summary]** — [Articulate community thread](https://community.articulate.com/discussions/articulate-storyline/issues-logged-in-adl-1-2-7-for-sl-360-lms-package)

**xAPI**
- xAPI 2.0 is IEEE 9274.1.1-2023: approved by the IEEE board 30 March 2023, published 6 October 2023. Governance moved from ADL to the IEEE Learning Technology Standards Committee. **[search summary]** — [ADL: xAPI Officially Becomes a Published IEEE Standard](https://adlnet.gov/news/2023/11/22/xAPI-Officially-Becomes-a-Published-IEEE-Standard); [Dublin Core MSI: xAPI](https://msi.dublincore.org/standards/xapi)
- ADL updated the xAPI Adopter Registry and the public LRS Conformance Test Suite to support xAPI 2.0. **[search summary]** — [ADL xAPI conformance and certification programs](https://adlnet.gov/projects/xapi-conformance-and-certification-programs)
- Conflict on compatibility: a 2026 vendor buyer's guide calls xAPI 2.0 "a breaking change, not a drop-in upgrade" from 1.0.3, while ADL's 2021 technical review reported no technical impact to LRS or client implementers for the changes it reviewed. **[search summary]** — [LearnSignal buyer's guide (vendor)](https://www.learnsignal.com/blog/scorm-xapi-cmi5-elearning-standards-buyers-guide/); contradicted in part by [ADL: IEEE to Standardize xAPI v2.0](https://adlnet.gov/news/2021/10/20/IEEE-to-Standardize-xAPI-v2.0-as-an-International-Standard)

**cmi5** (all **[fetched]** from the specification unless noted) — [cmi5 specification, Quartz branch](https://github.com/AICC/CMI-5_Spec_Current/blob/quartz/cmi5_spec.md)
- Current version is "Quartz – 1st Edition (June 1, 2016)" and it is defined against xAPI 1.0.3.
- Import: the LMS must import a course structure as standalone `cmi5.xml`, a 32-bit ZIP, or a 64-bit ZIP; a ZIP must have `cmi5.xml` at its root; the LMS must handle structures with more than 1,000 Assignable Units (AUs). Authoring/export of course structures is recommended, not required.
- Launch: the LMS builds a launch URL with URL-encoded `endpoint`, `fetch`, `actor`, `registration` and `activityId` parameters. `actor` must be an Agent without sensitive PII; `activityId` must be stable across launches within a registration.
- Authentication: the AU obtains its token by HTTP POST to the one-time-use `fetch` URL (GET not allowed); the response is JSON with an `auth-token`; the token is limited to the session; repeat calls return error codes 1 (already used/expired), 2 (security) or 3 (application).
- State the LMS must write before launch: an `LMS.LaunchData` State API document keyed to activity/agent/registration containing `contextTemplate` (with session ID and publisher ID), `launchMode` (Normal/Browse/Review), `moveOn`, `entitlementKey`, and where applicable `launchParameters`, `masteryScore` (decimal 0–1, up to 4 places) and `returnURL`.
- Agent Profile: a `cmi5LearnerPreferences` document with `languagePreference` and `audioPreference`.
- Statements the LMS itself must issue: `launched` (one per AU session, before launch), `satisfied` (when moveOn criteria are met for a block/course), `abandoned` (when a new launch occurs while a session is still open; must include duration), `waived` (requires a reason extension).
- `moveOn` values: Passed, Completed, CompletedAndPassed, CompletedOrPassed, NotApplicable.
- Governance: the LMS must not grant the AU permission to void statements; should reject non-conforming statements, or void those it could not reject; after `terminated` it must reject further statements for that session after an implementation-defined wait.
- IEEE status: P9274.3.1 ("Standard for Packaging, Launch, and Run-time of xAPI in Session-based Learning") is listed as an Active PAR, approved 2023-02-15. I found no publication announcement. **[search summary]** — [IEEE SA P9274.3.1](https://standards.ieee.org/ieee/9274.3.1/11183/)
- A US DoD document described cmi5 as an IEEE draft expected to become an IEEE Open Standard in 2025; a 2026 vendor guide says cmi5 is still Quartz 1st Edition (June 2016) and references an xAPI version (1.0.3) that a strictly xAPI 2.0-only store would not accept. **[search summary]** — [ADL DoDI FY24 report (PDF)](https://adlnet.gov/assets/uploads/DODI-FY24FR.pdf); [LearnSignal buyer's guide (vendor)](https://www.learnsignal.com/blog/scorm-xapi-cmi5-elearning-standards-buyers-guide/)

**PHP / Laravel implementations**
- `phil/elearning-packages` (Packagist) parses SCORM 1.2, SCORM 2004 and cmi5 packages in plain PHP; it requires PHP 8.5+ (note: project is constrained to PHP 8.4). **[search summary]** — [Packagist: phil/elearning-packages](https://packagist.org/packages/phil/elearning-packages)
- `trax3/core` is a Laravel package from the TRAX LRS project implementing core xAPI services (copyright notice 2022–2026). **[search summary]** — [Packagist: trax3/core](https://root.packagist.org/packages/trax3/core)
- `escolalms/lrs` exists on Packagist as a Laravel LRS package; I did not inspect its conformance or maintenance. **[search summary]** — [Packagist: escolalms/lrs](https://packagist.org/packages/escolalms/lrs)
- The generic `php-xapi` client's latest release is more than six years old. **[search summary]** — [ecosyste.ms Packagist xAPI keyword listing](https://packages.ecosyste.ms/registries/packagist.org/keywords/xAPI)

### Inferences
- Role definitions the spec should state explicitly: for SCORM the platform is the **LMS / Run-Time Environment** (hosts the JavaScript API object, persists the CMI data model, and for SCORM 2004 runs sequencing and navigation). For xAPI it is an **LRS** (stores and serves statements, State, Activity Profile and Agent Profile documents). For cmi5 it is the **cmi5 LMS**, which necessarily includes an LRS.
- Because cmi5 Quartz mandates xAPI 1.0.3 and xAPI 2.0 is the current IEEE standard, the embedded LRS should accept both `X-Experience-API-Version: 1.0.x` and `2.0.x` rather than choosing one. This is the practical way to reconcile the conflict noted above.
- No turnkey, maintained Laravel SCORM runtime was found; the SCORM player (manifest parser, JS API adapter, CMI persistence, SCORM 2004 sequencing engine) is likely to be custom work or a commercial engine (e.g. Rustici), with SCORM 2004 sequencing being the most expensive part. The spec should allow a "SCORM 2004 without full sequencing" tier to be explicitly declared if full conformance is not targeted.
- Packaged content is third-party HTML/JavaScript. It should be served from an isolated origin (separate domain or sandboxed iframe) so it cannot reach the LMS session; SCORM's same-origin JS API discovery makes this an architectural decision (cross-origin `postMessage` bridge or a per-tenant content origin). This connects to existing RES-07/RES-09.
- Suggested requirement statements:
  - INT-SCORM-01: The system shall import SCORM 1.2 and SCORM 2004 (2nd, 3rd, 4th Edition) content packages (ZIP with `imsmanifest.xml` at root), validate the manifest, reject path-traversal and oversize archives, and report import errors per package.
  - INT-SCORM-02: The system shall provide the SCORM 1.2 `API` and SCORM 2004 `API_1484_11` run-time objects and persist the full CMI data model per learner, per SCO, per attempt (including status, score raw/min/max/scaled, session and total time, suspend data, location, interactions, objectives, learner preferences).
  - INT-SCORM-03: For multi-SCO SCORM 2004 packages the system shall implement Sequencing and Navigation, or shall clearly declare unsupported sequencing features at import.
  - INT-SCORM-04: SCORM completion/success/score shall map to lesson completion and gradebook via explicit, documented rules (ties to CRS-13, PRG-04).
  - INT-SCORM-05: The system should pass the ADL SCORM Conformance Test Suite for each claimed edition and retain test logs.
  - INT-XAPI-01: The system shall expose a tenant-scoped LRS conforming to IEEE 9274.1.1-2023 (xAPI 2.0) and accepting xAPI 1.0.3 clients: Statements, State, Activity Profile, Agent Profile, About resources; statement immutability and voiding; per-credential scopes.
  - INT-XAPI-02: The LRS should be verified with the ADL LRS Conformance Test Suite.
  - INT-XAPI-03: The system shall be able to forward statements to an external tenant-configured LRS with retry and delivery logging.
  - INT-CMI5-01: The system shall import cmi5 course structures (`cmi5.xml`, ZIP32, ZIP64), launch AUs with the five launch parameters, implement the one-time fetch-token exchange, write `LMS.LaunchData` and `cmi5LearnerPreferences`, issue `launched`/`satisfied`/`abandoned`/`waived` statements, and evaluate `moveOn`.
  - INT-CMI5-02: Launch `actor` shall use a pseudonymous account identifier, not email.
  - Data to store: package and manifest (versioned, tied to course version per CRS-09), SCO/AU tree, registrations (one per enrollment), attempts, sessions, CMI data or xAPI statements (immutable), State/profile documents, launch tokens (hashed, single-use, short TTL).

### Gaps
- **AICC (HACP / CMI001):** I did not retrieve a primary source in this session. From background knowledge only: AICC dissolved in 2014 and transferred its work (including cmi5) to ADL, and AICC HACP is a legacy format still found in older corporate content libraries. This should be verified before being stated in the spec; my drafting suggestion is to list AICC HACP as optional/legacy import only.
- The ADL live SCORM page timed out on direct fetch; SCORM status above rests on a search summary of that page. Whether ADL currently runs any formal SCORM certification (as opposed to the self-test "Adopter" route) is unconfirmed.
- Could not confirm whether IEEE P9274.3.1 (cmi5) was published in 2025–2026; no announcement found. Check IEEE Xplore/IEEE SA before finalising.
- Exact LRS conformance requirements of xAPI 2.0 versus 1.0.3 (what changed) were not read from the IEEE text, which is paywalled/packaged separately.
- Maintenance status, licences and conformance of the PHP packages listed were not verified.

---

## 2. LTI 1.3 and LTI Advantage (Deep Linking 2.0, NRPS, AGS), plus LTI 1.1 deprecation: what acting as a Platform (and optionally Tool) requires

### Takeaway
LTI 1.3 with LTI Advantage is the only current, certifiable LTI line; LTI 1.0–2.0 were deprecated by 1EdTech with certification validity ending 30 June 2022, and major vendors are switching LTI 1.1 off in 2027. A certified Platform must implement LTI 1.3 Core and all three Advantage services ("LTI Advantage Complete" is the only platform option), using OIDC third-party-initiated login, RS256-signed JWTs, a published JWKS and an OAuth 2.0 token endpoint.

### Cited Findings

**Deprecation** **[fetched]** — [1EdTech LTI security announcement and deprecation schedule](https://www.1edtech.org/lti-security-announcement-and-deprecation-schedule)
- LTI 1.0, 1.1, 1.1.1, 1.2 and 2.0 are marked Deprecated; last new certification 31 Dec 2019 (30 Jun 2020 for the "updated security" variants 1.0.1 and 1.1.2), last recertification 30 Jun 2021, valid through 30 Jun 2022 (1.1.1: 31 Dec 2020).
- LTI 1.3 ("LTI Advantage Core") is "Recommended", certification ongoing.
- Deprecated related services: Deep Linking 1.0 (Content-Item), Names and Role Provisioning Service 1.0 (Memberships), Basic Outcomes 1.0.
- The page states that support for LTI 1.0 through 2.0 ends 30 June 2022.
- Conflict: 1EdTech's LTI Advantage FAQ still says conformance certification continues to be issued for LTI 1.0/1.1 while strongly recommending 1.3; the FAQ appears to be older than the schedule. **[search summary]** — [1EdTech LTI Advantage FAQ](https://www.imsglobal.org/lti-advantage-faq)
- The underlying reason is deprecation of OAuth 1.0a message signing (security bulletin, June 2020); LTI 1.3 and the 1EdTech Security Framework are not backward compatible. **[search summary]** — [1EdTech OAuth 1.0a deprecation notice](https://www.1edtech.org/standards/lti/deprecation-notice-oauth-10a)
- Market signal: Blackboard announced all LTI 1.0/1.1 tools are turned off as of 30 September 2027; Oxford Learning Link plans to stop LTI 1.1 in summer 2027. **[search summary]** — [Blackboard: Retirement of LTI 1.1 support](https://community.blackboard.com/home/blogs/retirement-of-lti-11-support-in-blackboard-lms-2026-08-27); [OUP Learning Link](https://support.learninglink.oup.com/instructor-support/is-support-for-lti-legacy-course-packages-going-away/)

**Platform certification requirements** **[fetched]** — [LTI Advantage Conformance Certification Guide 1.3, document version 3 (rev. 23 Jan 2024)](https://www.imsglobal.org/spec/lti/v1p3/cert/)
- Platforms must complete LTI 1.3 Core and all three services (Deep Linking, NRPS, AGS); "LTI Advantage Complete" is the only option for platforms. Certification testing requires 1EdTech membership.
- Security: support RS256 for signing and verifying JWTs; symmetric cryptosystems are not allowed; all endpoints over TLS.
- Setup the platform must provide: a JWKS well-known URL for its public keys; an OAuth 2.0 access-token URL for service calls; a unique `client_id` per tool registration (not a generic one); OIDC flow for every launch, using the tool's OIDC login-initiation endpoint and validating registered redirect URIs.
- Core launch tests cover four payloads: student and instructor, each with and without PII. Checks: JWT format, valid `iat`/`exp`, RS256 header, `kid` matching the JWKS, all required claims, LTI version claim `1.3.0`, correct roles, and no PII in the PII-free payloads.
- Deep Linking: platform runs OIDC to the tool's deep-link URL and must accept the `DeepLinkingResponse` and create the resulting LTI link.
- NRPS: an instructor launch carries the NRPS claim; the tool obtains a bearer token and calls the memberships endpoint.
- AGS: launch carries the AGS claim with the line-items URL; the tool creates/reads line items, posts scores and reads results across two contexts; the platform must show the gradebook received them.
- Tools: "LTI Advantage Certified" = Core plus one or two services; "LTI Advantage Complete" = Core plus all three. Tools must reject malformed launches (bad/missing `kid`, wrong version, missing `message_type`, role, `deployment_id`, `resource_link_id`, `sub`, bad timestamps), expose an OIDC initiation endpoint and registered redirect URIs, and publish keys via JWKS (PEM option is slated for removal).
- Each certified product must recertify annually. **[search summary]** — [1EdTech LTI Advantage FAQ](https://www.imsglobal.org/lti-advantage-faq)

**Specification details** **[background, not re-fetched]**
- Message types are `LtiResourceLinkRequest` and `LtiDeepLinkingRequest`/`LtiDeepLinkingResponse`; launches are OIDC `id_token`s delivered by form POST, with `iss`, `aud` (client_id), `sub`, `nonce`, `deployment_id`, `target_link_uri`, context, resource link, roles and optional custom claims. — [LTI Core 1.3](https://www.imsglobal.org/spec/lti/v1p3); [1EdTech Security Framework 1.0](https://www.imsglobal.org/spec/security/v1p0/)
- Service access tokens are obtained by the tool with the OAuth 2.0 client-credentials grant using a signed JWT client assertion (RFC 7523 style). — [1EdTech Security Framework 1.0](https://www.imsglobal.org/spec/security/v1p0/)
- AGS 2.0 scopes: `https://purl.imsglobal.org/spec/lti-ags/scope/lineitem`, `.../lineitem.readonly`, `.../result.readonly`, `.../score`. — [LTI AGS 2.0](https://www.imsglobal.org/spec/lti-ags/v2p0)
- NRPS 2.0 scope: `https://purl.imsglobal.org/spec/lti-nrps/scope/contextmembership.readonly`. — [LTI NRPS 2.0](https://www.imsglobal.org/spec/lti-nrps/v2p0)
- Deep Linking 2.0 content item types include `ltiResourceLink`, `link`, `file`, `html`, `image`; an `ltiResourceLink` item can carry a line-item definition. — [LTI Deep Linking 2.0](https://www.imsglobal.org/spec/lti-dl/v2p0)

**Related specs**
- LTI Core latest Final is 1.3.0; a v1.3.1 is in development (Draft). **[search summary]** — [1EdTech LTI Core spec](https://standards.1edtech.org/lti/specifications/core/lti-spec)
- LTI Dynamic Registration 1.0 automates exchange of registration data between platform and tool (based on OpenID Connect registration); the pages found label it "Candidate Final"/"Public Candidate Final". Canvas supports it for all LTI tools. **[search summary]** — [LTI Dynamic Registration 1.0](https://imsglobal.org/spec/lti-dr/v1p0); [Canvas product blog](https://community.canvaslms.com/t5/The-Product-Blog/Installing-LTI-1-3-Tools-is-Easier-than-Ever-with-Dynamic/bc-p/599386)

**PHP libraries**
- `oat-sa/lib-lti1p3-core` (TAO): LTI 1.3 framework usable as platform and/or tool; requires PHP >= 8.0 with `json` and `openssl`; companion packages `lib-lti1p3-deep-linking`, `lib-lti1p3-ags`, `lib-lti1p3-nrps`, `lib-lti1p3-basic-outcome`, `lib-lti1p3-proctoring`, `lib-lti1p3-submission-review`. **[search summary]** — [Packagist: oat-sa/lib-lti1p3-core](https://packagist.org/packages/oat-sa/lib-lti1p3-core)
- `packbackbooks/lti-1p3-tool`: tool-side only ("building IMS-certified LTI 1.3 tool providers in PHP"), PHP ^8.1, actively maintained by Packback, about 326k installs, has a Laravel implementation guide. **[search summary]** — [Packagist: packbackbooks/lti-1p3-tool](https://packagist.org/packages/packbackbooks/lti-1p3-tool)

### Inferences
- For this product the **Platform** role is the primary one (the LMS launches external tools such as publisher content, proctoring, labs, plagiarism checkers). The **Tool** role (the LMS's courses launched from another LMS such as Canvas/Moodle) is a separate, optional capability and should be a distinct requirement group so it can be scheduled independently.
- `oat-sa/lib-lti1p3-*` is the only PHP option found that covers the Platform role; `packbackbooks/lti-1p3-tool` is suitable only if the Tool role is built.
- Multi-tenancy mapping: each tenant should be its own LTI issuer/deployment namespace (per-tenant `deployment_id`, per-registration `client_id`), with platform signing keys managed centrally but rotated via JWKS `kid`.
- LTI 1.1 should not be implemented at all in a new 2026–2027 product; state this explicitly as an exclusion to prevent scope creep.
- Suggested requirement statements:
  - INT-LTI-01: The system shall act as an LTI 1.3 Platform conforming to LTI Advantage Complete (Core 1.3, Deep Linking 2.0, NRPS 2.0, AGS 2.0).
  - INT-LTI-02: Tenant administrators shall register tools manually (issuer/client_id, login-initiation URL, redirect URIs, JWKS URL or key, deployment_id) and, where supported, via LTI Dynamic Registration.
  - INT-LTI-03: Launches shall use OIDC third-party-initiated login with `state` and single-use `nonce`, RS256-signed `id_token`s, exact-match redirect URI validation, and short expiry.
  - INT-LTI-04: The platform shall publish a JWKS endpoint, support signing-key rotation with overlapping `kid`s, and store private keys in a managed secret store.
  - INT-LTI-05: The platform shall expose an OAuth 2.0 token endpoint accepting client-credentials grants with signed JWT client assertions, issue short-lived scope-limited access tokens, and detect assertion replay (`jti`).
  - INT-LTI-06: Per tool (and overridable per placement), administrators shall control which PII is released (name, email, roles, none); the default shall be minimal, and the PII-free launch shall be testable.
  - INT-LTI-07: AGS scores posted by tools shall flow into the gradebook as audited grade events (ties to ASM-21), limited to line items the tool owns or is bound to.
  - INT-LTI-08: NRPS shall return only members of the launched context whose data the tool is permitted to see.
  - INT-LTI-09: Tools shall be launchable in an iframe or a new window; third-party-cookie limitations shall be handled per the 1EdTech guidance.
  - INT-LTI-10 (optional Tool role): The system may act as an LTI 1.3 Tool, validating all launch claims, supporting Deep Linking for content selection and AGS grade return.
  - INT-LTI-11: LTI 1.0/1.1/1.2/2.0 (OAuth 1.0a) shall not be supported.
  - INT-LTI-12: The product should obtain 1EdTech LTI Advantage Complete platform certification and recertify annually (requires 1EdTech membership).
- Data to store: tool registrations, deployments, placements, resource links (with custom parameters), line items, tool-to-user launch audit log, nonce/`jti` replay cache, per-tenant privacy settings.

### Gaps
- Dynamic Registration 1.0: could not confirm whether it has moved from Candidate Final to Final.
- Did not find primary-source status for newer LTI Advantage extensions (Platform Notification Service, Asset Processor, Proctoring Services, Submission Review, Course Groups, LTI 1.3.1 draft content). These exist in 1EdTech's roadmap from background knowledge but were not verified; treat as optional/future.
- Third-party cookie / "LTI OIDC Login with LTI Client Side postMessages" guidance was not retrieved; INT-LTI-09 needs the current 1EdTech document cited.
- Current 1EdTech membership fee levels for certification were not researched.

---

## 3. QTI 3.0 / QTI 2.x and Common Cartridge / Thin CC: question and course import-export

### Takeaway
QTI 3.0 (Final, 1 May 2022) is the current assessment-interchange standard and Common Cartridge 1.4 / Thin CC 1.4 the current course-package standard; real-world files from other LMSs are mostly older (QTI 1.2 inside Common Cartridge, QTI 2.1/2.2 from item banks), so import must be broader than export.

### Cited Findings
- "The latest version QTI 3.0 was released in May 2022"; the QTI 3.0 Overview is a Final Release dated 1 May 2022. **[search summary]** — [1EdTech QTI versions](https://www.1edtech.org/standards/qti/versions); [QTI 3.0 Overview](https://www.imsglobal.org/node/199086)
- QTI 3 has its own conformance and certification document and a best-practices/implementation guide. **[search summary]** — [QTI v3 Conformance and Certification](https://www.imsglobal.org/node/199101); [QTI v3 Best Practices and Implementation Guide](https://www.imsglobal.org/node/196951)
- Common Cartridge 1.4 "has reached Candidate Final status and is ready to implement"; the CC 1.4 Implementation Guide is labelled Candidate Final, dated 15 September 2021 (document version 1.1); 1.4 allows the full LOM metadata set. 1EdTech's roadmap page says it promotes CC 1.4 adoption and certification. **[search summary]** — [1EdTech Common Cartridge](https://www.1edtech.org/standards/cc); [CC 1.4 Implementation Guide](https://www.imsglobal.org/node/167531); [1EdTech roadmap](https://www.1edtech.org/standards/roadmap)
- A Thin Common Cartridge profile exists for CC 1.2 and 1.3 (implementation guide v1.0); Thin CC carries only web links, LTI links and metadata rather than embedded content. **[search summary for existence; content description is background]** — [Thin CC Profile Implementation Guide](https://www.imsglobal.org/cc/CCv1p0thin/ims_thinCC_impl-v1p0.html)

### Inferences
- The existing question types in ASM-07 (single choice, multiple select, true/false, short text, essay, matching, ordering, fill-in-the-blank, file submission) map onto standard QTI interactions (choice, text entry, extended text, match, order, inline choice, upload); the spec can require lossless round-trip for these and "import with warning" for unsupported interactions.
- QTI is an interchange format here, not the internal model; the spec should say so, and require that imported items become native question-bank items (ASM-06) with source provenance kept.
- Common Cartridge is the practical migration path from Canvas/Moodle/Blackboard/D2L (relevant to owner decision 14, "data import sources and legacy migration"). Thin CC pairs naturally with the LTI Platform role, since a Thin CC is essentially a list of LTI links.
- Suggested requirement statements:
  - INT-QTI-01: The system shall import QTI 3.0 and QTI 2.1/2.2 item and test packages (IMS content package ZIP) into question banks, with a preview/validation report listing unsupported interactions per item (aligns with IMP-02).
  - INT-QTI-02: The system shall export question banks and assessments as QTI 3.0 packages for the supported question types.
  - INT-QTI-03: The system should import QTI 1.2 assessments as found inside Common Cartridge packages.
  - INT-CC-01: The system shall import Common Cartridge 1.1–1.4 packages (`.imscc`), mapping modules/folders to modules, web content and files to lessons/resources, web links to link lessons, discussion topics and assignments to native equivalents, QTI assessments to quizzes, and LTI links to LTI resource links.
  - INT-CC-02: The system shall import Thin Common Cartridge packages and should export courses as Common Cartridge 1.3/1.4.
  - INT-CC-03: Imports shall run as background jobs with file scanning, archive-bomb and path-traversal protection, and a per-item result log (ties to RES-09, IMP-02..04).
  - INT-CC-04: Imported HTML shall be sanitised before rendering.

### Gaps
- Could not confirm whether Common Cartridge 1.4 has progressed from Candidate Final to Final; the most recent page found still says Candidate Final.
- QTI 3.0 certification levels (e.g. entry/core/advanced profiles for delivery, authoring, item bank) were not read; the conformance document is linked but its contents were not extracted.
- No PHP library for QTI or Common Cartridge was researched in this session. From background knowledge only, `oat-sa/qti-sdk` (TAO) is a PHP QTI 2.x library; its QTI 3.0 support and maintenance status are unverified.
- Which QTI/CC versions each major LMS currently exports was not verified against vendor documentation.

---

## 4. OneRoster 1.2 and Ed-Fi: roster/grade sync with student information systems

### Takeaway
OneRoster 1.2 (published September 2022) is the current rostering standard, split into Rostering, Resources, Gradebook (plus Assessment Results) services with mandatory OAuth 2.0 client-credentials bearer tokens; an LMS is normally the roster *consumer* and gradebook *provider/pusher*. Ed-Fi is a US K-12 data standard whose own platform now ships a OneRoster 1.2 service, so implementing OneRoster covers most Ed-Fi rostering needs.

### Cited Findings
- 1EdTech published OneRoster 1.2 in September 2022 (rostering information model dated 19 September 2022); the service was split into three core services, with "Assessment Results" added as a further service. **[search summary]** — [OneRoster 1.2](https://www.imsglobal.org/spec/oneroster/v1p2); [1EdTech blog: rostering, resources and gradebook standards](https://www.1edtech.org/blog/rostering-resources-and-gradebook-standards)
- "Use of OAuth 1.0a message signing has been removed. The use of OAuth 2.0 Bearer Tokens (Client Credentials Grant) is REQUIRED." **[search summary]** — [OneRoster 1.2](https://www.imsglobal.org/spec/oneroster/v1p2)
- Certification: at least one of Rostering, Resources, Gradebook, Assessment Results must be supported; for CSV certification, bulk rostering exchange is mandatory while bulk resources and bulk gradebook are optional. A separate Conformance and Certification Guide defines the tests. **[search summary]** — [OneRoster 1.2 Conformance and Certification Guide](https://standards.1edtech.org/oneroster/specifications/standards/v1p2/cert)
- A 1EdTech gap analysis characterises OneRoster as primarily read-oriented (SIS as provider, LMS as consumer) with limited grade pass-back. **[search summary]** — [1EdTech gap analysis draft (PDF)](https://www.1edtech.org/sites/default/files/media/docs/2025/Gap%20Analysis_Draft%20Phase%201.1.pdf)
- Ed-Fi: the Spring 2026 release shipped Data Standard v6.1 with ODS/API v7.3.2 and an Ed-Fi OneRoster Service; ODS/API v7.3.2 continues to support Data Standard v5.2 and v4.0. **[search summary]** — [Ed-Fi docs blog](https://docs.ed-fi.org/blog); [Ed-Fi API: what's new](https://docs.ed-fi.org/reference/ed-fi-api/whats-new/whats-new-in-this-release)
- The Ed-Fi OneRoster service implements the 1EdTech OneRoster v1.2 API, is certified for OneRoster 1.2 Rostering Core, and serves core roster data (users, classes, enrollments, schools, sections). **[search summary]** — [Ed-Fi OneRoster conformance](https://docs.ed-fi.org/reference/oneroster/conformance); [1EdTech webinar deck: OneRoster in Ed-Fi ODS/API (PDF)](https://www.1edtech.org/sites/default/files/media/docs/2026/WBR_OneRoster%20in%20Ed-Fi%20ODSAPI.pdf)
- Ed-Fi is deprecating its Enrollment API composite in favour of OneRoster. **[search summary]** — [Ed-Fi Enrollment API deprecation notice](https://docs.ed-fi.org/reference/roadmap/notifications/enrollment-api-deprecation)

### Inferences
- OneRoster entities map closely to the existing domain model: `orgs` to organizations/branches, `academicSessions` to training periods (ORG-03), `courses`/`classes` to courses/batches, `users` and `enrollments` to memberships and batch enrollments, `lineItems`/`results` to assessments/grades.
- The spec currently has only CSV roster import (IMP-01). OneRoster 1.2 CSV is a direct, standards-based upgrade of that requirement; the REST consumer adds scheduled sync.
- Sync semantics the spec must define, because OneRoster leaves them to implementers: source-of-truth per field, `sourcedId` as an immutable external key per tenant, handling of `status = tobedeleted` (deactivate, never hard-delete learning records; consistent with ACC-07 and business rule 4), delta sync via `dateLastModified`, and conflict/duplicate matching rules.
- Ed-Fi is relevant only if US K-12 districts/states are a target market; the product scope ("general education and vocational training", jurisdiction undecided per owner decision 8) suggests making Ed-Fi optional and satisfying it through the OneRoster path.
- Suggested requirement statements:
  - INT-OR-01: The system shall import OneRoster 1.2 CSV bulk rostering files (and should accept OneRoster 1.1 CSV) with validation, preview and row-level error reporting.
  - INT-OR-02: The system shall act as a OneRoster 1.2 Rostering REST consumer per tenant, with OAuth 2.0 client-credentials, scheduled and on-demand sync, delta sync, and a sync log.
  - INT-OR-03: The system should act as a OneRoster 1.2 Gradebook consumer/provider so final results and line items can be pushed to or pulled by the SIS; grade pass-back shall be opt-in per course and audited.
  - INT-OR-04: The system should expose a OneRoster 1.2 Rostering provider API so third-party tools can read rosters, restricted by scope.
  - INT-OR-05: Each synced record shall retain its external `sourcedId` and source system; SIS-initiated removals shall suspend or withdraw rather than delete.
  - INT-OR-06: SIS credentials shall be stored encrypted per tenant and never exposed to the browser (existing section 13 rule).
  - INT-EDFI-01 (optional, market-dependent): The system may integrate with Ed-Fi ODS/API (Data Standard v5.2/v6.1) for rostering via the Ed-Fi OneRoster service.

### Gaps
- Whether OneRoster 1.2 gradebook push from LMS to SIS is widely supported by SIS vendors was not established beyond the gap-analysis remark.
- How Ed-Fi receives assignment/grade data from an LMS (native Ed-Fi API resources versus OneRoster Gradebook) was not found.
- Results mentioned ODS/API 8.x / "Data Management Service"; its release status was not verified.
- OneRoster scope names and the exact endpoint list per certification profile were not extracted from the specification.
- No PHP/Laravel OneRoster library was researched; none surfaced incidentally.

---

## 5. Open Badges 3.0, CLR 2.0, W3C Verifiable Credentials 2.0, Europass/EDCI: what is required to issue portable verifiable credentials

### Takeaway
Open Badges 3.0 and CLR 2.0 are profiles of the W3C Verifiable Credentials Data Model 2.0, which became a W3C Recommendation family on 15 May 2025 together with Data Integrity, the JOSE/COSE securing spec and Bitstring Status List 1.0. To issue portable credentials the LMS must sign each credential with an issuer key (EdDSA or ECDSA Data Integrity proof, or a JWT), publish the verification key, and publish a signed status list for revocation; Europass EDC is a separate ecosystem requiring an eIDAS advanced or qualified electronic seal.

### Cited Findings

**W3C**
- The Verifiable Credentials 2.0 family became W3C Recommendations on 15 May 2025 (seven Recommendations), including the Data Model 2.0, Data Integrity, and "Securing Verifiable Credentials using JOSE and COSE" (JOSE, SD-JWT, COSE). **[search summary]** — [W3C news, 15 May 2025](https://www.w3.org/news/2025/the-verifiable-credentials-2-0-family-of-specifications-is-now-a-w3c-recommendation)
- Bitstring Status List v1.0 is a W3C Recommendation dated 15 May 2025. **[fetched]** — [W3C Bitstring Status List v1.0](https://www.w3.org/TR/vc-bitstring-status-list/)
- `BitstringStatusListEntry` (in the credential's `credentialStatus`) has `type`, `statusPurpose`, `statusListIndex` (base-10 string) and `statusListCredential` (URL), with optional `id`, `statusSize`, `statusMessage`, `statusReference`. **[fetched]** — [same](https://www.w3.org/TR/vc-bitstring-status-list/)
- `statusPurpose` values: `revocation` (irreversible), `suspension` (reversible), `refresh`, `message`. **[fetched]** — [same](https://www.w3.org/TR/vc-bitstring-status-list/)
- The status list is itself a signed credential of type `BitstringStatusListCredential` whose `encodedList` is the GZIP-compressed bitstring, multibase base64url (no padding); the uncompressed list must be at least 16 KB = 131,072 entries; verifiers must verify the list's proof. **[fetched]** — [same](https://www.w3.org/TR/vc-bitstring-status-list/)
- Privacy guidance: issuers should allocate `statusListIndex` randomly, publish lists in a cacheable way that does not reveal who retrieves them (e.g. CDN), and align `Cache-Control` with the list's `ttl`. **[fetched]** — [same](https://www.w3.org/TR/vc-bitstring-status-list/)
- A Verifiable Credentials Data Model v2.1 Working Draft appears in W3C's TR space (2026). Status beyond "working draft" not verified. **[search summary]** — [W3C VC Data Model 2.1](https://www.w3.org/TR/vc-data-model-2.1/)

**Open Badges 3.0 certification** **[fetched]** — [Open Badges 3.0 Conformance and Certification Guide, document version 1.5, issued 15 June 2026](https://www.imsglobal.org/spec/ob/v3p0/cert/)
- Three certification roles: Issuer, Displayer, Host. Applicants must be 1EdTech Digital Credentials and Badges Alliance, Affiliate or Contributing Members and pass the 1EdTech conformance test suite.
- Issuer: must issue a valid OB 3.0 badge to `conformance@imsglobal.org` that passes JSON-LD validation (safe mode) and OB 3.0 verification, and provide a video of recipient retrieval. If using Data Integrity (linked data) proofs, the suites tested are EdDSA `eddsa-rdfc-2022` and ECDSA `ecdsa-sd-2023`.
- Issuer API ("Service Consumer Write"): discover the host via `GET /ims/ob/v3p0/discovery`, use OAuth 2.0 registration/authorize/token endpoints from the discovery document, and push with `POST /ims/ob/v3p0/credentials` (upsertCredential); `PUT /ims/ob/v3p0/profile` is optional.
- Displayer: must let viewers trigger verification and see results; display name, description, issuer name, issue date, image (for baked badges) and status. Revoked = a `credentialStatus` entry of type `BitstringStatusListEntry` with `statusPurpose` `revocation`; expired = now after `validUntil`. Must verify both `eddsa-rdfc-2022` and `ecdsa-sd-2023`, and both OB 3.0 and VC 2.0-shaped test badges.
- Host: must import all Open Badges formats without metadata loss on export, and implement `GET /ims/ob/v3p0/credentials`, `GET /ims/ob/v3p0/profile`, `POST /ims/ob/v3p0/credentials`, with OAuth scopes and pagination; token refresh/revocation optional.
- The 1EdTech Open Badges 3.0 / CLR 2.0 Implementation Guide (v2.0, dated 7 April 2025) covers both specs; each `OpenBadgeCredential` is digitally signed by the issuer as a Verifiable Credential; listed use cases include revocation of an issued credential. **[search summary]** — [OB 3.0 / CLR 2.0 Implementation Guide](https://www.imsglobal.org/node/208021)

**Europass / European Digital Credentials for Learning (EDC)**
- EDC issuers need an advanced or qualified electronic seal (eIDAS) from a Trust Service Provider, or another organisation can seal on their behalf; only sealed credentials pass the EDC seal verification check; the issuer tool inserts institutional data (name, country, legal identifier) taken from the seal. **[search summary]** — [Europass: How to issue European Digital Credentials for Learning](https://europass.europa.eu/en/how-issue-european-digital-credentials-learning)
- The European Learning Model v3 was launched in April 2023; minor 2025 updates brought it to ELM v3.3. **[search summary]** — [Europass: latest developments in the European Learning Model](https://europass.europa.eu/en/news/latest-developments-european-learning-model)
- A change in the ETSI signature standard implemented on 15 July 2025 (JAdES `iat` signed attribute, Trusted List v6; fixed in DSS 6.3) affected validation of EDCs issued after that date. **[search summary]** — [EC Futurium: Important update on EDC validation](https://futurium.ec.europa.eu/lt/node/17957)

### Inferences
- The existing CRD-11 treats Open Badges 3.0 as "a standards-based extension" without stating what must be built. To be real it needs requirements for: issuer profile and identifier, key management, proof format, status list, recipient identifier, delivery, and verification.
- The existing CRD-05/CRD-07/CRD-08 (public verification page, revocation remaining visible) are compatible with the VC model but are a *hosted* verification path; VC verification must also work *without* calling the LMS page, by checking the signature and the status list. Both should be required and must agree.
- CRD-08's states map to status list purposes: revoked = `revocation`; a temporary hold = `suspension`; expired is expressed by `validUntil`, not the status list; "superseded/reissued" = revoke the old credential and issue a new one (optionally with `refresh`).
- Key management follows from "issuer signs": per-tenant issuer keys (the tenant is the issuer, not the SaaS vendor), private keys in a KMS/HSM or encrypted store never exposed to app users, key rotation with old public keys remaining resolvable so old credentials still verify, and a decision between `did:web` under a tenant-controlled domain versus an HTTPS issuer profile URL with JWKS. If the tenant leaves the platform, issuer key/URL continuity determines whether old credentials keep verifying; this is a contractual and architectural requirement (ties to ORG-08).
- CLR 2.0 is relevant where a learner needs one signed transcript bundling many achievements (course results, competencies from section 6.8, attendance); a reasonable phasing is OB 3.0 issuer first, CLR 2.0 as a "should".
- Europass EDC is relevant only for EU-recognised issuers; because sealing needs the tenant's own eIDAS seal, the realistic requirement is "export ELM v3-conformant credential data for sealing/issuance via the Europass issuer tooling", not "the LMS seals".
- The existing rule that the platform must not imply government/regulator recognition (section 1, CRD-12) should extend to badge metadata fields (e.g. accreditation/endorsement claims).
- Suggested requirement statements:
  - INT-CRED-01: The system shall issue credentials as Open Badges 3.0 `OpenBadgeCredential`s conforming to W3C VC Data Model 2.0, with `issuer` profile, `validFrom`, optional `validUntil`, `credentialSubject` with achievement, criteria and optional evidence/alignment (to competencies, CMP-02).
  - INT-CRED-02: Credentials shall be secured with a Data Integrity proof using `eddsa-rdfc-2022` (and should support `ecdsa-sd-2023`); the system may additionally offer the JWT (VC-JOSE) format.
  - INT-CRED-03: Each tenant shall have its own issuer identity and signing keys; private keys shall be stored in a managed KMS or equivalent, be non-exportable to tenant users, support rotation, and remain verifiable after rotation.
  - INT-CRED-04: Each credential shall carry a `credentialStatus` of type `BitstringStatusListEntry`; the system shall publish signed `BitstringStatusListCredential`s (minimum 131,072 entries, random index allocation, cacheable, no per-recipient URL) and update them on revoke/suspend within a defined time.
  - INT-CRED-05: Learners shall be able to download the credential as JSON, as a baked PNG/SVG image, share a link, and push it to an external wallet/host via the Open Badges 3.0 API (OAuth 2.0, `upsertCredential`).
  - INT-CRED-06: The public verification page (CRD-07) shall perform and display cryptographic verification (proof, issuer key, status list, validity dates) and its result shall match independent verification.
  - INT-CRED-07: Recipient identifiers in credentials shall be minimised (configurable: email, hashed email, DID, or name only) per privacy policy.
  - INT-CRED-08: The system should issue CLR 2.0 `ClrCredential`s aggregating a learner's achievements.
  - INT-CRED-09: The system may export credential data conforming to the European Learning Model v3.x for issuance as Europass EDCs sealed with the tenant's eIDAS advanced/qualified seal.
  - INT-CRED-10: The product should obtain 1EdTech Open Badges 3.0 Issuer certification (requires 1EdTech membership).
  - INT-CRED-11: Open Badges 2.0/2.1 (hosted, non-VC) should be treated as legacy: import/display only if needed.

### Gaps
- The OB 3.0 certification guide (as fetched) did not state requirements for JWT-format proofs, key types/sizes, or issuer-side `credentialStatus`/`refreshService`/baking; those live in the main OB 3.0 specification, which was not fetched. In particular, whether OB 3.0 still names the older `1EdTechRevocationList` status type alongside Bitstring Status List was not confirmed.
- CLR 2.0 certification roles and the CLR 2.0 API were not read from a primary source.
- Whether Open Badges 3.1 / CLR 2.1 or a 1EdTech alignment to VC DM 2.1 exists in 2026 was not checked.
- No primary source retrieved for Open Badges 2.x deprecation status.
- EDC technical format details (JSON-LD/JAdES specifics, EU Digital Identity Wallet alignment, EBSI) were not researched beyond the seal requirement.
- No PHP library for VC Data Integrity signing (RDF canonicalisation, `eddsa-rdfc-2022`) was researched; availability and maturity in PHP is unknown and is a real delivery risk to check (JWT-format signing is easier in PHP, but 1EdTech certification tests named only the two Data Integrity suites for linked-data proofs).

---

## 6. Caliper Analytics 1.2 vs xAPI for learning analytics events

### Takeaway
Caliper Analytics 1.2 (1EdTech, issued 27 March 2020) and xAPI 2.0 (IEEE 9274.1.1-2023) both describe learning events as JSON; Caliper uses fixed, 1EdTech-governed metric profiles and a push-only Sensor API to an endpoint, while xAPI defines a full read/write store (LRS) with open vocabularies and is the base for cmi5. An LMS that already needs an LRS for cmi5 should treat xAPI as primary and Caliper emission as an optional, institution-driven output.

### Cited Findings
- Caliper Analytics 1.2 specification was issued 27 March 2020 as a 1EdTech (IMS) standard; 1.2 added six new metric profiles. **[search summary]** — [Caliper Analytics 1.2 Specification](https://www.imsglobal.org/spec/caliper/v1p2); [Caliper 1.2 Implementation Guide](https://www.imsglobal.org/spec/caliper/v1p2/impl)
- A Caliper sensor is "software deployed within a learning application" that captures and transmits Caliper data to a target endpoint; payloads are JSON-LD. **[search summary]** — [Caliper 1.2 Implementation Guide](https://www.imsglobal.org/spec/caliper/v1p2/impl); [Caliper 1.0 Implementation Guide](https://www.imsglobal.org/caliper/caliperv1p0/ims-caliper-analytics-implementation-guide)
- Metric profiles are organised by activity type (e.g. Assessment, Reading, Media) and are the unit of certification; selecting no profile means only transport-level conformance is tested. **[search summary]** — [Caliper 1.2 Implementation Guide](https://www.imsglobal.org/spec/caliper/v1p2/impl); [1EdTech: Caliper metric profiles](https://1edtech.org/specs/caliper/caliper-metric-profiles-common-explanations)
- ISO/IEC TS 20748-3:2020 contains a comparison of xAPI and IMS Caliper and mapping rules between them (table of contents only seen). **[search summary]** — [ISO/IEC TS 20748-3:2020 sample](https://cdn.standards.iteh.ai/samples/74449/db466e31b5954fbda9c0bd8446f8da1f/ISO-IEC-TS-20748-3-2020.pdf)
- xAPI 2.0 status as in section 1. — [ADL: xAPI IEEE standard](https://adlnet.gov/news/2023/11/22/xAPI-Officially-Becomes-a-Published-IEEE-Standard)

### Inferences
- Caliper 1.2 has had no new version since 2020, while xAPI was restandardised in 2023; for a new build, xAPI has the more active standards trajectory. (Inference from the dates above, not a stated fact.)
- Architecturally both can be fed from the same internal domain events the spec already defines (`LearnerEnrolled`, `AssessmentSubmitted`, `CredentialIssued`, section 9.4): one internal event stream, with xAPI statement and Caliper event serialisers as adapters dispatched after commit.
- Existing PRG-08 ("activity signals are not verified outcomes") and VID-07 should govern how emitted events are labelled; emitting events to an external store is a new data flow that needs tenant opt-in, a data-processing basis, and pseudonymous actor identifiers by default.
- Suggested requirement statements:
  - INT-AN-01: The system shall record learning activity as an internal, tenant-scoped, append-only event stream with a documented schema.
  - INT-AN-02: The system shall be able to emit those events as xAPI statements to the built-in LRS and to a tenant-configured external LRS.
  - INT-AN-03: The system may act as a Caliper 1.2 sensor, emitting events for selected metric profiles (e.g. Session, Assessment, Grading, Media, Assignable, Tool Use) to a tenant-configured endpoint with bearer-token auth.
  - INT-AN-04: Event emission shall be opt-in per tenant, asynchronous, retried with backoff, logged, and shall not block learner transactions.
  - INT-AN-05: Actor identifiers in emitted events shall be pseudonymous by default, with PII release configurable.

### Gaps
- The full list of Caliper 1.2 metric profiles and the exact Sensor API envelope/auth rules were not extracted from the specification; the profile names in INT-AN-03 are from background knowledge and should be checked.
- No direct, authoritative side-by-side comparison text was read (ISO TS 20748-3 body not accessible).
- Market adoption data (which institutions/analytics platforms require Caliper versus xAPI in 2026) was not found.
- No PHP Caliper sensor library was researched.

---

## 7. SSO and provisioning: SAML 2.0, OpenID Connect, SCIM 2.0, social login, passkeys/WebAuthn — what a multi-tenant LMS should support per tenant

### Takeaway
A multi-tenant B2B/education SaaS is expected to offer per-tenant SSO via both SAML 2.0 and OpenID Connect, automated provisioning via SCIM 2.0, Google/Microsoft sign-in, and passkeys, all configured and enforced per organization. Laravel has first-party pieces for social login (Socialite), OAuth server (Passport), and since April 2026 passkeys (`laravel/passkeys`), but SAML and SCIM require community packages or a hosted identity broker.

### Cited Findings

**Standards** **[background, not re-fetched; stable published specifications]**
- SAML 2.0 is an OASIS Standard (March 2005); Web Browser SSO profile with SP-initiated and IdP-initiated flows, signed assertions, metadata exchange. — [OASIS SAML 2.0 specifications](https://docs.oasis-open.org/security/saml/v2.0/)
- OpenID Connect Core 1.0 defines the Authorization Code flow, ID token (JWT) validation (`iss`, `aud`, `exp`, `nonce`), and Discovery (`/.well-known/openid-configuration`). — [OpenID Connect Core 1.0](https://openid.net/specs/openid-connect-core-1_0.html)
- SCIM 2.0 is defined by RFC 7643 (core schema: User, Group, Enterprise User extension) and RFC 7644 (protocol: `/Users`, `/Groups`, filtering, PATCH, bulk, `/ServiceProviderConfig`, `/Schemas`, `/ResourceTypes`). — [RFC 7643](https://www.rfc-editor.org/rfc/rfc7643); [RFC 7644](https://www.rfc-editor.org/rfc/rfc7644)
- OAuth 2.0 Authorization Code with PKCE is RFC 7636; OAuth 2.0 Security Best Current Practice is RFC 9700. — [RFC 7636](https://www.rfc-editor.org/rfc/rfc7636); [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700)
- WebAuthn is a W3C specification for public-key credentials (passkeys). — [W3C Web Authentication](https://www.w3.org/TR/webauthn-3/)

**Laravel ecosystem**
- Laravel introduced a first-party passkey package, `laravel/passkeys` (late April 2026); Fortify wraps it and registers the routes; it is reported as default in the official starter kits, and at the time of one write-up was still v0.1.0. **[search summary]** — [Laravel News: first-party passkey authentication support](https://laravel-news.com/laravel-introduces-first-party-passkey-authentication-support); [Packagist: laravel/passkeys](https://packagist.org/packages/laravel/passkeys); [DEV guide](https://dev.to/hafiz619/laravel-now-has-native-passkeys-a-complete-guide-to-laravelpasskeys-4151)
- `laragear/webauthn` is abandoned; its author points to `laravel/passkeys`. **[search summary]** — [Packagist: laragear/webauthn](https://root.packagist.org/packages/laragear/webauthn)
- Laravel 13 starter kits use Laravel Fortify for authentication and include a WorkOS AuthKit variant. **[search summary]** — [Laravel 13 starter kits docs](https://laravel.com/docs/13.x/starter-kits.md)
- WorkOS (vendor source) states that enterprise SAML SSO and SCIM provisioning are not included in Laravel's first-party packages. **[search summary]** — [WorkOS blog: authentication solutions for Laravel 2026 (vendor)](https://workos.com/blog/top-authentication-solutions-laravel-2026)
- Community packages found: `jeffersongoncalves/laravel-saml2` (multi-tenant SAML 2.0 Service Provider built on `onelogin/php-saml`); `creativecrafts/laravel-sso` (OIDC + SAML 2.0 with provisioning, optional Inertia admin UI); `cboxdk/laravel-id` (SAML/OIDC relying party, inbound/outbound SCIM, OAuth/OIDC server, partial passkeys; requires PHP ^8.4); `cline/sso` (OIDC, SAML, SCIM primitives); `lukasmu/laravel-samlite`. Maintenance and adoption were not verified. **[search summary]** — [Packagist: jeffersongoncalves/laravel-saml2](https://packagist.org/packages/jeffersongoncalves/laravel-saml2); [Packagist: creativecrafts/laravel-sso](https://packagist.org/packages/creativecrafts/laravel-sso); [Packagist: cboxdk/laravel-id](https://packagist.org/packages/cboxdk/laravel-id); [Packagist: cline/sso](https://packagist.org/packages/cline/sso); [Packagist: lukasmu/laravel-samlite](https://packagist.org/packages/lukasmu/laravel-samlite)

### Inferences
- The existing account model (one global `users` record with memberships in several organizations, ACC-04/ACC-05) collides with per-tenant SSO: if tenant A enforces SSO and tenant B does not, the login policy must be evaluated per membership at organization-switch time (ORG-05), not once per account. The spec needs explicit rules: which authentication methods satisfy which tenant, step-up/re-authentication when switching into an SSO-enforced tenant, and what happens to password login for an SSO-managed identity.
- Account linking is the main SSO security risk: linking an IdP identity to an existing account by email alone enables takeover if a tenant's IdP asserts an unverified or foreign-domain email. Require verified-domain ownership per tenant and link on stable subject identifiers (`sub` / SAML persistent NameID), with email only as a first-time match on verified domains.
- SCIM deprovisioning must map to membership suspension, not deletion (ACC-07, business rules 2 and 4): `active=false` or DELETE suspends the tenant membership and revokes sessions/tokens, while learning records are retained.
- Role/group mapping: IdP groups or SCIM Groups should map to organization roles and optionally to batches; this is privilege assignment and so must be audited (AUD-01).
- Social login (Google, Microsoft) is plain OIDC and suits independent teachers and small centres; schools on Google Workspace for Education or Microsoft 365 usually want tenant-restricted OIDC (hosted-domain / tenant ID restriction) rather than SAML.
- For minors/learners without email, the spec may also need non-email identifiers (username, student number, QR/class code login); this is a product decision not covered by the standards.
- Build-versus-buy: SAML and SCIM are where a hosted broker (WorkOS, Auth0, Keycloak self-hosted) most reduces risk; if built in-house, the SAML library choice (XML signature validation) is security-critical.
- Suggested requirement statements:
  - SSO-01: Each organization shall be able to configure one or more identity providers using SAML 2.0 (SP role; SP- and IdP-initiated; metadata import/export; signed assertions required; certificate rotation with overlap) or OpenID Connect (Authorization Code + PKCE; discovery; `nonce`/`state`; ID token validation).
  - SSO-02: Organizations shall verify ownership of email domains before SSO or auto-join by domain is enabled.
  - SSO-03: Organizations shall be able to enforce SSO for all or selected roles, with a documented break-glass owner login protected by MFA.
  - SSO-04: Just-in-time provisioning shall be configurable (on/off, default role, attribute mapping, group-to-role mapping).
  - SSO-05: The system shall expose a per-tenant SCIM 2.0 service-provider endpoint (Users, Groups, PATCH, filtering, ServiceProviderConfig/Schemas/ResourceTypes) authenticated by revocable per-tenant bearer tokens; deprovisioning shall suspend membership and revoke sessions and API tokens.
  - SSO-06: The system shall support sign-in with Google and Microsoft via OIDC, with optional restriction to a Workspace domain / Entra tenant.
  - SSO-07: The system shall support passkeys (WebAuthn) as a sign-in method and as phishing-resistant MFA; multiple passkeys per user; recovery flows that do not weaken security (extends ACC-02/ACC-03).
  - SSO-08: Identity linking shall use the IdP's stable subject identifier; email-based linking shall be limited to verified domains and shall require confirmation when an account already exists.
  - SSO-09: Single logout shall at minimum terminate the local session; IdP-initiated logout (SAML SLO / OIDC back-channel logout) should be supported.
  - SSO-10: All SSO/SCIM configuration changes, logins, provisioning and deprovisioning events shall be audited (AUD-01); IdP secrets and SCIM tokens shall be stored encrypted and shown once.
  - SSO-11: Session lifetime, idle timeout and re-authentication for sensitive actions shall be configurable per organization within platform limits.

### Gaps
- The SAML, OIDC, SCIM, PKCE and WebAuthn specification facts above were not re-fetched in this session; they are stable but version details (e.g. whether WebAuthn Level 3 has reached Recommendation) are unverified.
- `arietimmerman/laravel-scim-server`, `socialiteproviders/saml2`, `spatie/laravel-passkeys` and Laravel Socialite/Passport/Sanctum current versions did not surface in search results; their 2026 status is unconfirmed. From background knowledge they exist (Socialite: social/OIDC login; Passport: full OAuth 2.0 server; Sanctum: first-party SPA/session and personal access tokens), but this needs checking against current Laravel docs.
- No authoritative source was found for "what education buyers require" (e.g. share of schools needing Google/Microsoft/Clever/ClassLink SSO); US K-12 brokers Clever and ClassLink were not researched.
- Whether `laravel/passkeys` has reached a stable 1.x release by December 2026 is unknown.

---

## 8. Calendar (iCalendar RFC 5545, CalDAV) and video-conferencing integrations (Zoom, Google Meet, Microsoft Teams, BigBlueButton, Jitsi)

### Takeaway
Read-only iCalendar (RFC 5545) subscription feeds with revocable tokens remain the baseline and are already required by SES-12; two-way sync is normally done through Google Calendar and Microsoft Graph APIs rather than CalDAV. Video-conferencing integrations converge on three capabilities: create/update/delete a meeting from an LMS session, import an attendance/participant report after the meeting, and link or import recordings, each with provider-specific limits.

### Cited Findings

**Calendar** **[background, not re-fetched]**
- iCalendar is defined by RFC 5545 (VEVENT, RRULE recurrence, EXDATE exceptions, VTIMEZONE, UID, SEQUENCE); iTIP scheduling messages (REQUEST/CANCEL) by RFC 5546; CalDAV (calendar access over WebDAV) by RFC 4791. — [RFC 5545](https://www.rfc-editor.org/rfc/rfc5545); [RFC 5546](https://www.rfc-editor.org/rfc/rfc5546); [RFC 4791](https://www.rfc-editor.org/rfc/rfc4791)

**Microsoft Teams**
- Microsoft Graph exposes meeting attendance through `attendanceReports` on an online meeting; an attendance report is generated when the online meeting ends; per-attendee data comes via `$expand=attendanceRecords` or a list-attendance-records call; the older `meetingAttendanceReport` path is deprecated; channel meetings are not supported by the method. **[search summary]** — [Microsoft Graph: List meetingAttendanceReports](https://learn.microsoft.com/en-us/graph/api/meetingattendancereport-list); [Microsoft Graph: meetingAttendanceReport resource](https://learn.microsoft.com/en-us/graph/api/resources/meetingattendancereport)

**Zoom**
- Zoom has a meeting participants report endpoint (`reportMeetingParticipants`); a developer-forum thread says report APIs are limited to paid plans; developers have reported inconsistent/zero attendance durations between reports and API; a meeting-ended webhook is commonly used to trigger fetching the report. These are forum posts, not official documentation. **[search summary]** — [Zoom dev forum: reports API for free accounts](https://devforum.zoom.us/t/meeting-reports-api-for-free-accounts/16006.md); [Zoom dev forum: inconsistent attendance duration](https://devforum.zoom.us/t/inconsistent-attendance-duration-in-reports-and-api/125475.md); [Zoom dev forum: attendee report after meeting ends](https://devforum.zoom.us/t/get-attendee-report-after-a-meeting-ends/47296.md)

**Google Meet**
- The Google Meet REST API v2 can create a meeting space (`POST /v2/spaces`), list participants of a conference record, and get/list artifacts: `recordings`, `transcripts`, `transcripts.entries` and smart notes under `conferenceRecords/{id}`. **[search summary]** — [Google Meet REST API v2 reference](https://developers.google.com/workspace/meet/api/reference/rest/v2); [Google Meet API: work with artifacts](https://developers.google.com/meet/api/guides/artifacts)
- Transcripts are independent of recordings; transcript entries are deleted 30 days after the conference ends; artifacts must be enabled in Meet before the conference ends. **[search summary]** — [Google Meet API: work with artifacts](https://developers.google.com/meet/api/guides/artifacts)
- In the Meet product itself, attendance tracking must be turned on per meeting or by an admin, and reports are delivered by email as a Google Sheet. **[search summary]** — [Google Meet help: track attendance](https://support.google.com/meet/answer/10090454)

### Inferences
- Provider attendance data is a *signal* (join/leave timestamps keyed by an account or display name), not verified attendance: identity matching is unreliable (guests, shared devices, renamed participants) and durations can be wrong. This matches the stance already taken in VID-07 and PRG-08. Imported attendance should therefore arrive as a *proposal* a trainer confirms, never silently overwrite SES-06 attendance, and the import should be audited like any attendance edit.
- Provider credentials come in two shapes that the spec should distinguish: organization-level connection (admin installs the app for the tenant) and per-user OAuth connection (the trainer hosts with their own account). Recording and report access often depends on the host's licence tier, so the UI must report "not available on this provider plan" rather than fail silently.
- Recordings are personal data with their own retention; storing only a provider link (default) versus importing the file into LMS storage (optional, with retention and consent rules) should be an explicit tenant choice. Connects to RES-07 (protected delivery) and VID-06 (not claiming privacy the LMS cannot enforce).
- An adapter interface per provider (create/update/cancel meeting, get join URL per role, fetch participants, list recordings, verify webhook) fits the existing "integrations behind interfaces" rule in section 8.6.
- Two-way calendar sync via CalDAV is rarely required by buyers compared with Google/Microsoft calendar APIs; recommending iCalendar feed + emailed `.ics` invitations (iTIP) as "shall", provider calendar push as "should", and CalDAV as "may" is a reasonable prioritisation (my judgement, not a sourced fact).
- Suggested requirement statements:
  - INT-CAL-01: The system shall publish per-user and per-batch iCalendar (RFC 5545) subscription feeds with stable `UID`s, `SEQUENCE` increments on change, cancelled events marked `STATUS:CANCELLED`, correct `VTIMEZONE`/UTC handling, and recurrence with exceptions (extends SES-05, SES-12).
  - INT-CAL-02: Feed URLs shall contain an unguessable, per-user, revocable token; feed content shall be limited to the minimum event detail configured by the tenant; meeting join links shall be excludable from feeds.
  - INT-CAL-03: Session notifications should attach an `.ics` invitation (iTIP REQUEST/CANCEL) so changes and cancellations update the recipient's calendar.
  - INT-CAL-04: The system should support one-way push of sessions to Google Calendar and Microsoft 365 calendars via user-granted OAuth; CalDAV support is optional.
  - INT-VC-01: The system shall provide a provider-neutral video-conferencing adapter and shall support at least Zoom, Microsoft Teams and Google Meet, and should support BigBlueButton and Jitsi for self-hosted/open-source deployments.
  - INT-VC-02: Scheduling, rescheduling or cancelling an online/hybrid session shall create, update or cancel the provider meeting and store the provider meeting ID and join URL (SES-02, SES-09).
  - INT-VC-03: Join links shall be shown only to authorized participants; where the provider supports it, hosts/trainers shall receive moderator/host role and learners attendee role.
  - INT-VC-04: After a meeting ends, the system shall be able to import the provider's participant report (join/leave times, duration), match participants to enrolled learners, flag unmatched or ambiguous participants, and present the result as proposed attendance for trainer confirmation.
  - INT-VC-05: The system shall list provider recordings (and transcripts where available) against the session, with tenant-configurable visibility, retention and an optional import into private storage.
  - INT-VC-06: Provider webhooks shall be signature-verified, idempotently processed and logged; where webhooks are unavailable, polling with backoff shall be used.
  - INT-VC-07: Provider OAuth tokens shall be stored encrypted, scoped minimally, refreshable and revocable by the tenant; disconnecting a provider shall not delete historical session or attendance records.
  - INT-VC-08: The UI shall disclose when a capability is unavailable because of the provider plan or tenant admin policy, and a plain "meeting URL" fallback shall always remain available (existing SES-02 behaviour).

### Gaps
- **BigBlueButton and Jitsi:** no sources were retrieved. From background knowledge only: BigBlueButton exposes a checksum-signed HTTP API (create, join, end, getMeetings, getRecordings) and is commonly integrated into LMSs including via LTI; Jitsi Meet is embedded through its IFrame API with JWT-based room authentication and has no built-in attendance report API. These must be verified against the BigBlueButton and Jitsi documentation before being written into the spec.
- Zoom findings rest on developer-forum posts, not Zoom's API reference; exact endpoints, required OAuth scopes, plan limits, and Zoom's webhook signature scheme were not confirmed from official docs.
- Teams: required Graph permissions (application versus delegated), licence prerequisites, and recording/transcript endpoints were not extracted.
- Google Meet: required OAuth scopes, Workspace edition prerequisites for recordings/attendance, and Workspace Events (push notification) support were not extracted.
- All calendar RFC facts are from background knowledge; no PHP iCalendar library was researched (from background, `spatie/icalendar-generator` and `sabre/vobject` exist; unverified this session).
- Zoom/Teams/Meet also offer LTI 1.3 apps for LMSs; whether launching them through the LTI Platform role (section 2) is sufficient instead of native API integrations was not researched.

---

## 9. Public API conventions: REST/JSON, OAuth 2 scopes, webhooks with signed payloads, rate limits, API versioning

### Takeaway
The spec has no public API or webhook requirements at all; current convention is a versioned REST/JSON API with OAuth 2.0 scoped tokens, problem-details errors, cursor pagination, idempotency keys, documented rate limits, and HMAC-signed webhooks with timestamp-based replay protection. The Standard Webhooks specification gives a ready-made, widely copied signing scheme.

### Cited Findings

**Webhooks**
- Standard Webhooks: each delivery carries `webhook-id`, `webhook-timestamp` and `webhook-signature` headers; the signature is HMAC-SHA256 over `{msg_id}.{timestamp}.{raw_body}`, base64-encoded, prefixed with a version (`v1,<base64>`); the header may carry several space-delimited signatures to support secret rotation; secrets use a `whsec_` prefix with the remainder base64-decoded as the key. **[search summary]** — [Svix: webhook signature](https://www.svix.com/resources/glossary/webhook-signature/); [Hookdeck: Standard Webhooks](https://hookdeck.com/changelog/standard-webhooks)
- Replay protection: receivers reject deliveries whose timestamp is outside a tolerance window (commonly five minutes) and compare signatures in constant time. **[search summary]** — [Zapier: verify signatures](https://docs.zapier.com/white-label/connection-webhooks/verify-signatures); [Make: verify signatures](https://developers.make.com/event-subscription/implementation/verify-signatures.md)
- OWASP publishes a Webhook Security Cheat Sheet; it notes the Standard Webhooks scheme specifies secrets of 24 to 64 bytes. **[search summary]** — [OWASP Webhook Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Webhook_Security_Cheat_Sheet.html)

**API protocols** **[background, not re-fetched; stable published specifications]**
- OAuth 2.0 framework (RFC 6749): authorization-code and client-credentials grants and `scope`; PKCE (RFC 7636); bearer tokens (RFC 6750); token revocation (RFC 7009); security BCP (RFC 9700). — [RFC 6749](https://www.rfc-editor.org/rfc/rfc6749); [RFC 7636](https://www.rfc-editor.org/rfc/rfc7636); [RFC 9700](https://www.rfc-editor.org/rfc/rfc9700)
- Problem Details for HTTP APIs (`application/problem+json`) is RFC 9457, obsoleting RFC 7807. — [RFC 9457](https://www.rfc-editor.org/rfc/rfc9457)
- HTTP 429 Too Many Requests and `Retry-After` are defined in RFC 6585 and RFC 9110. — [RFC 6585](https://www.rfc-editor.org/rfc/rfc6585); [RFC 9110](https://www.rfc-editor.org/rfc/rfc9110)
- The standards-facing integrations in this document already impose OAuth 2.0 conventions: OneRoster 1.2 requires OAuth 2.0 client-credentials bearer tokens ([OneRoster 1.2](https://www.imsglobal.org/spec/oneroster/v1p2), search summary); LTI Advantage services require client-credentials with signed JWT assertions and published scopes ([LTI certification guide](https://www.imsglobal.org/spec/lti/v1p3/cert/), fetched); the Open Badges 3.0 API uses OAuth 2.0 with dynamic registration and discovery ([OB 3.0 certification guide](https://www.imsglobal.org/spec/ob/v3p0/cert/), fetched).

### Inferences
- Because LTI, OneRoster, Open Badges and SCIM each require the LMS to run OAuth 2.0 token endpoints or bearer-token-protected APIs, one shared OAuth 2.0 authorization server (in Laravel, Passport is the first-party candidate; Sanctum covers only first-party SPA sessions and personal access tokens) is more coherent than several bespoke token mechanisms. The spec should require a single token/consent/audit model across the public API and the standards endpoints.
- Every API token and OAuth client must be bound to exactly one tenant and to scopes; the existing authorization rules (section 4.2: tenant context on every record, server-side enforcement on background jobs) must apply identically to API and webhook paths. Machine clients must not bypass role scoping (e.g. staff-only private notes, COM-04, must be excluded from API responses unless a specific scope grants them).
- Webhooks are an outbound data flow to tenant-chosen URLs: they need SSRF protection (block private/link-local address ranges, HTTPS only), minimal payloads (IDs and event type, with details fetched via API under scope), and after-commit dispatch (already required for notifications by COM-08).
- Suggested requirement statements:
  - API-01: The platform shall provide a documented, tenant-scoped REST/JSON API covering at least users/memberships, courses, batches, enrollments, sessions, attendance, assessments/grades, completion and credentials, published as an OpenAPI 3.1 description.
  - API-02: The API shall be explicitly versioned (URL prefix or dated version header), with a published deprecation policy (minimum notice period, `Deprecation`/`Sunset` response headers) and no breaking changes within a version.
  - API-03: API access shall use OAuth 2.0: authorization code with PKCE for user-delegated apps, client credentials for server-to-server; tokens shall be short-lived, scope-limited (granular read/write scopes per resource), tenant-bound, revocable, and stored hashed. Personal access tokens, if offered, shall carry the same scope and expiry controls.
  - API-04: Tenant administrators shall be able to create, rotate and revoke API clients and see last-used time; every API call shall be attributable to a client and (where delegated) a user, and write operations shall be audited (AUD-01).
  - API-05: Errors shall use RFC 9457 problem details with stable machine-readable types; validation errors shall identify fields.
  - API-06: Collections shall use cursor-based pagination with bounded page size, documented filtering/sorting, and `updated_since`-style delta queries for sync.
  - API-07: Mutating endpoints shall accept an `Idempotency-Key` so retries do not duplicate effects (consistent with ASM-15, IMP-03).
  - API-08: Rate limits shall be enforced per client and per tenant, documented, and signalled with HTTP 429, `Retry-After` and rate-limit headers; bulk operations shall be asynchronous jobs with status endpoints.
  - API-09: The platform shall deliver outbound webhooks for a documented event catalogue (e.g. enrollment created/changed, session scheduled/changed/cancelled, attendance recorded, submission received, grade released, course completed, credential issued/revoked), dispatched only after the originating transaction commits.
  - API-10: Webhook deliveries shall be signed (HMAC-SHA256 over message ID, timestamp and raw body, per the Standard Webhooks convention), carry a unique message ID and timestamp, support secret rotation with overlapping signatures, and be retried with exponential backoff for a defined period, with a delivery log, manual replay, and automatic disabling of persistently failing endpoints.
  - API-11: Webhook endpoints shall be HTTPS only; the platform shall block delivery to private, loopback and link-local addresses and shall not follow redirects to them; payloads shall minimise personal data.
  - API-12: A sandbox/test tenant and example payloads shall be available to integrators.
  - API-13: Standards endpoints (LTI services, OneRoster, SCIM, Open Badges API, xAPI LRS) shall share the platform's token issuance, tenant scoping, rate limiting, and audit infrastructure.

### Gaps
- The Standard Webhooks specification itself (standardwebhooks.com / GitHub) was not fetched; details above come from implementer descriptions (Svix, Hookdeck, Zapier, Make) and OWASP.
- The IETF RateLimit header fields draft (`RateLimit` / `RateLimit-Policy`) status in 2026 was not retrieved; the spec should not name exact header names until checked.
- OAuth, problem-details and HTTP RFC facts were not re-fetched this session.
- Current versions and capabilities of Laravel Passport and Sanctum (e.g. Passport's support for client-credentials with JWT client assertions needed by LTI, device flow, OIDC) were not verified; whether Passport can serve the LTI/OneRoster token endpoint requirements unmodified is an open technical question.
- `Deprecation` (RFC 9745) and `Sunset` (RFC 8594) header RFC numbers are from background knowledge and unverified.
- No sourced benchmark for typical rate-limit values or webhook retry windows was collected; these are product decisions.

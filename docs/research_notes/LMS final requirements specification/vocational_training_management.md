# Vocational Training (TVET), Competency-Based Training, and Employment-Preparation / Pre-Departure Training Management — Functional Requirements (as of 2026)

Reading notes for the report writer:

- Spec baseline = `/Users/tuktakkaj/Herd/LMS/learning-management-platform-requirements.md` (requirement IDs such as CMP-01, SES-06 refer to it).
- Every inventory item is flagged **[IN SPEC]**, **[PARTIAL]**, or **[MISSING]** relative to that spec. The flags are my own reading of the spec, not a sourced fact.
- Source quality: regulator pages (GOV.UK, ASQA, NCVER, ILO, Japan Foundation) are primary. Vendor pages (aXcelerate, OneFile) are vendor-stated marketing/support claims. Several items rest only on a search-result summary rather than a full page read; these are marked "(snippet-level)". Several fetches failed (ASQA site timeouts, aXcelerate help centre 403, IOM PDFs unreadable), so the corresponding detail is listed under Gaps rather than asserted.
- I found no usable documentation for VETtrak, Wisenet, Smart Assessor, Bud, or Aptem in this run (see Gaps). aXcelerate and OneFile stand in as the vendor exemplars.

## 1. Competency-based training and assessment (CBT/CBA): units, evidence, assessors/verifiers, validation, RPL and credit transfer

### Takeaway
Vocational systems model competency as a regulator-defined hierarchy (qualification → unit of competency → criteria) with a per-unit *outcome code* distinct from a grade, separate RPL and credit-transfer pathways, a formal quality-assurance layer (internal sampling / validation by someone other than the assessor), and signed declarations. The spec has a flat "competency" with rubric, multi-assessor sign-off and reassessment, but lacks the unit hierarchy, national outcome codes, RPL/credit transfer, verification/sampling, validation cycles, and candidate self-assessment.

### Cited Findings

**Australia (ASQA / AVETMISS / aXcelerate)**
- The 2025 Standards for RTOs came into effect on 1 July 2025 — [DEWR, 2025 Standards for RTOs](https://www.dewr.gov.au/id/standards-for-rtos); a WA government page says RTOs must meet them from 1 January 2026 (snippet-level; conflict noted, see Inferences) — [WA Outcome Standards – Registration Standards 2025](https://www.wa.gov.au/government/publications/2025-standards-outcome-standards).
- Outcome Standard 1.5 (validation): each training product on scope must be validated at least once every five years, more often where risks emerge or the product changes; the person who designed or delivered the training/assessment must not solely determine the validation outcome (snippet-level) — [WA Fact Sheet: Assessment Validation](https://www.wa.gov.au/government/publications/fact-sheet-assessment-validation).
- Validators must hold one of the validation credentials specified in the Credential Policy (snippet-level) — [ASQA 2025 Standards FAQs v2](https://www.asqa.gov.au/sites/default/files/2025-07/2025%20Standards%20FAQs%20-%20Version%202.pdf).
- Purchased assessment materials marketed as "pre-validated" still need provider review/validation (snippet-level; exact wording not confirmed) — [ASQA 2025 Standards FAQs v2](https://www.asqa.gov.au/sites/default/files/2025-07/2025%20Standards%20FAQs%20-%20Version%202.pdf).
- RPL "has not substantively changed" in the 2025 Standards: providers need an RPL system with the same rigour as their assessment system; Recognition of Current Competency is no longer referenced separately because it is treated as a form of RPL (snippet-level) — [ASQA 2025 Standards FAQs v2](https://www.asqa.gov.au/sites/default/files/2025-07/2025%20Standards%20FAQs%20-%20Version%202.pdf).
- Credit transfer must be granted where the student holds legitimate AQF documentation and meets requirements; exceptions include unauthenticated evidence, licensing restrictions, requests for a full qualification by credit transfer only, and cancelled qualifications (snippet-level) — [ASQA 2025 Standards FAQs v3](https://www.asqa.gov.au/sites/default/files/2025-10/2025%20Standards%20FAQs%20-%20Version%203.pdf).
- ASQA flags as a risk issuing qualifications/statements of attainment by credit transfer based on training wholly completed via RPL or credit transfer at another RTO, and describes heightened scrutiny of inadequate RPL practices (snippet-level) — [ASQA Practice Guide – RPL and Credit Transfer](https://www.asqa.gov.au/sites/default/files/2025-06/Practice%20Guide%20-%20Recognition%20of%20Prior%20Learning%20and%20Credit%20Transfer.pdf).
- AVETMISS reports a per-unit "Outcome identifier – national". Confirmed rules: code 70 (continuing activity) is used while a student is still in training at the reporting date, and also while the RTO awaits resubmitted work or completion of an on-the-job component; a not-yet-competent student who will resubmit must be reported 70, not 30 (competency not achieved), until the final assessment is marked; code 85 (not yet started) is for enrolled students who have not commenced (snippet-level) — [NCVER, Reporting a final outcome](https://www.ncver.edu.au/__data/assets/pdf_file/0029/3371177/Reporting-a-final-outcome.pdf).
- AVETMISS Release 8.0 applied to all activity from 1 January 2018; the collection is submitted as a set of NAT files (e.g. NAT00010 training organisation, NAT00030 program) validated by NCVER validation software; a Release 8.1 specification document exists; states (SA, Vic, Qld, ACT, WA) publish their own variants (snippet-level) — [NCVER sample AVETMISS 8 NAT files](https://ncver.edu.au/rto-hub/avetmiss-validation-software-avs/sample-avetmiss-8-nat-files); [NCVER AVETMISS VET Provider Collection specifications release 8.1](https://www.ncver.edu.au/__data/assets/pdf_file/0029/9702344/AVETMISS-VET-Provider-Collection-specifications-release-8.1.pdf).

**UK (apprenticeships / OneFile)**
- OneFile (vendor-stated) feature set: reusable assessment templates that map evidence to competencies; evidence capture (documents, video, images, tagged to criteria); assessor observation forms; learner interview forms; gap analysis comparing criteria required vs. achieved with action plans; learner scorecard with self-assessment visible to learner, tutor and employer; "Portfolio Showcase" (curated evidence set for external sharing incl. end-point assessment); IQA sampling plans; 75+ reports — [OneFile features](https://onefile.co.uk/features).
- OneFile sampling policy (vendor support doc, snippet-level) specifies the percentage of learners and units to sample, the assessment methods to include, and the balance of summative vs. interim sampling; IQAs see assessments ready for sampling on their home page; assessor and IQA sign within a declaration section of the assessment — [OneFile support: sampling an assessment](https://support.onefile.co.uk/support/solutions/articles/76000033958-sampling-an-assessment).
- OneFile "Validate" module (vendor-stated): KSB (knowledge, skills, behaviours) skills scan where applicants self-rate, attach evidence and comments per KSB, employer reviews/comments, provider agrees starting point; custom RPL rule builder; calculators for funding reduction and recommended duration reduction; auditable funding evidence output — [OneFile features](https://onefile.co.uk/features).
- UK funding guidance requires providers to identify and document relevant prior knowledge, skills and behaviours at initial assessment; recognised prior learning reduces both required off-the-job hours and the funding price (example: 300-hour standard less 50 hours prior learning = 250 hours, which must still be ≥ 187) — [GOV.UK off-the-job training guidance, updated 4 Aug 2026](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2).

**Philippines (TESDA)**
- T2MIS is described as TESDA's official reporting/monitoring system for training and assessment, covering candidate registration through issuance of national certificates and producing registries such as the Registry of Workers Assessed and Certified (snippet-level) — [TESDA Circular 002-2017 (copy)](https://www.scribd.com/document/459631452/TESDA-CIRCULAR-002-2017-pdf).
- A Competency Assessment Result Summary (CARS) is released with a National Certificate (NC) or Certificate of Competency (COC); a renewal application for NC/COC exists; NC/COC can be verified through the Online Registry of Certified Workers (snippet-level) — [TESDA Citizens Charter 2025](https://tesda.gov.ph/Uploads/File/GOOD%20GOVERNANCE/2025/TESDA%20Citizens%20Charter%20CY%202025%20(First%20Edition).pdf).
- NC/COC validity is five years; renewal is applied for at the office of original issuance; holders of expired certificates may be reassessed (snippet-level; secondary source plus TESDA FAQ) — [Edukasyon.ph FAQs on TESDA National Certificates](https://www.edukasyon.ph/blog/faqs-on-tesda-national-certificates); [TESDA FAQ](https://www.tesda.gov.ph/About/TESDA/46).
- Renewal evidence listed on a third-party copy: certificate of work/teaching experience covering at least 12 months within the validity period, signed by employer/school administrator (unverified against a primary TESDA text) — [Scribd copy of TESDA renewal steps](https://www.scribd.com/document/517662427/tesda-renewal).
- The Self-Assessment Guide (SAG) is a pre-assessment tool helping candidate and assessor determine what evidence is available, where gaps exist, and readiness for assessment; a portfolio-assessment SAG also exists; assessment is conducted by TESDA-accredited competency assessors (snippet-level) — [TESDA 2024 TVET Glossary](https://www.tesda.gov.ph/Uploads/File/Glossary/2024%20TVET%20Glossary.pdf); [TESDA SAG – Portfolio Assessment](https://tesda.gov.ph/Downloadables/SAG%20-%20Portfolio%20Assessment.pdf).
- TESDA competency-assessment forms carry date-of-issuance and expiration-date columns (snippet-level) — [TESDA-OP-CO-05 Competency Assessment Forms](https://www.tesda.gov.ph/Uploads/File/prescribed%20forms/Assessment%20and%20certification/TESDA-OP-CO-05_Competency_Assessment%20Forms.pdf).

**Bangladesh (NSDA / BTEB / BNQF)**
- The Bangladesh National Qualifications Framework classifies qualifications by levels based on learning outcomes, volume of learning, and roles/responsibilities (snippet-level) — [ILO, BNQF article](https://www.ilo.org/resource/article/journey-towards-establishing-harmonized-quality-assured-qualification).
- NSDA competency-standard documents are labelled with an NSQF/BNQF level (e.g. Level 3) and contain dedicated sections for Recognition of Prior Learning (4.2) and Assessor's Qualification (5.1); they are addressed to NSDA-accredited Skills Training Providers (snippet-level; section text not retrieved) — [NSDA competency standard example](https://nsda.portal.gov.bd/sites/default/files/files/nsda.portal.gov.bd/files/85334443_ead2_48e5_ab65_cd5028a9f8fe/2022-07-30-06-22-b459793ba54245752a8c0c6eee684d4a.pdf).
- Under the earlier BTEB scheme, an assessor had to hold the NTVQF certificate in each occupation assessed; a certified instructor could also act as assessor subject to conditions (snippet-level; dated source) — [NSDA/BTEB assessor certification notice](https://nsda.portal.gov.bd/sites/default/files/files/nsda.portal.gov.bd/notices/4ee08a67_0992_4e78_b09e_4c1fc0e3cb80/2020-12-14-09-53-eb3bbf0f791fcf30222030ae3a7fa1f1.pdf).
- BMET's LMS (part of the Overseas Employment Platform): BMET designs and approves courses, allocates them to institutions (TTCs, IMTs, DEMOs), centres manage batches, instructors run assessments and track progress, and certificates pass through an approval chain from principal up to the Director General; approved certificates are auto-generated and appear in the aspirant migrant's portal so agencies and employers can recognise them — [ILO, Overseas Employment Platform article](https://www.ilo.org/resource/article/registration-return-strengthening-overseas-employment-governance-bangladesh).

**India (NSQF / Skill India Digital Hub)**
- MSDE's SOP for PMKVY 4.0 assessment and certification runs through Skill India Digital Hub (SIDH) in three stages beginning with pre-assessment (scheduling, batch validation) (snippet-level) — [MSDE SOP, Feb 2024](https://www.msde.gov.in/static/uploads/2024/02/ec312f8037f503d2d759bab91165b00f.pdf).
- The candidate lifecycle is digitally managed through SIDH with Aadhaar-based authentication and live attendance monitoring (snippet-level) — [PIB release 2291102](https://www.pib.gov.in/PressReleasePage.aspx?PRID=2291102).
- PMKVY 4.0 certifications are mapped to NSQF and linked to DigiLocker and the National Credit Framework (snippet-level) — [PIB release 2100847](https://pib.gov.in/PressReleasePage.aspx?PRID=2100847).

### Inferences
Inventory of CBT/CBA capability vs. spec:

| Capability (data/workflow) | Status | Note |
|---|---|---|
| Competency with title, description, expected evidence, level, framework reference | [IN SPEC] CMP-01 | Flat object only |
| Hierarchy: framework → qualification/occupation+level → unit of competency (code, title, nominal hours, core/elective, version/release, supersession) → element → performance criteria; plus knowledge evidence, performance evidence, assessment conditions | [MISSING] | Needed to import NSDA/BNQF, TESDA, NSQF, AQF, UK KSB standards rather than retyping; "packaging rules" (N core + M electives) drive completion |
| Per-unit enrolment with activity start/end dates and a controlled *outcome code* set (achieved / not achieved / withdrawn / RPL granted / RPL not granted / credit transfer / continuing / not yet started), separate from marks | [MISSING] | CMP-04 statuses are "not assessed, developing, competent, reassessment required"; no RPL/CT/withdrawn/continuing. Rule from NCVER: "not yet competent but resubmitting" = continuing, not failed |
| Assessment tool/instrument library per unit: observation checklist, questioning, third-party report, portfolio, product/work sample, simulation; mapping matrix tool → criteria | [PARTIAL] | ASM-07 has rubric-scored practical; CMP-03 rubric/checklist. No evidence-type taxonomy or criteria-coverage matrix ("gap analysis") |
| Evidence tagged to multiple criteria/units (one evidence item → many criteria) | [PARTIAL] | `evidence_files` exists; cross-mapping not stated |
| Candidate self-assessment / skills scan before assessment (TESDA SAG, UK KSB scan), with employer comment | [MISSING] | |
| RPL application workflow: application, evidence portfolio, assessor mapping, decision per unit, reduced duration/fee, audit trail | [MISSING] | |
| Credit transfer: upload prior certificate/transcript, authenticate with issuer, grant per unit, exception reasons | [MISSING] | |
| Multiple observations/assessors before sign-off; reassessment history | [IN SPEC] CMP-05, CMP-07 | |
| Internal verification / IQA: sampling plan (percent of learners, units, methods, interim vs summative), sampling record, feedback to assessor, actions, verifier declaration | [MISSING] | |
| External verification / EQA access: read-only time-boxed external login, visit report, sanctions/actions | [MISSING] | Spec only has "public verifier" for credentials |
| Assessment validation cycle: per-product schedule (≤5 years), validator independence rule (validator ≠ sole designer/deliverer), validator credentials, sample size, outcomes, rectification actions | [MISSING] | |
| Moderation/standardisation meetings between assessors with records | [MISSING] | I found no source describing this in a system; treat as common practice not evidenced here |
| Assessor/verifier eligibility check (holds occupational certificate + assessor certificate, in date) before recording a decision | [MISSING] | See section 3 |
| Conflict-of-interest rule (trainer ≠ assessor where regulator requires; assessor cannot verify own decisions) | [MISSING] | Derived from Standard 1.5 independence wording; not found as an explicit vendor feature |
| Certificate approval chain (centre head → authority) and issuing-body attribution; certificate expiry/renewal with evidence of practice | [PARTIAL] | CRD-03/04/08/09 cover eligibility, override, expiry; no multi-step approval chain or renewal application |
| External registration numbers on learner (national ID/NID, USI/ULN, BMET registration no., passport no.) and on certificate (regulator certificate no.) | [PARTIAL] | ORG-07 custom fields can hold them; no first-class, validated identifiers |

- The two different "effective dates" for the 2025 Standards likely reflect different regulators (ASQA-regulated RTOs from 1 July 2025; WA's state regulator adopting equivalent Registration Standards from 1 January 2026). This is my inference; the search summaries did not explain the difference.
- Because frameworks differ in vocabulary (unit/element/performance criteria in AQF, NTVQF, TESDA; KSBs in England; NOS in India), the data model should use a generic, configurable multi-level standard tree with per-tenant level labels rather than hard-coding one framework.

### Gaps
- Full AVETMISS outcome-code table (20, 25, 30, 40, 41, 51, 52, 60, 61, 81, 82, 90 etc.) was not retrieved; only 30, 70 and 85 were confirmed. The NCVER PDFs timed out. Do not rely on unverified meanings for the other codes.
- ASQA primary text for principles of assessment / rules of evidence, Standard 1.5 wording, and the Credential Policy lists could not be fetched (site timeouts); validation facts rest on WA regulator pages and search summaries.
- Current NSDA rules for assessor certification, RTO/STP accreditation and any "NSQMS" document: nothing current found; BTEB-era sources are dated.
- UK EPA/Ofqual gateway data model, Smart Assessor, Bud, Aptem: not researched successfully in this run.
- India: awarding-body and assessor requirements under NCVET were not retrieved.
- No source found on how systems record moderation meetings.

## 2. Work-based learning: OJT logbooks, placements, supervisor sign-off, hours, off-the-job records, workplace visits

### Takeaway
Work-based learning needs its own objects — placement, host employer, workplace supervisor (an external, limited user), logbook entry with hours and activities mapped to units, supervisor approval, and milestone sign-off with signature — plus, in the UK model, a planned-versus-actual hours ledger with dated, timed, eligibility-tested entries. None of this exists in the spec.

### Cited Findings
- aXcelerate work placement (vendor support doc, snippet-level): a placement comprises a host employer, supervisors, a schedule and a logbook; "Duration Type" sets whether the learner records hours or days; when a placement is created for a qualification, work-placement activities mapped to units in that qualification are assigned to it; learners create logbook entries in the learner app and pick activities from the list; administrators can add or subtract manually recorded hours/days toward the total; supervisors mark attendance and approve an entry or set it to "Needs Review"; entries support activity descriptions and photo/video uploads — [aXcelerate Work Placements](https://support.axcelerate.com.au/hc/en-gb/articles/4403033313935-Work-Placements).
- aXcelerate Work-Based Learning (vendor marketing): placement templates and automation; supervisor app with training calendar; real-time approval/authorisation/feedback; evidence builds a digital skills portfolio mapped to qualification requirements; "milestones" = RTO-defined criteria mapped to units and activities, progress tracked as hours and evidence are logged, supervisor formal sign-off with written summary and digital signature, exportable milestone record; apprentice sentiment monitoring per host employer — [aXcelerate Work-Based Learning](https://www.axcelerate.com.au/work-based-learning).
- OneFile (vendor-stated): timesheet and off-the-job recording; learning journal (reflective log); teaching/learning/assessment plans that schedule the next learner visit; customisable progress and gateway review templates; assessor observation forms for workplace visits; individual learning plans and delivery plans; employer access to the scorecard — [OneFile features](https://onefile.co.uk/features).
- England off-the-job (OTJ) training rules — [GOV.UK off-the-job training guidance, updated 4 Aug 2026](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2):
  - OTJ training must pass four tests: teaches new knowledge/skills/behaviours, is directly relevant to the standard, takes place in normal working hours, and is not an excluded activity.
  - Excluded: initial assessment and onboarding, standalone English and maths, progress reviews, exams/on-programme testing, out-of-hours training, portfolio compilation, generic company induction.
  - For starts from 1 August 2025 each standard has a published minimum OTJ hours figure; no programme may fall below 187 hours after prior learning is deducted; minimum duration is 8 months. Earlier starts: 20% of normal hours capped at 30 hours/week (e.g. 278 hours for 12 months).
  - Planned hours must match across the apprenticeship agreement, training plan and ILR; the ILR planned figure is not later changed; actual hours are recorded at the end of the practical period and must match evidence; if actual < planned, a signed statement explaining the difference is required and actual must still meet the minimum.
  - The training plan is a three-way document signed and dated by provider, employer and apprentice, kept current, and cannot be merged with the apprenticeship agreement.
  - Evidence must be quantifiable in hours with specific dates and times; electronic evidence and digital signatures are acceptable if signatures are irrefutable and the original is unaltered; the provider remains responsible even when a subcontractor or employer delivers.
  - Active learning must occur at least every calendar month (or quarter, depending on delivery model); no OTJ can be recorded during a break in learning; on return, the plan and end dates are revised.
  - Failing the minimum can lead to 100% clawback of funding.
- AVETMISS treats an unfinished on-the-job component as "continuing activity" (code 70) rather than a fail (snippet-level) — [NCVER, Reporting a final outcome](https://www.ncver.edu.au/__data/assets/pdf_file/0029/3371177/Reporting-a-final-outcome.pdf).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| Host employer / workplace record | [MISSING] | legal name, registration no., sector, address, contacts, agreement/MoU dates, capacity (placements offered), safety/insurance check, status, blacklist flag |
| Workplace supervisor as external limited-scope user | [MISSING] | Spec has "guardian/sponsor" viewer only; supervisor must be able to *write* (approve entries, sign off) for assigned learners only |
| Placement (learner × employer × program) | [MISSING] | start/end, required hours or days, duration type, supervisor(s), schedule, status (proposed, confirmed, active, suspended, completed, terminated), termination reason, agreement document, stipend |
| Logbook entry | [MISSING] | date, start/end time, hours, activity (from list mapped to units), description, media evidence, learner declaration, supervisor decision (approved / needs review), decision time, comments; immutable after approval, corrections audited |
| Hours ledger: required vs planned vs logged vs approved, manual adjustment with reason | [MISSING] | Completion rule "minimum approved workplace hours" should be added to CRS-13 / CRD-03 options |
| Hours category classification (on-the-job, off-the-job, classroom, self-study) with eligibility flags | [MISSING] | |
| Milestone / task-book sign-off with signature and written summary | [MISSING] | |
| Workplace visit record by trainer/assessor | [MISSING] | planned/actual date, mode (on-site/remote), attendees, observations, safety check, actions, next visit date, signatures |
| Tripartite training plan / individual learning plan, versioned and signed by provider, employer, learner | [MISSING] | |
| Periodic progress review (learner + employer + provider) with template, targets, signatures | [PARTIAL] | SUP-01..03 support records are close but staff-only and not tripartite |
| Break in learning / pause with effect on end dates and hours | [PARTIAL] | ENR-05 has "suspended"; no planned-end-date recalculation |
| Reflective learning journal | [MISSING] | |
| Offline/mobile capture for workshops and worksites | [MISSING] | Not evidenced in fetched pages for OneFile; aXcelerate cites responsive apps. Low connectivity is my inference for South Asian training centres |

- The UK figures (187 hours, 8 months) are jurisdiction-specific and change by funding year; the system should store hour minimums as configurable program rules with effective dates, not constants.

### Gaps
- aXcelerate help-centre article returned HTTP 403; placement details rest on the search summary of that article.
- No source retrieved on South/Southeast Asian OJT rules (e.g. TESDA dual training/supervised industry learning hours, Bangladesh apprenticeship/industry attachment rules).
- No sourced detail on insurance/WHS checks for host employers.

## 3. Trainer and resource management

### Takeaway
Regulators require trainers and assessors to be credentialled and industry-current, and vendor systems enforce this by blocking assignment of trainers whose evidence has lapsed. The spec treats trainers only as users assigned to sessions; there is no trainer credential register, availability, room/equipment inventory, or clash detection.

### Cited Findings
- 2025 Outcome Standard 3.2: training and assessment is delivered by credentialled people with current skills and knowledge in training and assessment; Standard 3.3: by people with current industry skills and knowledge relevant to the training product (snippet-level) — [WA Outcome Standards – Registration Standards 2025](https://www.wa.gov.au/government/publications/outcome-standards-registration-standards-2025).
- ASQA publishes a "Trainer and assessor competencies" practice guide, and asks providers to show what training they give trainers/assessors on managing RPL and credit-transfer expectations (snippet-level) — [ASQA Practice Guide – RPL and Credit Transfer](https://www.asqa.gov.au/sites/default/files/2025-06/Practice%20Guide%20-%20Recognition%20of%20Prior%20Learning%20and%20Credit%20Transfer.pdf).
- aXcelerate Trainer Matrix (vendor-stated): manages trainer competencies; customisable reminder periods flag expiring trainer evidence; only trainers whose competencies are current can be assigned to a course; trainers can monitor their own evidence — [aXcelerate Trainer Matrix](https://www.axcelerate.com.au/features/trainer-matrix). Trainers upload evidence against qualifications or individual units they hold competency in (snippet-level) — [aXcelerate Trainer Portal](https://support.axcelerate.com.au/hc/en-gb/articles/360000915456-Trainer-Portal).
- aXcelerate workshops capture sponsor/client, trainer, venue contact and venue details, equipment required, catering and room-setup requirements (snippet-level) — [aXcelerate Trainer Portal](https://support.axcelerate.com.au/hc/en-gb/articles/360000915456-Trainer-Portal).
- India: institutes may hire certified trainers from the pool registered on Skill India Digital Hub; training providers register on SIDH and undergo desk assessment (snippet-level) — [NSDC FAQ](https://innovation.nsdcindia.org/faq).
- Bangladesh: BMET allocates approved courses to institutions and monitors delivery centrally through its LMS — [ILO, Overseas Employment Platform article](https://www.ilo.org/resource/article/registration-return-strengthening-overseas-employment-governance-bangladesh).
- Timetabling products in adjacent education sectors treat room double-booking and staff overlap as conflicts; some warn but allow override (Bromcom), others treat them as hard rules (snippet-level; not vocational-specific) — [Bromcom: manage conflicts](https://docs.bromcom.com/knowledge-base/how-to-manage-conflicts-in-wtimetable/); [Tribal EBS clash management](https://docs.ebs.tribalgroup.com/Content/Shape/Use%20Shape/Clash%20Management.htm).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| Trainer/assessor credential register | [MISSING] | credential type (teaching/assessor certificate, occupational certificate + level, licence, language-teaching certificate), issuer, number, issue/expiry date, evidence file, verified-by, status |
| Trainer × unit/course matrix (who may train / assess what) | [MISSING] | Rule: block or warn on assigning a trainer/assessor without current matching credential; audited override |
| Industry-currency and professional-development log for staff | [MISSING] | activity, hours, date, evidence; ties to CPD in section 8 |
| Expiry reminders at configurable lead times | [MISSING] | Reuse credential-expiry machinery (CRD-09) for staff credentials |
| Trainer availability, leave, max weekly load, substitution | [MISSING] | |
| Room/workshop/lab register with capacity, type, branch, safety limits | [MISSING] | SES-02 has free-text "location" and optional capacity only |
| Equipment/tool register and booking; maintenance/calibration dates; learner-to-workstation ratio | [MISSING] | |
| Consumables per practical session/batch (planned vs issued), cost per learner | [MISSING] | No source found; inference from workshop-based delivery |
| Clash detection: trainer, room, equipment, batch, learner double-booking; hard vs soft conflicts with override reason | [MISSING] | SES-05 only prevents duplicate recurrences |
| Capacity planning: seats per trade per intake, utilisation by room/trainer | [PARTIAL] | Batch capacity (ENR-02, ENR-07) exists; no resource-level capacity |
| Trainer-to-learner ratio rule for practical sessions | [MISSING] | No source found; inference |

### Gaps
- No VETtrak or Wisenet documentation surfaced; my search returned only school/university timetabling products. Resource-booking and clash-detection behaviour in vocational SMS products is therefore unsourced.
- The Credential Policy's actual credential lists were not retrieved.
- No source found for consumables/tool-crib management in TVET MIS; this row is inference only.

## 4. Admissions and intake

### Takeaway
Vocational and migration-oriented systems have a pre-enrolment pipeline (expression of interest → application → eligibility/skills scan → documents → selection → signed agreement → enrolment) with identity verification against national IDs and digitally signed onboarding forms. The spec starts at "invited/pending" enrolment and has no application, screening, document, agreement, fee or sponsor objects.

### Cited Findings
- OneFile "Enrol" (vendor-stated): publishes expression-of-interest forms on the provider's website; sends all required onboarding forms in one process; custom form builder; workflows controlling when each recipient gets forms with provider approvals; records digital signatures, timestamps and a full activity log; onboarded learners flow into the e-portfolio — [OneFile features](https://onefile.co.uk/features).
- OneFile "Validate" (vendor-stated): applicant viability check assessing suitability from prior knowledge; applicant self-rating with evidence; employer review of the skills scan; funding and duration adjustment — [OneFile features](https://onefile.co.uk/features).
- OneFile "Check" (vendor-stated, funder-data module): duplicate-learner check, address lookup, in-built validation at data entry, automatic Unique Learner Number retrieval, employer management with Companies House import, subcontractor management, evidence storage, export library of submitted funding data snapshots — [OneFile features](https://onefile.co.uk/features).
- Bangladesh OEP Aspirant Migrant Portal: registration with National ID verified through the government's central system; profile covers personal details, education, skills, language, work experience, certifications and banking; aspirants enrol in training and pre-departure orientation, apply for emigration clearance, search jobs and authorise agencies; online payments integrated at multiple stages; OTP-based authentication — [ILO, Overseas Employment Platform article](https://www.ilo.org/resource/article/registration-return-strengthening-overseas-employment-governance-bangladesh).
- BMET PDO intake documents (third-party guide): passport photocopy, work-visa photocopy, proof of own bank account, BMET registration copy; fee not stated; guide says BMET clearance-related fees were scrapped as of December 2024 and many TTC courses are free (unverified against an official circular) — [Wego guide to BMET PDO](https://blog.wego.com/bmet-pre-departure-orientation/).
- Nepal: male workers pay Rs700 for pre-departure orientation; the Foreign Employment Board covers the fee for female workers (2021 report) — [Kathmandu Post, 28 Mar 2021](https://kathmandupost.com/national/2021/03/28/pre-departure-orientation-training-providers-found-not-even-conducting-training-for-migrant-workers).
- India: candidate lifecycle on SIDH uses Aadhaar-based authentication (snippet-level) — [PIB release 2291102](https://www.pib.gov.in/PressReleasePage.aspx?PRID=2291102).
- England: prior learning recognised at initial assessment reduces the funding price as well as duration — [GOV.UK off-the-job training guidance](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| Intake / admission round per program-batch | [PARTIAL] | ENR-02 has enrollment window; no round, seat quota by category, or selection method |
| Public expression-of-interest and application form (configurable) | [MISSING] | Spec has invite-only + optional catalog |
| Applicant record distinct from learner; application statuses (draft, submitted, under review, shortlisted, test scheduled, interview scheduled, selected, waitlisted, offered, accepted, declined, rejected, withdrawn) | [MISSING] | ENR-05 has invited/pending/waitlisted/rejected only |
| Eligibility rules (age range, education level, prior certificate, language level, medical fitness, destination-specific criteria) with per-criterion pass/fail and override reason | [MISSING] | CRS-02 lists "prerequisites" as course metadata only |
| Entrance test / aptitude / language placement test linked to application | [PARTIAL] | Assessment engine exists (ASM-*) but is bound to enrolled learners |
| Interview scheduling, panel scoring sheet, ranked merit list | [MISSING] | |
| Document collection checklist per program: document type, mandatory flag, file, number, issue/expiry date, verification status, verifier, rejection reason | [MISSING] | See also section 6 readiness checklist |
| Identity verification against national ID; duplicate detection across applicants | [PARTIAL] | IMP-02 detects duplicates on import only |
| Enrollment agreement / training contract and consent forms with e-signature, version, timestamp | [MISSING] | |
| Fees: fee schedule, invoice, instalments, receipts, refunds, waivers | [MISSING] | Spec lists payments as an undecided product decision (§15 item 6) |
| Scholarships/stipends: award, conditions (e.g. attendance threshold), disbursement schedule, payment status, bank/mobile-wallet details | [MISSING] | |
| Sponsor / funder / referring agency (recruiting agency, employer, donor project, government scheme) linked to learner and batch; funded-seat quotas; per-funder reporting tags | [PARTIAL] | "Guardian/sponsor" role exists as a viewer; no funder entity, contract, or quota |
| Equity data for funder disaggregation (sex, age band, disability, ethnicity/region, returnee status) with restricted access | [PARTIAL] | ORG-07 custom fields with sensitivity flags |

### Gaps
- No vocational-specific source retrieved for entrance tests, interview scoring or merit lists (e.g. Bangladesh TTC admission circulars, TESDA scholarship programmes such as TWSP/STEP); those rows are inference.
- Wisenet/VETtrak agent and application modules not sourced.
- Stipend-disbursement rules for specific schemes (e.g. Bangladesh SEIP/ASSET, PMKVY) not retrieved.

## 5. Employment outcomes: placement tracking, employer database, job matching, tracer studies

### Takeaway
Government migration and skills platforms link the training record to employers, job demands and post-training status, and funders expect graduate follow-up at defined intervals. The spec stops at credential issuance; there is no employer, vacancy, placement or follow-up object.

### Cited Findings
- Bangladesh OEP: overseas employers register and submit job demands; Bangladesh missions verify employers and approve job offers; approved jobs become visible to BMET, agencies and aspirants; agencies can view verified employer profiles and the skilled-worker database; departures and arrivals are recorded at airports; migrants can update job details after joining work abroad and file complaints; returnees are flagged and stay in the skilled-workforce database; the platform provides data on skills supply and labour-market demand — [ILO, Overseas Employment Platform article](https://www.ilo.org/resource/article/registration-return-strengthening-overseas-employment-governance-bangladesh).
- India: PMKVY 4.0 is described (secondary source) as integrated with SIDH for end-to-end monitoring from enrolment to placement (snippet-level) — [National Skills Network explainer](https://nationalskillsnetwork.in/oldsite/pmkvy-4-0-explained-all-you-need-to-know-about-indias-flagship-skill-scheme).
- ILO/ETF/Cedefop publish "Carrying out tracer studies: Guide to anticipating and matching skills and jobs, Volume 6" as the reference method for graduate surveys in TVET — [ILO, Carrying out tracer studies](https://www.ilo.org/skills/areas/skills-training-for-poverty-reduction/WCMS_534331/lang--en/index.htm).
- ETF groups tracer indicators into objective (employment or further education, job-search duration, income) and subjective (job fits qualification level, tasks relate to field of study); notes a simple model of surveying six months after graduation on employment status at one time point; contrasts central vs decentralised approaches (a central body holding graduate contact details) (snippet-level) — [ETF, Introduction to tracer study](https://www.etf.europa.eu/sites/default/files/event/Introduction%20to%20tracer%20study_EN.pdf).
- TESDA statistics on enrolment and graduates are generated from T2MIS (snippet-level) — [TESDA 2024 TVET Statistics](https://www.tesda.gov.ph/Uploads/File/Planning2024/Annual%20Report/2024%20TVET%20STATISTICS.pdf).
- OneFile "Check" includes employer management with performance tracking by employer; "Engage" provides drop-out risk tracking with configurable metrics and risk bands (vendor-stated) — [OneFile features](https://onefile.co.uk/features).
- aXcelerate monitors apprentice sentiment to choose host employers (vendor-stated) — [aXcelerate Work-Based Learning](https://www.axcelerate.com.au/work-based-learning).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| Employer / recruiting-agency database | [MISSING] | name, type (domestic employer, overseas employer, recruiting agency), licence no. and expiry, country, sector, contacts, verification status, verifier, relationship history |
| Job demand / vacancy | [MISSING] | employer, occupation, destination country, positions, required qualification/unit set, language level, wage, contract length, demand-letter reference, approval status, validity dates |
| Job matching (graduate competencies + language score + documents ready vs vacancy requirements) | [MISSING] | |
| Placement / employment outcome record | [MISSING] | learner, employer, occupation, country, start date, wage, contract type, source (provider-arranged / self / agency), evidence (offer letter, contract, visa, payslip), verification method and date, status (offered, joined, left, returned) |
| Graduate follow-up / tracer waves at configurable intervals (e.g. 3, 6, 12 months) | [MISSING] | status (wage employed, self-employed, overseas employed, further training, unemployed-seeking, inactive, unreachable), income band, job-relevance and qualification-fit ratings, contact attempts log, response channel (SMS/phone/web) |
| Consent to post-training contact and data sharing with employers | [MISSING] | Needed by spec business rule 14 (data minimisation) |
| Placement and retention rates per batch/program/funder with documented formula and denominator | [MISSING] | RPT-08 already demands documented formulas; RPT-03 has no employment metrics |
| Post-departure / return status and grievance record | [MISSING] | Likely out of LMS core; integration boundary (§15 item 15) |

- The six-month single-time-point model is the minimal tracer design; funders often ask for more waves, so intervals should be configurable (inference; no funder rule sourced).

### Gaps
- No primary text for placement definitions/verification rules in any funder scheme (PMKVY placement proof, ADB/World Bank-financed Bangladesh skills projects, TESDA employment-rate studies) was retrieved.
- The ILO/ETF/Cedefop Volume 6 full text and ILO/World Bank/ADB TVET-MIS reports were not opened; indicator definitions are from an ETF slide deck summary only.

## 6. Pre-departure orientation and migrant-worker training

### Takeaway
Pre-departure orientation (PDO) is a short, mandatory, attendance-gated course whose certificate is a legal precondition for emigration clearance; regulators have added pre-registration cut-offs and biometric matching specifically to stop certificates being issued without attendance. Language tests (EPS-TOPIK, JFT-Basic) are external, scored, and time-limited, so the system must store external test results with validity dates. The spec has generic attendance and credential rules but no full-attendance gating with identity proof, no external-registry linkage, no document-readiness checklist, and no external test-score records.

### Cited Findings

**Regional framework**
- IOM's Comprehensive Information and Orientation Programme (CIOP), adopted through the Abu Dhabi Dialogue, defines four orientations along the migration cycle: pre-employment, pre-departure, post-arrival and pre-return (snippet-level) — [IOM CIOP](https://www.iom.int/ciop).
- The IOM PDO Regional Guide has three parts — regional guide of modules, the modules, and a management system covering needs assessment, institutional mandates, design and delivery, monitoring and evaluation, trainer training and accreditation, and policy; modules are organised by cross-cutting themes at levels starting with the personal (travel, health, family relationships) (snippet-level; full module list not retrieved) — [IOM PDO Regional Guide and Management System](https://www.iom.int/sites/g/files/tmzbdl486/files/documents/PDO%20Regional%20Guide%20and%20Management%20System.pdf).

**Bangladesh (BMET / TTC)**
- PDO is a mandatory three-day course at Technical Training Centres; BMET has 104 TTCs and 6 Institutes of Marine Technology (June 2026 parliamentary count as reported); booking is via the Overseas Employment Platform or the Ami Probashi app; topic blocks: registration/orientation briefing, destination-country laws and worker rights, culture/climate/daily life, health/safety/hygiene, financial planning and remittance, medical-check status and departure certificate; all three days must be attended to receive the certificate; the certificate can be looked up on the BMET training portal and is required for final clearance; returnees with prior experience in the same destination may be exempt (threshold not stated). Third-party guide, not an official circular — [Wego guide to BMET PDO](https://blog.wego.com/bmet-pre-departure-orientation/).
- BMET has distributed biometric fingerprint devices to TTCs, IMTs and DEMOs, and registration involves biometric enrolment (snippet-level, third-party) — [Wego guide to BMET registration](https://blog.wego.com/bmet-registration/).
- A BMET server fault left hundreds of aspiring migrants unable to collect mandatory PDO certificates (snippet-level) — [Dhaka Tribune](https://www.dhakatribune.com/bangladesh/384697/bmet-server-glitch-leaves-hundreds-of-migrant).
- BMET's LMS issues certificates through an approval chain (principal → Director General) and exposes them in the migrant's portal to agencies and employers — [ILO, Overseas Employment Platform article](https://www.ilo.org/resource/article/registration-return-strengthening-overseas-employment-governance-bangladesh).
- ILO has published a destination-specific pre-departure training module for Hong Kong and a trainer's manual for mandatory PDO in Bangladesh (titles only; content not read) — [ILO, pre-departure training module Hong Kong](https://www.ilo.org/dhaka/Whatwedo/Publications/WCMS_697539/lang--en/index.htm).

**Philippines (OWWA / DMW)**
- PDOS is mandatory for all overseas Filipino workers and run by OWWA; the country-specific version is a one-day orientation covering contract, country profile, health and safety, and financial literacy (snippet-level, secondary) — [Wise, PDOS requirements](https://wise.com/ph/blog/pdos-requirements).
- OWWA issues a certificate of attendance to participants who completed the seminar; an older regulation said PDOS should be held about two weeks before departure where possible (snippet-level; old regulation, currency unverified) — [Supreme Court E-Library (NAR 1993)](https://elibrary.judiciary.gov.ph/thebookshelf/showdocs/10/52410).
- PEOS is a separate, mandatory online pre-employment seminar; its certificate is generated on completion and printed for pre-employment processing (snippet-level) — [Jobstreet, PEOS online](https://ph.jobstreet.com/career-advice/article/take-the-pre-employment-orientation-seminar-peos-online); [Rappler](https://www.rappler.com/move-ph/balikbayan/news/136607-preemployment-seminar-mandatory-ofws).

**Nepal**
- Pre-departure orientation has been mandatory since 2004 (snippet-level) — [Migration Policy Institute brief](https://www.migrationpolicy.org/research/strengthening-pre-departure-orientation-programmes-indonesia-nepal-and-philippines). The updated curriculum is 12 hours over two days (previously 10 hours), adding physical/mental health and accident-reduction content — [Kathmandu Post, 7 Feb 2021](https://kathmandupost.com/national/2021/02/07/workers-preparing-to-go-abroad-to-get-updated-training-from-this-week).
- Control rules (2021 report) — [Kathmandu Post, 28 Mar 2021](https://kathmandupost.com/national/2021/03/28/pre-departure-orientation-training-providers-found-not-even-conducting-training-for-migrant-workers): providers must enter candidates in the Foreign Employment Information Management System (FEIMS) by 1:00 pm the day before training; candidates attend in person the next day; the final labour permit is issued only after orientation records match; orientation and biometric details must also match at the airport Labour Desk. Inspections of 15+ institutes found most not conducting sessions, some with no classroom, some staging fake trainees; providers had colluded with recruiters to issue certificates without training, and the system could not detect the upload location. 160 private providers were registered.

**Sri Lanka**
- An older research report says Sri Lanka provides two to three weeks of compulsory pre-departure training for female domestic workers combining household skills (dated; currency unverified, snippet-level) — [Univ. of Sussex/Dhaka report](https://assets.publishing.service.gov.uk/media/57a08bc8e5274a27b2000d59/Information_Campaigns_and_Pre_Departure_Training.pdf). SLBFE provides training and pre-departure preparation and publishes EPS-TOPIK notices (snippet-level) — [SLBFE EPS-TOPIK notice](https://www.slbfe.lk/wp-content/uploads/2024/02/epstopik2024.pdf).

**Language tests**
- JFT-Basic: computer-based; 200–250 points is judged A2.2 (A2); used for "Specified Skilled Worker (i)" and "Employment for Skill Development" statuses; results available immediately after the test; until July 2026 it measured only A2.2, and from August 2026 it also assesses A1 and A2.1 — [Japan Foundation, About the JFT-Basic](https://www.jpf.go.jp/jft-basic/e/about/index.html); [Japan Foundation notice](https://www.jpf.go.jp/jft-basic/e/notice/).
- EPS-TOPIK: a pass is valid for two years from results announcement; selection is norm-referenced with no single fixed cut-off; passing confers roster eligibility, not a job offer (third-party guide; verify against eps.go.kr) — [SeoulStart EPS-TOPIK guide](https://seoulstart.com/guides/eps-topik-guide).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| Short mandatory course with fixed session set and per-session attendance | [IN SPEC] SES-06, CRS-13 | |
| Certificate gated on attendance threshold | [IN SPEC] CRD-03 | Needs explicit "100% of sessions / minimum hours" mode and make-up session handling |
| Pre-registration cut-off (roster locked N hours before session; late additions need audited override) | [MISSING] | Directly addresses Nepal's observed fraud pattern |
| Attendance identity proof: biometric/device/QR/geo-tagged check-in and check-out, capture device and location stored, mismatch flags | [PARTIAL] | ASM-26 treats biometrics as optional for *exams*; SES-06/07 are manual marks. Privacy/consent decisions required |
| Anti-fraud controls: provider cannot issue certificate without device-captured attendance; anomaly reports (sessions with no venue, 100% identical timestamps); surprise-inspection record | [MISSING] | |
| Curriculum templates per destination country and occupation (generic PDO + country module + occupation module + language) | [PARTIAL] | CRS-10 templates; no destination/occupation dimension on program or learner |
| Learner migration profile: passport no./expiry, destination country, occupation, recruiting agency, employer/demand reference, visa status, national registration no. (e.g. BMET), planned departure date | [MISSING] | |
| Document-readiness checklist with expiry tracking (passport, visa, contract, medical fitness, police clearance, bank account, registration card, PDO certificate, skill certificate, language score) and overall "departure-ready" status | [MISSING] | |
| External test/exam result record: test name, level, score, date, result reference, validity/expiry, evidence file, verification status | [MISSING] | Needed for EPS-TOPIK (2-year validity), JFT-Basic, JLPT, trade tests |
| Language course tracking by CEFR/JLPT-style level with mock tests mapped to external test sections | [PARTIAL] | Achievable with courses + assessments; no level scale object |
| Certificate approval chain and regulator-registry number / push to external registry; QR verification | [PARTIAL] | CRD-05/07 public verification exists; no external registry ID, API hand-off, or multi-step approval |
| Certificate validity window relative to departure and exemption rules for returnees | [PARTIAL] | CRD-09 expiry exists; exemption/RPL-style waiver missing |
| Resilience: offline/queued certificate issuance and printable fallback when central system is down | [MISSING] | Motivated by the reported BMET outage |
| Post-arrival / pre-return orientation stages (CIOP) | [MISSING] | Probably future scope |
| Gendered/sponsored fee rules (e.g. fee waived for women) | [MISSING] | Ties to section 4 fee waivers |

- The spec's own caution (§1, CRD-12) against implying government recognition is especially relevant here: a provider-issued PDO certificate is only meaningful if recorded in the regulator's system, so the product needs an explicit "regulator-recorded: yes/no + reference" field rather than branding.

### Gaps
- No official BMET circular retrieved: PDO duration, full-attendance rule, biometric attendance and certificate validity rest on a travel-site guide; biometric *attendance* (as opposed to biometric registration) for Bangladesh PDO is unconfirmed.
- Validity period of PDOS/PEOS certificates: not found.
- Indonesia (BP2MI/KP2MI OPP) duration and rules: nothing found. Sri Lanka current SLBFE training durations and any NVQ Level 3 requirement for domestic workers: not confirmed.
- IOM PDO Background Report and Regional Guide PDFs could not be parsed; the module list and country comparison table are missing.
- Japan SSW skills-test requirements, JLPT level rules, and official EPS-TOPIK rules (eps.go.kr) not retrieved.
- Typical longer skills courses for migrants (e.g. housekeeping training durations in Bangladesh) not sourced.

## 7. Compliance and regulator reporting

### Takeaway
Regulator and funder reporting is a file/data-standard problem (fixed code sets, validation before submission, snapshot of what was submitted) plus explicit retention clocks that differ by record type. The spec has generic CSV/PDF exports and "configurable retention" but no statutory export formats, validation runs, submission snapshots, or record-type retention schedules.

### Cited Findings
- AVETMISS: data is submitted as NAT files; NCVER validation software flags errors that must be cleared; Release 8.0 removed fields obtainable from the national register, with supplementary "A" files for providers that still need them; certain file combinations are invalid; state training authorities publish their own variants (snippet-level) — [NCVER sample AVETMISS 8 NAT files](https://ncver.edu.au/rto-hub/avetmiss-validation-software-avs/sample-avetmiss-8-nat-files); [NCVER supplementary 'A' files](https://ncver.edu.au/rto-hub/avetmiss-validation-software-avs/sample-avetmiss-8-nat-files/supplementary-a-files).
- Retention (Australia): RTOs must keep a register of AQF qualifications and statements of attainment issued and retain records of issued AQF certification documentation for 30 years; the 30-year requirement was retained in the 2025 Registration Standards (snippet-level) — [ASQA, records of AQF certification documentation](https://asqa.gov.au/node/1761); [WA Fact sheet: Records Management](https://www.wa.gov.au/government/publications/fact-sheet-records-management-0).
- Under the 2025 Standards, systems must retain all assessments submitted by a student for at least two years after the student completed the training product; disposing earlier is a listed compliance risk; government-funded contracts may require longer retention (snippet-level) — [ASQA Practice Guide – Integrity of Nationally Recognised Training Products](https://www.asqa.gov.au/sites/default/files/2025-10/Practice%20Guide%20-%20Integrity%20of%20Nationally%20Recognised%20Training%20Products.pdf).
- England: planned hours are fixed at start on the ILR and actual hours recorded at the end; evidence must carry dates and times; auditors check volume and eligibility, not teaching quality; non-compliance can mean 100% funding clawback — [GOV.UK off-the-job training guidance](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2).
- OneFile "Check" (vendor-stated) produces XML exports for the Submit Learner Data service, shows only fields relevant to each funding model, validates during data entry, flags Funding Information Service errors/warnings, keeps an export library of snapshots of submitted data, and migrates continuing learners into the new funding year automatically — [OneFile features](https://onefile.co.uk/features).
- Nepal: the regulator's FEIMS requires provider data entry by a daily cut-off and cross-matches training records at permit issuance and at the airport — [Kathmandu Post, 28 Mar 2021](https://kathmandupost.com/national/2021/03/28/pre-departure-orientation-training-providers-found-not-even-conducting-training-for-migrant-workers).
- Philippines: T2MIS is the official report-monitoring system for training and assessment (snippet-level) — [TESDA Circular 002-2017 (copy)](https://www.scribd.com/document/459631452/TESDA-CIRCULAR-002-2017-pdf).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| CSV/PDF exports with authorisation and audit | [IN SPEC] RPT-04..07 | |
| Configurable regulator/funder report templates with fixed code-set mappings (outcome codes, funding source, delivery mode, demographics) | [MISSING] | Must be pluggable per jurisdiction; do not hard-code AVETMISS |
| Pre-submission validation run with row-level errors/warnings | [MISSING] | IMP-02 does this for imports only |
| Submission snapshot register (what was sent, to whom, period, file hash, who, when; resubmission history) | [MISSING] | |
| Reporting-period lock / year-end rollover of continuing learners | [MISSING] | |
| Funder/donor indicator reports (enrolled, completed, assessed, certified, placed; disaggregated by sex, age, disability, region) per project/contract | [MISSING] | RPT-02 filters lack funder and demographic dimensions |
| Statutory attendance threshold per program with warning levels and regulator-specific rule (percent, hours, or all sessions) | [PARTIAL] | CRD-03 allows a threshold; no warning workflow or hours basis |
| Retention schedule by record type (e.g. certification register 30 years; assessment evidence ≥ 2 years after completion; funder-contract overrides) with legal hold and disposal log | [PARTIAL] | AUD-05, CMP-09, SUP-05 say "configurable"; no per-type clocks, triggers, or disposal evidence |
| Register of certificates issued (immutable, exportable) | [PARTIAL] | `credentials` + `credential_events`; not framed as statutory register |
| Audit evidence pack per learner/batch (enrolment docs, attendance, assessment evidence, verifier records, certificate) exportable in one bundle | [MISSING] | |
| Complaints and appeals register | [PARTIAL] | ASM-23 covers grade appeals only |
| Subcontractor / partner-provider delivery tracking | [MISSING] | |
| Regulator API integration (push rosters before session, push certificates) | [MISSING] | §15 item 15 flags as open decision |

- The earlier "six months" assessment-retention figure commonly quoted for Australian RTOs appears to be superseded: the sources found state two years after completion under the 2025 Standards. My search returned no six-month reference.

### Gaps
- ASQA FAQ on whether validation evidence follows the two-year or five-year clock: question seen, answer not retrieved.
- Statutory attendance thresholds for specific schemes (e.g. minimum attendance percentages under Bangladesh, Indian or Philippine programmes) were not found; only "attend all three days" for BMET PDO (third-party source).
- Record-retention rules for Bangladesh, Philippines, India, UK were not researched.
- No ILO/World Bank/ADB TVET-MIS indicator framework was retrieved.

## 8. Corporate-LMS compliance and workforce features: mandatory training, recertification, CPD/CEU, skills matrices, TNA

### Takeaway
Recertification is a recurring obligation tied to a person and role, not a one-off course completion; real products struggle with it, so rules must be explicit. The spec has credential expiry but no recurrence, auto-reassignment, CPD ledger, skills matrix, or training-needs analysis.

### Cited Findings
- Automated recertification means tracking each person's renewal date per course and re-assigning training before it lapses; a system that only reports completions does not track recertification (vendor blog) — [Coggno](https://coggno.com/blog/automated-recertification-tracking-compliance-lms-lapsed-training/).
- Expiry logic should be role-based rather than purely calendar-based, and a course-content update should be able to trigger recertification; most organisations run skills, compliance and certification in separate systems and benefit from a single learner record (trade article, snippet-level) — [eLearning Industry](https://elearningindustry.com/lms-for-corporate-training-and-certification).
- User-reported failures in a major LMS: learners not automatically re-enrolled before expiry, not flagged overdue after a certificate lapsed, admins manually archiving and re-enrolling; a three-month recertification window with automatic recertification could not be configured, so validity was changed user by user (community threads, snippet-level) — [Docebo community: re-enrolment issues](https://community.docebo.com/docebo-superadmins-46/certifications-retraining-issues-with-re-enrollments-for-annual-compliance-16018); [Docebo community: recertification issue](https://community.docebo.com/product-q-a-7/recertification-issue-4900).
- Totara documents recertification cycles as a distinct concept with an expiry and a recertification path (snippet-level) — [Totara, recertification cycles](https://totara.com/articles/recertification-cycles/).
- Renewal records should include CEU/CPD credits with category and number (vendor blog, snippet-level) — [Thinkific, certification tracking](https://www.thinkific.com/blog/certification-tracking-software/).
- A vendor blog suggests skills-gap analysis on 5–10 priority skills, reassessed at least twice a year (suggestion, not a standard) — [TalentLMS](https://www.talentlms.com/blog/skills-vs-certificates/aff:GUIALMS).
- In vocational regulation the same pattern applies to people and certificates: TESDA NC/COC valid five years with renewal on evidence of practice (snippet-level) — [Edukasyon.ph FAQs](https://www.edukasyon.ph/blog/faqs-on-tesda-national-certificates); trainer evidence expiry reminders and assignment blocking — [aXcelerate Trainer Matrix](https://www.axcelerate.com.au/features/trainer-matrix).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| Credential expiry status | [IN SPEC] CRD-09 | |
| Validity rule on the credential template (fixed date, N months from issue, end of calendar year) | [PARTIAL] | Expiry exists; rule types not specified |
| Recertification cycle: window opens N days before expiry, auto-assignment/enrolment into refresher, due date, states (current, due, overdue, expired, lapsed), grace period, shortened refresher path vs full retake | [MISSING] | |
| Assignment by audience rule (role, job title, branch, destination, employer) for mandatory training; new joiners auto-assigned | [MISSING] | COM-01 audiences exist for announcements only |
| Compliance dashboard: percent current/due/overdue by team, branch, employer | [MISSING] | |
| Escalating reminders to learner, manager, employer | [PARTIAL] | COM-05 notifications; no escalation or manager role |
| Content-version-triggered re-certification | [MISSING] | CRS-09 versioning could drive it |
| CPD/CEU ledger: activity, provider, category, hours/credits, date, evidence, verification, period targets, carry-over | [MISSING] | Applies to staff (trainer currency) and learners |
| External/prior training record upload with approval | [MISSING] | Overlaps with RPL/credit transfer |
| Skills matrix: person × competency × proficiency level, required vs actual per role, gap list | [PARTIAL] | Competency results exist per learner (CMP-06); no role profiles or matrix view |
| Training needs analysis: gap → recommended course → plan → budget/approval | [MISSING] | |
| Line-manager / employer-supervisor role with team view | [MISSING] | Related to workplace supervisor in section 2 |

### Gaps
- Evidence here is mostly vendor blogs and community threads; no independent standard for recertification behaviour was found.
- No specific sources on skills-matrix or TNA feature design, or on CPD schemes for TVET trainers in South/Southeast Asia.

## 9. Learner e-portfolios, evidence portfolios, and digital signatures on assessment records

### Takeaway
E-portfolio systems treat evidence as reusable items mapped to many criteria, with a learner-curated showcase for external assessors, and they capture signed, timestamped declarations from learner, assessor, verifier, and employer. UK guidance accepts digital signatures only if irrefutable and the signed original is unaltered. The spec stores private evidence files and audit history but has no portfolio object, declarations, or signature/tamper-evidence requirements.

### Cited Findings
- OneFile (vendor-stated): evidence capture of documents, video and images tagged to competencies; learning journal; portfolio showcase for external sharing including end-point assessment; gap analysis against criteria; learner scorecard with self-assessment; archiving of past learners' data and portfolios — [OneFile features](https://onefile.co.uk/features).
- OneFile assessments carry a declaration section signed by assessor and IQA; a vendor case study says units are signed off once signed by assessor and learner (snippet-level) — [OneFile support: sampling an assessment](https://support.onefile.co.uk/support/solutions/articles/76000033958-sampling-an-assessment).
- OneFile Enrol records digital signatures, timestamps and a full activity log for onboarding forms — [OneFile features](https://onefile.co.uk/features).
- aXcelerate: logbook evidence builds a digital skills portfolio mapped to qualification requirements; supervisor sign-off uses a written summary and digital signature; a complete milestone record can be exported (vendor-stated) — [aXcelerate Work-Based Learning](https://www.axcelerate.com.au/work-based-learning).
- England: electronic evidence including digital signatures is acceptable if the signatures are irrefutable and the original has not been altered; the training plan must be signed and dated by provider, employer and apprentice — [GOV.UK off-the-job training guidance](https://www.gov.uk/government/publications/apprenticeships-off-the-job-training/apprenticeship-off-the-job-training-guidance--2).
- TESDA provides a self-assessment guide specifically for portfolio assessment, i.e. portfolio is a recognised assessment route (snippet-level) — [TESDA SAG – Portfolio Assessment](https://tesda.gov.ph/Downloadables/SAG%20-%20Portfolio%20Assessment.pdf).
- India links certifications to DigiLocker (a government document wallet) (snippet-level) — [PIB release 2100847](https://pib.gov.in/PressReleasePage.aspx?PRID=2100847). Bangladesh's OEP shows approved certificates in the migrant's own portal for employers and agencies to see — [ILO, Overseas Employment Platform article](https://www.ilo.org/resource/article/registration-return-strengthening-overseas-employment-governance-bangladesh).
- Australia requires submitted assessments to be retained at least two years after completion, which constrains portfolio deletion (snippet-level) — [ASQA Practice Guide – Integrity of Nationally Recognised Training Products](https://www.asqa.gov.au/sites/default/files/2025-10/Practice%20Guide%20-%20Integrity%20of%20Nationally%20Recognised%20Training%20Products.pdf).

### Inferences
| Capability | Status | Suggested fields / rules |
|---|---|---|
| Private evidence files with retention | [IN SPEC] CMP-09, RES-08 | |
| Evidence item metadata: type (observation, product, photo/video, witness testimony, third-party report, Q&A record, certificate), captured-at, captured-by, location/context, authenticity declaration | [PARTIAL] | File metadata only (RES-08) |
| One evidence item mapped to many criteria/units; coverage (gap) view | [MISSING] | |
| Learner-owned portfolio view across courses and enrolments, with curated showcase share link (expiring, revocable, scoped) | [MISSING] | CRD-07 shares credentials only |
| Portfolio export bundle (PDF/ZIP with index and mapping) for external assessor or employer | [MISSING] | |
| Signed declarations on assessment decisions: learner ("my own work"), assessor, internal verifier, workplace supervisor/witness | [MISSING] | CMP-03 records assessor identity, not a signature act |
| Signature record: signer identity and role, authentication method at signing (re-auth/OTP), timestamp, IP/device, hash of the exact record version signed, signature image optional | [MISSING] | Supports the GOV.UK "irrefutable / unaltered original" test; legal weight per jurisdiction must be confirmed |
| Record lock after signing; amendment creates a new version requiring re-signature | [PARTIAL] | Business rules 4–5 (historical integrity, finality) give the principle; signing not covered |
| Signature by people without accounts (supervisor/witness via expiring link) and for low-literacy users (thumbprint/assisted capture) | [MISSING] | Inference for the target context; no source |
| Portability: Open Badges 3.0, national wallet/registry linkage | [PARTIAL] | CRD-11 covers Open Badges; no wallet/registry linkage |
| Portfolio retention beyond enrolment and learner access after completion | [PARTIAL] | CRD-06 keeps credentials accessible; evidence access post-completion unspecified |

### Gaps
- No source retrieved on legal status of electronic signatures for training records in Bangladesh, the Philippines, India or Australia; only the English funding-guidance test is sourced.
- Smart Assessor, Bud and Aptem portfolio features not researched; OneFile offline-app and EQA-access features were not confirmed on the fetched page.
- No source on plagiarism/authenticity tooling beyond OneFile listing a Turnitin integration.

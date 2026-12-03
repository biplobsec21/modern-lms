# Learner engagement, AI, mobile/offline, live learning, and commerce features for an LMS requirements spec (state of practice 2025–2026)

Reader notes

- Baseline spec read: `/Users/tuktakkaj/Herd/LMS/learning-management-platform-requirements.md`. It already covers courses, batches, sessions/attendance (manual + meeting URL), question banks, practical competency, certificates/Open Badges, notifications, audit. It lists payments, forum/DM, proctoring, and marketplace only as owner decisions (section 15) and has nothing on AI, gamification, offline/mobile apps, surveys, similarity checking, or learner tools.
- Tier labels used in "Suggested requirements": **[TS]** table stakes, **[CD]** common differentiator, **[EM]** emerging.
- Evidence labels: "vendor-reported" = unaudited company figure. "Search-summary level" = I saw the claim in a search result summary and did not open the primary page; verify before quoting. "Not re-fetched" = well-known paper cited by DOI from prior knowledge, not opened this session.
- Dates: today is 2 Dec 2026. Several Instructure dates below (free-access windows ending 30 Jun / 30 Sep 2026) have now passed; I could not confirm post-September status.

## 1. AI in LMS (2025–2026): what vendors ship, and with what guardrails

### Takeaway
By 2026 every major LMS ships generative AI, and the pattern has converged: staff-side authoring aids (quiz/rubric/course generation, summaries, translation, accessibility fixes) are bundled as baseline, while learner-facing tutors, AI grading assistance, and agents are paid tiers, opt-in, and human-approved. Independent evidence says guard-railed, course-grounded tutors can help and unrestricted chat can harm learning; AI-writing detectors are unreliable and biased enough that several universities have switched them off.

### Cited Findings

**Canvas / Instructure (IgniteAI)**
- As of the April 2026 showcase Instructure split Canvas into Core / Plus / Next tiers. Core (all customers, live): IgniteAI Summaries (discussions), Search (courses), Translations (discussions, inbox, announcements), Question Authoring Assistance (quizzes), Accessibility Remediation in the course accessibility checker. Plus (live): Insights for Discussions, Rubric Generator, Grading Assistance for SpeedGrader. Next (live): IgniteAI Agent for instructors/admins, "Ask Your Data" for admins. Study Tools for learners (generated flashcards and practice quizzes) was "coming in May" 2026 as an opt-in feature option for Canvas Next. — [Instructure blog, April 2026 showcase](https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase); [Study Tools feature overview](https://community.instructure.com/en/discussion/665991/igniteai-study-tools-feature-overview)
- Premium features were free until 30 Jun 2026 (US) / 30 Sep 2026 (worldwide), after which Grading Assistance requires Canvas Plus and the Agent requires Canvas Next. — [Instructure community, Canada rollout](https://community.instructure.com/en/discussion/666340/igniteai-features-coming-to-canada)
- Guardrails: "admins and educators remain in control of how each AI feature is enabled"; Instructure states it does not train models on institutional or student data without explicit consent; each feature has an "AI Nutrition Facts" label listing model used, data accessed, and privacy handling. Search-summary level for the consent wording. — [Instructure IgniteAI page](https://instructure.com/igniteai); [AI Nutrition Facts post](https://community.canvaslms.com/t5/Artificial-Intelligence-in/AI-Nutrition-Facts-Making-Informed-Decisions-About-Your-AI-Tools/ba-p/610437); [Dec 2025 press release](https://www.nasdaq.com/press-release/instructure-delivers-safe-simple-ai-promise-igniteai-and-major-ecosystem-updates-2025)

**Moodle (AI subsystem, 4.5 → 5.x)**
- Architecture: "providers" (connection to a model) and "placements" (where AI appears in the UI) are separate plugin types that only talk through a central manager, so the model vendor can be swapped. Core providers: OpenAI, Azure AI; DeepSeek added in 5.1; Ollama (self-hosted/local models) listed in current docs. Multiple provider instances can be ordered for fallback. — [Moodle dev docs 5.1](https://moodledev.io/docs/5.1/apis/plugintypes/ai); [AI providers](https://docs.moodle.org/501/en/AI_providers); [AI subsystem](https://docs.moodle.org/501/en/AI_subsystem)
- Actions shipped in core: Generate text and Generate image (in the text editor), Summarise text and Explain text (course assistance on any course page). All placements are disabled by default; each action is a separate capability that can be prevented per role site-wide or per course; in 5.1 teachers can switch AI tools on/off per course and choose tools per activity; users must accept an AI usage policy once before first use. — [Moodle AI placements docs](https://docs.moodle.org/501/en/AI_placements)

**Blackboard / Anthology**
- AI Design Assistant generates course structure and content; models come from Microsoft Azure OpenAI and Anthology states it is not involved in training them. "AI Design Assistant for Documents" (layout suggestions, royalty-free images, suggested knowledge checks) was slated for July 2025. "AI Conversations" gives learners a guided dialogue activity. AVA grading tools suggest feedback with instructors keeping "full oversight of AI-suggested responses before sharing". Search-summary level. — [Boston University Blackboard AI page](https://www.bu.edu/excellence/programs/academictech/blackboard/ai/); [Blackboard news](https://www.blackboard.com/news/anthology-unveils-next-generation-ai-and-immersive-learning-innovations-in-blackboard)

**D2L Lumi**
- Lumi generates quiz questions, content and assignment ideas; 2025 additions: Lumi Feedback (drafts text and rubric feedback from the instructor's own notes), Study Support (recommendations based on quiz performance), Insights (quiz-behaviour analytics), Lumi Tutor for students. Instructors "preview, refine and approve" outputs before learners see them. A Lumi Assistant (agent for admin/instructional workflows) was in beta and requires explicit approval before completing an action. — [Campus Technology, Aug 2025](https://campustechnology.com/Articles/2025/08/14/D2L-Lumi-AI-Updates-Add-Personalized-Study-Supports.aspx); [D2L newsroom, Lumi Assistant beta](https://www.d2l.com/newsroom/new-d2l-lumi-assistant-beta-helps-simplify-complex-administrative-and-instructional-workflows/)

**Docebo**
- AI Creator (structured courses, assessments, learning paths from source material) made available to all customers at Inspire 2025; AI Virtual Coaching is a scenario-based role-play simulator, with video avatars and prompt-to-scenario added January 2026; billed on consumption credits spent only when learners run simulations; one-on-one scenarios only. "Harmony" is an agentic co-pilot for learning operations (shipping status of third-party integrations unconfirmed). A Docebo MCP server is listed as GA. — [BusinessWire, Docebo Inspire 2025](https://www.businesswire.com/news/home/20250408521985/en); [Docebo What's New Jan 2026](https://www.docebo.com/whatsnew/2026-january/); [Docebo community Q&A](https://community.docebo.com/product-q-a-7/q-a-january-2026-what-s-new-in-docebo-15369)

**Coursera**
- Coach (tutor grounded in course content), Role Play and Dialogue activities (voice-enabled practice with AI personas), Course Builder, AI dubbing (launched April 2025, 300+ courses in five languages). Vendor-reported: Coach users are about 9.5% more likely to pass quizzes first time and complete 11.6% more items per learning hour; Course Builder cut median course creation time by 87%. — [Coursera blog](https://blog.coursera.org/new-ai-powered-innovations-on-coursera); [BusinessWire, Coach award](https://www.businesswire.com/news/home/20250623615727/en)
- A University of London team reported role-play simulations as effective and well-liked for applied skills, but limited its use of AI dubbing and AI course building over UK data-protection and ethical concerns. — [University of London Online Learning blog, Mar 2026](https://onlinelearning.london.ac.uk/2026/03/20/persistence-in-moocs/)

**Khanmigo**
- Learner/family plan about $4/month or $44/year; teacher tools free; district pricing on request. Search-summary level. — [Khanmigo pricing](https://khanmigo.ai/pricing)

**Independent evidence on AI tutoring**
- Harvard physics RCT (Kestin et al., Scientific Reports 2025): a purpose-built, course-specific AI tutor produced a median post-test of 4.5 vs 3.5 for in-class active learning (pre-test median 2.75), i.e. more than double the median gain, in less time, with higher reported engagement. Single course, selective university. — [Harvard SERL publication page](https://serl.fas.harvard.edu/publication/ai-tutoring-outperforms-class-active-learning-rct-introducing-novel-research-based); [paper, PMC](https://pmc.ncbi.nlm.nih.gov/articles/PMC12179260/)
- Turkey high-school maths field experiment (Bastani et al., PNAS 2025, ~1,000 students): a plain ChatGPT-style interface raised practice scores 48% but lowered unassisted exam scores 17% versus control; a tutor with hint-only prompts raised practice scores 127% and left exam scores equal to control. Tutor users still believed they had done better. — [SSRN preprint](https://papers.ssrn.com/abstract=4895486); [Wharton summary](https://knowledge.wharton.upenn.edu/article/without-guardrails-generative-ai-can-harm-education)
- Nigeria (Edo State) World Bank RCT: six weeks of teacher-supervised after-school sessions using a general chatbot with structured prompts; authors report gains equal to roughly 1.5 years of typical learning. Evaluated by the implementing team; a related World Bank/IZA review notes results across West African trials are mixed. — [World Bank publication](https://openknowledge.worldbank.org/entities/publication/15e1ff08-15ae-4f7a-b2a8-d146e6c113ee/full); [World Bank blog](https://blogs.worldbank.org/en/education/From-chalkboards-to-chatbots-Transforming-learning-in-Nigeria); [IZA DP 19025](https://docs.iza.org/dp19025.pdf)

**AI-writing detection**
- Liang et al. (Patterns, 2023): seven detectors flagged an average of 61.3% of TOEFL essays by non-native English writers as AI-generated while rarely flagging native-speaker essays. Not re-fetched. — [Liang et al.](https://doi.org/10.1016/j.patter.2023.100779)
- Weber-Wulff et al. (2023): none of 14 detectors tested, including Turnitin, exceeded 80% accuracy. Not re-fetched. — [Weber-Wulff et al.](https://doi.org/10.1007/s40979-023-00146-z)
- University of Waterloo discontinued Turnitin AI detection in September 2025 citing unreliability, bias against non-native English writers, and cost; its own testing saw human-written text flagged as 100% AI more than once. — [University of Waterloo](https://uwaterloo.ca/associate-vice-president-academic/discontinuing-use-ai-detection-functionality-turnitin)
- UK: three of four AI-misconduct case summaries published by the student ombudsman (OIA) in July 2025 involved international or second-language students. — [HEPI, July 2026](https://www.hepi.ac.uk/2026/07/20/catching-the-wrong-students-ai-detection-international-students-and-the-fairness-crisis-in-uk-universities/)
- Turnitin's alternative direction is "Clarity": students draft inside a tracked writing space; instructors see paste events, writing time, and draft playback, and can set a per-assignment AI-use policy. It does not itself detect AI text; paid add-on; assistant is English-only. — [Turnitin press release](https://in.turnitin.com/press/turnitin-delivers-turnitin-clarity); [Griffith University help](https://www.griffith.edu.au/vle-help/student/assessment/turnitin-clarity)

**At-risk prediction**
- Evaluation of Wisconsin's statewide dropout early-warning system: predictions rank students accurately, but the effect on graduation is noisy and "no impact" cannot be ruled out; the authors question whether individual risk scores add value over simpler targeting. — [Perdomo et al., arXiv 2304.06205](https://arxiv.org/pdf/2304.06205.pdf)
- Education Week reports an urban-district study where flagged high-income chronically absent students improved attendance but lower-income students did not. Search-summary level. — [Education Week, Feb 2024](https://edweek.org/leadership/most-schools-have-early-warning-systems-how-well-do-they-work/2024/02)

**Policy**
- UNESCO's 2023 guidance on generative AI in education calls for human agency, inclusion and equity, regulation including age limits, and obligations on providers. — [UNESCO guidance (EU School Education Platform listing)](https://school-education.ec.europa.eu/en/insights/publications/guidance-generative-ai-education-and-research)

### Inferences
- The vendor guardrail pattern is consistent enough to write as requirements: off by default; enabled per tenant, then per course, then per role; provider-agnostic; user-facing disclosure and one-time policy acceptance; human approval before anything AI-drafted reaches a learner or a gradebook; no training on tenant data; per-feature disclosure of model and data used.
- Moodle documents no AI usage report on the pages I read, and Instructure's posts do not describe output review workflows. Logging of prompts/outputs and cost metering are therefore a place where this spec can be stricter than the market.
- For low-end-phone, low-literacy learners, the highest-value and lowest-risk AI features are probably translation, captions/transcripts, summarise/explain-in-simpler-words, and staff-side question drafting. A free-chat tutor carries the Bastani risk and a token cost per learner.
- Suggested requirements:
  - **[TS]** AI features shall be disabled by default and enabled per organization, with further per-course and per-role switches; the platform shall function fully with AI off.
  - **[TS]** The AI layer shall be provider-agnostic (configurable provider per organization, including a self-hosted option) and shall contractually and technically prevent tenant data being used to train third-party models.
  - **[TS]** Every AI-generated artefact (question, rubric, summary, feedback draft, translation) shall be labelled as AI-generated, stored as a draft, and require an authorised human to review and publish; AI shall never write a final grade, competency decision, or certificate without human confirmation.
  - **[TS]** Staff-side generation: draft quiz questions (with answer key and rationale) from selected course material into the question bank as unpublished items; draft rubrics; draft course outlines.
  - **[TS]** Log each AI call (user, feature, course, provider/model, token count, timestamp; prompt/output retention configurable) and expose per-tenant usage and quota reports; enforce per-tenant and per-user rate limits and spend caps.
  - **[CD]** Learner "summarise / explain this / translate this" on lesson content; machine captions and transcripts for video with human edit.
  - **[CD]** Course-grounded tutor/Q&A that answers only from the enrolled course's material with citations to the lesson, defaults to hints rather than final answers on graded work, is disabled inside exam attempts, and lets teachers read transcripts.
  - **[CD]** AI feedback drafting from the grader's notes and rubric, shown side by side with the submission, editable, never auto-released.
  - **[CD]** Semantic search over course content respecting enrollment and release rules.
  - **[EM]** AI role-play/scenario practice (customer conversation, safety briefing) for vocational soft skills; agentic admin assistants with per-action confirmation; "ask your data" reporting; generated flashcards/practice quizzes.
  - **[EM, with strong caveats]** At-risk flags: use transparent rule-based indicators (missed sessions, overdue work, inactivity) first; any predictive score must be explainable, staff-only, never used for automatic sanctions, and monitored for differential error by group.
  - **Explicit non-requirement:** the platform should not present an AI-text "probability" as evidence of misconduct. If a detector integration is ever offered it must be opt-in, labelled advisory, hidden from automated penalties, and paired with an appeal path.
  - Per-feature "AI facts" disclosure (model, data sent, retention, human-in-loop point) visible to admins and learners; AI usage policy acceptance before first use; age gating configurable.

### Gaps
- Could not confirm Canvas pricing or feature status after the 30 Sep 2026 free window, nor whether Canvas default-off applies to every Core AI feature.
- No independent evaluation found for Coursera Coach, D2L Lumi, Docebo, or Blackboard AI features; all outcome numbers are vendor-reported.
- Khanmigo efficacy: one secondary review claimed gains matched ordinary Khan practice because students rarely used the chat; I could not trace it to a primary study. Duolingo Max (video call, explain-my-answer) was not retrieved.
- No reliable per-learner cost figures for AI tutoring in an LMS; Moodle AI logging/reporting detail not found.
- No evidence found on AI-assisted grading accuracy versus human markers in vocational/practical assessment.

## 2. Gamification and motivation

### Takeaway
Meta-analyses find gamification has positive but highly variable effects on learning (roughly small to medium in the more careful reviews), and the outcome depends on design. Competitive public leaderboards are the riskiest element; progress-based and self-referenced mechanics (streaks, goals, badges tied to real achievement) are safer.

### Cited Findings
- Sailer & Homner (2019, Educational Psychology Review): small significant effects on cognitive (g = .49), motivational and behavioural outcomes; cognitive effects were the most stable; game fiction and competition combined with collaboration worked best for behavioural outcomes. — [Sailer & Homner](https://link.springer.com/article/10.1007/s10648-019-09498-w)
- Other pooled estimates range from g = .464 (ETR&D 2020, which found each of 14 design elements behaves differently) to g = 0.822 (Li et al. 2023) and d = 1.12 (a 2026 higher-education review), a spread that suggests heterogeneity and publication bias. — [ETR&D 2020](https://link.springer.com/10.1007/s11423-020-09807-z); [Li, Ma & Shi 2023](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC10591086/); [SAGE Open 2026](https://journals.sagepub.com/doi/10.1177/21582440261421375)
- Hanus & Fox (2015): a semester-long course gamified with badges, a leaderboard and coins produced lower intrinsic motivation, satisfaction and final exam scores than the non-gamified section. Not re-fetched. — [Hanus & Fox](https://doi.org/10.1016/j.compedu.2014.08.019)
- Leaderboard studies summarised in later papers: middle- and bottom-ranked students on absolute leaderboards reported increased peer pressure; authors suggest not publicly showing bottom ranks and using relative leaderboards (nearby peers only); highly competitive users engage more while low-competitive users are driven away; one experiment found the opposite (low-ranked users tried harder). Search-summary level; which paper holds which finding should be checked. — [Internet Research 2023](https://www.emerald.com/insight/content/doi/10.1108/intr-12-2021-0897/full/html); [HKU repository paper](https://hub.hku.hk/bitstream/10722/368255/1/content.pdf)
- Duolingo (vendor-reported): learners reaching a 7-day streak are 2.4 times more likely to return the next day and 3.6 times more likely to finish their course; decoupling the streak from the daily goal raised day-14 retention 3.3%; a weekend-protection test raised day-7 retention 14%; streak freezes (up to two) reduce loss-driven quitting. These are retention metrics, not learning outcomes. — [Duolingo blog: how the streak builds habit](https://blog.duolingo.com/how-duolingo-streak-builds-habit); [Duolingo blog: improving the streak](https://blog.duolingo.com/improving-the-streak)

### Inferences
- Certificates and badges are already in the spec; the missing pieces are lightweight progress mechanics. For adult vocational learners the defensible set is: visible progress, personal goals, streaks with forgiveness, and badges for verifiable achievements.
- Suggested requirements:
  - **[TS]** Per-course progress bar and completion checklist; "continue where you left off"; milestone notifications.
  - **[CD]** Points and badges configurable per organization, awardable only for defined events (lesson completion, on-time submission, attendance, mastery), with all gamification switchable off per organization and per course.
  - **[CD]** Learner-set weekly learning goal and streak counter with grace days/freeze; streaks must never affect grades or eligibility, and reminders must be opt-out.
  - **[CD]** Leaderboards off by default; when enabled, opt-in per learner, limited to top-N or "learners near you", display-name control, team/batch leaderboards preferred over individual, never based on grades.
  - **[EM]** Levels, quests, team challenges.
  - Gamification data must be excluded from official transcripts and results.

### Gaps
- No leaderboard-specific pooled effect size was retrieved; evidence on harms is from individual studies.
- Almost no gamification evidence found for adult vocational or low-literacy learners specifically; most studies are in schools and universities.
- Duolingo figures are correlational and self-published.

## 3. Adaptive learning, spaced repetition, mastery, microlearning, paths, and skills

### Takeaway
Retrieval practice and spacing are among the best-evidenced techniques in learning science and are cheap to build (practice quizzes, flashcards, scheduled review). Full adaptive engines and skills-graph recommendations are differentiators with thinner evidence and a heavy content-tagging burden.

### Cited Findings
- Donoghue & Hattie's meta-analysis of the ten Dunlosky techniques (242 studies, 169,179 participants) ranks practice testing and distributed practice highest; it cautions most studies measured surface/factual outcomes. — [Donoghue & Hattie 2021](https://www.frontiersin.org/articles/10.3389/feduc.2021.581216/full)
- Classroom-only meta-analysis (2025): distributed versus massed practice d = 0.54 (95% CI 0.31–0.77) from 22 reports; lab estimates are higher (spacing g = 0.74; testing versus restudy d = 0.50). Search-summary level for the lab figures. — [Behavioral Sciences 2025](https://pmc.ncbi.nlm.nih.gov/articles/PMC12189222/); [Latimier et al. 2021](https://link.springer.com/10.1007/s10648-020-09572-8)
- Canvas Study Tools (generated flashcards and practice quizzes) and D2L Study Support (recommendations from quiz performance) show mainstream LMSs moving this way. — [Instructure](https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase); [Campus Technology](https://campustechnology.com/Articles/2025/08/14/D2L-Lumi-AI-Updates-Add-Personalized-Study-Supports.aspx)
- Skills: Open Badges 3.0 was developed alongside Comprehensive Learner Record 2.0 and lets badges reference skills frameworks; Canvas credentials moved their default skills taxonomy to a labour-market-driven one while allowing custom skills; Anthology Milestone supports Open Badges 3.0 as of July 2025. — [1EdTech](https://www.1edtech.org/1edtech-article/new-open-badges-30-standard-provides-enhanced-security-and-mobility/411060); [Canvas product blog](https://community.canvaslms.com/t5/The-Product-Blog/Change-in-Our-Skills-Taxonomy-Enhanced-Badge-Capabilities-with/ba-p/613114); [Anthology](https://community.anthology.com/public/blogs/a-new-era-for-digital-credentials-open-badges-30-is-here-2025-08-04)

### Inferences
- The spec's competency model (section 6.8) is the natural anchor: tag questions, lessons and practical tasks to competencies, then drive practice, review and recommendations from that tagging rather than a separate "skills engine".
- Suggested requirements:
  - **[TS]** Ungraded practice quizzes drawing from the question bank with immediate feedback and unlimited attempts, clearly separated from graded attempts.
  - **[TS]** Prerequisites and completion-gated release (mastery threshold configurable) within courses and learning paths.
  - **[CD]** Flashcard decks per course (teacher-authored, optionally AI-drafted then approved) with a spaced review schedule and a daily "due for review" list; works offline.
  - **[CD]** Short-lesson format guidance and enforcement options (target duration, one objective per lesson) and per-lesson knowledge checks.
  - **[CD]** Competency-tagged recommendations: after an attempt, show the lessons linked to the competencies the learner missed.
  - **[CD]** Organization-defined skills framework with optional mapping to an external taxonomy; skills shown on badges/certificates.
  - **[EM]** Adaptive sequencing that alters path order automatically; skills-gap analysis against job roles.

### Gaps
- No rigorous evidence retrieved on LMS-embedded adaptive engines or on microlearning effect sizes; vendor claims dominate.
- Docebo Skills and Canvas Career skills features were not retrieved in detail.

## 4. Mobile and offline

### Takeaway
A dedicated app with explicit download-and-sync is the proven route for offline learning (Moodle is the reference). A PWA works for cached reading and is cheap, but iOS background sync and storage limits make it weak for offline submissions. For the lowest-connectivity learners, evidence favours simple phone channels combined with human contact over content pushes alone.

### Cited Findings
- Moodle app offline: resources (not URLs) and most activities can be downloaded; quizzes can be attempted offline only if the teacher enables it, there is no time limit, and behaviour is deferred feedback; sync runs about every 10 minutes when the app is open (foreground required on iOS), with a Wi-Fi-only option; offline actions are logged with the sync time rather than the time they happened; activities with availability conditions are not downloaded; one-click whole-course download is limited by app plan. — [Moodle app offline features](https://docs.moodle.org/501/en/Moodle_app_offline_features)
- Moodle app supports local notifications (calendar events) and push (messages, forum posts, submissions). — [Moodle app features](https://docs.moodle.org/503/en/Moodle_app_features)
- PWA on iOS: Background Sync API is not supported in Safari, so queued uploads go only when the app is reopened; web push requires iOS 16.4+ and a manual "Add to Home Screen"; all iOS browsers share the WebKit engine. Storage caps and 7-day eviction are reported anecdotally. — [MDN: offline and background operation](https://developer.mozilla.org/en-US/docs/Web/Progressive_Web_Apps/Guides/Offline_and_background_operation); [Apple developer forum](https://developer.apple.com/forums/thread/694805); [MagicBell guide (vendor blog)](https://www.magicbell.com/blog/pwa-ios-limitations-safari-support-complete-guide)
- Botswana RCT (about 4,500 families): SMS problems plus a weekly phone call raised numeracy 0.12 SD; SMS alone had no average effect. — [Angrist, Bergman & Matsheng, IZA DP 14009](https://docs.iza.org/dp14009.pdf)
- J-PAL's review of about thirty studies: text-only nudges are cheap but rarely enough on their own; they work better paired with interactive support such as tutoring calls. A Botswana follow-up found adding prerecorded WhatsApp video lessons gave no extra learning. — [J-PAL policy insight](https://www.povertyactionlab.org/print/pdf/node/8138422)
- UNESCO GEM Report 2023: impartial evidence on EdTech impact is limited and mostly from rich countries and vendors; benefits vanish with overuse or without qualified teachers; technology can exclude poorer learners; radio, TV and mobile phones reach hard-to-reach groups. — [UNESCO GEM 2023](https://gem-report-2023.unesco.org/)
- WhatsApp delivery: a Sierra Leone teacher chatbot chose WhatsApp because it tolerates poor networks better than an app download or a web session; a 2026 Cameroon pilot (47 teachers) rated a WhatsApp chatbot more usable than a web form but still hit slow loading and interrupted sessions; Digify Africa self-reports 136,000 WhatsApp course completions at a 50% completion rate. — [TheTeacher.AI, arXiv 2310.02982](https://arxiv.org/pdf/2310.02982); [Cameroon pilot, arXiv 2604.04139](https://arxiv.org/abs/2604.04139); [Meta success story (vendor)](https://developers.facebook.com/success-stories/digify-africa/)

### Inferences
- The Moodle rule "offline quiz only when untimed and deferred-feedback" encodes a real constraint: timed, server-authoritative exams (spec section 6.7) cannot be made offline-safe. The spec should state which assessment types are offline-eligible.
- Offline event timestamps need both a device-recorded time and a server-received time, with the audit trail showing both; Moodle's sync-time-only logging is a known weakness.
- Given the stack (Laravel + Inertia), the pragmatic sequence is: responsive low-data web first, installable PWA with cached content second, and a store-distributed Android app (possibly a wrapper with native storage/sync) when offline submissions are needed.
- Suggested requirements:
  - **[TS]** Mobile-first responsive UI usable at 320 px width on low-end Android; page weight budgets; no feature that requires desktop for learners.
  - **[TS]** Low-data behaviour: adaptive/low-bitrate video, audio-only option, downloadable PDF/transcript alternative to video, image compression, resumable uploads, visible file sizes before download, "data saver" mode.
  - **[TS]** Push or equivalent mobile notifications with per-category opt-out and quiet hours.
  - **[CD]** Offline pack per course/module: learner chooses what to download, sees storage used, content expires with enrollment; offline progress, practice-quiz attempts, flashcard reviews and draft submissions queue and sync with conflict rules; Wi-Fi-only sync option.
  - **[CD]** Offline staff attendance capture for in-person sessions (trainer marks on phone, syncs later) with device and server timestamps and duplicate protection.
  - **[CD]** SMS and WhatsApp as notification channels (reminders, results, certificate links) with consent, opt-out, per-tenant cost metering, and templated messages.
  - **[CD]** Rotating QR code or short session code for attendance check-in (see section 5).
  - **[EM]** Interactive WhatsApp/USSD micro-lessons and quizzes; shared-device kiosk mode with fast user switching and auto-logout for training-centre labs.
  - Graded timed exams shall be declared online-only, with autosave and reconnect tolerance (already in spec) rather than offline support.

### Gaps
- No Android Go / low-end device performance guidance or app-size benchmarks retrieved.
- No USSD learning evidence or kiosk-mode references found; these items rest on general practice.
- No World Bank EdTech strategy document was retrieved directly; the low-connectivity evidence is from J-PAL, IZA and UNESCO.
- Native-app versus PWA adoption data for LMS products not found.

## 5. Live learning and attendance capture

### Takeaway
Embedding a virtual classroom (rather than pasting a URL) is standard, with join-log attendance and recording links flowing back to the LMS. Attendance from join logs still needs human confirmation. Biometric attendance carries legal risk out of proportion to its benefit.

### Cited Findings
- BigBlueButton has been in Moodle core since 4.0 (disabled until an admin adds server credentials). It provides slides, whiteboard, audio/video, chat, breakout rooms, polls, screen sharing, and recordings shown inside the course. — [Moodle BigBlueButton docs](https://docs.moodle.org/501/en/BigBlueButton)
- Zoom's LMS integration generates per-meeting attendance reports and suggested grades that instructors review and submit to the Canvas gradebook; no report if a meeting is under 5 minutes; attendee emails must match between Zoom and the LMS; it must be configured per course; submitted reports become read-only. — [University of Michigan KB](https://teamdynamix.umich.edu/TDClient/30/Portal/KB/Article/10288/Zoom-Attendance-Reports-to-Gradebook-in-Canvas); [George Mason University KB](https://its.gmu.edu/knowledge-base/managing-attendance-reports-canvas-gradebook/)
- A developer reports Zoom's LTI tool does not push attendance into Moodle's gradebook automatically, so behaviour varies by LMS. — [Zoom developer forum](https://devforum.zoom.us/t/lti-pro-moodle-per-activity-meeting-linking-deep-linking-support-grade-passback-and-api-course-association-latency/144660)
- Sweden's data protection authority fined a municipality 200,000 SEK (2019) for a three-week facial-recognition attendance trial on 22 students: consent was not valid given the power imbalance, and attendance can be taken in less intrusive ways (GDPR Arts 5, 9, 35, 36). — [Swedish DPA (IMY)](https://imy.se/en/about-us/arkiv/nyhetsarkiv/facial-recognition-in-school-renders-swedens-first-gdpr-fine)

### Inferences
- Identity matching (email mismatch) and short/partial joins are the practical failure points, so join logs should propose attendance for trainer confirmation, in line with the Zoom design and the spec's existing audit-trail rules.
- Suggested requirements:
  - **[TS]** Session can be created with an integrated meeting (at least one of Zoom, Google Meet, Microsoft Teams, BigBlueButton) from within the LMS; learners join from the session page without a separate login where the provider allows; plain URL remains the fallback.
  - **[TS]** Recording link attached to the session record automatically or manually, with access limited to the batch and retention configurable.
  - **[CD]** Import join/leave logs and propose attendance status using a configurable minimum-duration threshold; trainer reviews, overrides and confirms; unmatched participants are listed for manual mapping.
  - **[CD]** In-person check-in by rotating QR/session code shown by the trainer, valid only during the session window, one check-in per learner, trainer can override; manual marking always available.
  - **[CD]** In-session polls/quizzes whose results are saved to the LMS session record.
  - **[EM]** Geofenced check-in: only with explicit organization opt-in, coarse location, no location history retained, and a non-location alternative.
  - **Not recommended as core:** fingerprint or face attendance. If an organization integrates a biometric device, the LMS should accept only the resulting attendance event, store no biometric template, and require a documented legal basis.

### Gaps
- Microsoft Teams and Google Meet attendance-sync specifics were not retrieved.
- No studies found on QR-code or geofence attendance fraud rates; anti-proxy measures above are design reasoning.
- BigBlueButton learning-analytics dashboard and low-bandwidth behaviour not confirmed.

## 6. Academic integrity

### Takeaway
Similarity checking via integration and question-pool randomisation are standard. Remote proctoring and AI-text detection carry documented legal, bias and reliability problems; the sector is moving toward process evidence and assessment design. For vocational training, observed practical assessment (already in the spec) is the strongest integrity control.

### Cited Findings
- A US federal court (Ogletree v. Cleveland State University, 2022) held that a pre-exam webcam room scan was an unreasonable search under the Fourth Amendment; applies to public institutions. — [EFF](https://eff.org/deeplinks/2022/08/federal-judge-invasive-online-proctoring-room-scans-are-also-unconstitutional); [NPR](https://www.npr.org/2022/08/25/1119337956/test-proctoring-room-scans-unconstitutional-cleveland-state-university)
- A French administrative court suspended a university's use of the TestWe proctoring app (facial recognition and algorithmic monitoring) on serious doubts about legality. — [EFF, 2023](https://www.eff.org/deeplinks/2023/03/after-students-challenged-proctoring-software-french-court-slaps-testwe-app)
- AI-detector reliability and bias: see section 1 (Liang et al.; Weber-Wulff et al.; Waterloo; HEPI).
- Turnitin Clarity records the writing process (paste events, time, draft playback) as "proof of process" instead of detecting AI text. — [Turnitin](https://in.turnitin.com/press/turnitin-delivers-turnitin-clarity)

### Inferences
- The spec already has question banks, randomisation and time limits; what is missing is a similarity-check integration point, process evidence, and a stated position on proctoring levels.
- Suggested requirements:
  - **[TS]** Random draw from question pools per attempt, shuffled options, per-learner variants, one-question-at-a-time and no-backtrack options (confirm against existing 6.7).
  - **[CD]** Pluggable text-similarity integration for assignments (provider configured per organization); report visible to graders as advisory, learner visibility configurable; learner consent/notice shown at submission; submission retention by the provider controllable.
  - **[CD]** Internal cross-submission similarity check within a course/batch for short text and file hashes (detects copied uploads without a third party).
  - **[CD]** Process evidence for assignments: draft history, optional in-platform drafting with paste indicators, optional oral follow-up (viva) record linked to the submission.
  - **[CD]** Per-assessment AI-use policy statement (not allowed / allowed with disclosure / allowed) shown to learners, with a disclosure field at submission.
  - **[CD]** Low-intrusion exam controls: access code, IP/venue restriction, supervised-centre mode with invigilator sign-off, tab-switch/focus-loss logging presented as information rather than automatic penalty.
  - **[EM, owner decision]** Lockdown browser or live/recorded/automated remote proctoring only via third-party integration, opt-in per organization, with privacy impact assessment, learner notice, an alternative for learners who cannot comply, no room scans by default, and human review of every flag.
  - Misconduct workflow: allegation, evidence, learner response, decision, appeal, all audited; no automated finding.

### Gaps
- No quantitative evidence retrieved on how well proctoring deters or detects cheating, or on error rates by skin tone.
- Copyleaks and other Turnitin alternatives, pricing, and regulator guidance on assessment redesign (for example TEQSA) were not retrieved.
- Lockdown-browser compatibility with low-end Android devices not researched.

## 7. Feedback and quality: evaluations, surveys, peer review

### Takeaway
End-of-course surveys are table stakes, but satisfaction ratings do not measure learning. A training provider needs several layers: learner reaction, assessed learning, and follow-up on workplace application.

### Cited Findings
- Uttl, White & Gonzalez (2017) meta-analysis of 97 multisection studies found no significant correlation between student evaluation ratings and learning; earlier positive findings were attributed to small-study effects. — [Uttl et al., Studies in Educational Evaluation](https://tools.bard.edu/wwwmedia/files/99971464/11/Studies%20in%20Educational%20Evaluation.pdf)
- Instructure's "Impact" product offers in-product real-time surveys alongside onboarding walkthroughs. — [Instructure](https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase)

### Inferences
- Because ratings are a weak proxy for teaching quality, trainer evaluation data should be reported with response counts and comments and should not be the sole automated input to trainer ranking.
- Suggested requirements:
  - **[TS]** Survey/feedback form builder (Likert, single/multi choice, text, rating/NPS) attachable to a course, batch, session, or trainer; anonymous or identified mode fixed before launch; minimum response threshold before results display to protect anonymity.
  - **[TS]** Scheduled triggers: mid-course pulse, end-of-course evaluation, optional completion gate (certificate release may require survey completion only if the organization chooses, and never in anonymous-breaking ways).
  - **[CD]** Reusable organization templates; results by course/batch/trainer/branch over time; export; action log for follow-up.
  - **[CD]** Pre/post knowledge check pairing to report learning gain per batch.
  - **[CD]** Delayed follow-up survey (for example 30/90 days) to learner and optionally to an employer/supervisor contact on application of skills and employment outcome.
  - **[CD]** Peer review of assignments: allocation rules, rubric, anonymity options, teacher moderation of the final mark.
  - **[EM]** 360-degree feedback for workplace competencies.

### Gaps
- No source retrieved for the Kirkpatrick model itself, for peer-assessment effect sizes, or for NPS use in training; the reaction/learning/behaviour/results layering above is from general knowledge and needs a citation if quoted.
- No data on survey response rates by channel (SMS versus in-app) for low-literacy learners.

## 8. Commerce

### Takeaway
Course-selling platforms treat coupons, bundles, subscriptions, payment plans, tax and invoices as baseline. The hard parts for this product are regional payment methods, offline/manual payments, tax and refunds, and (if a marketplace is chosen) payouts and tax liability. Tenant SaaS billing is a separate concern from learner course fees.

### Cited Findings
- Thinkific and LearnWorlds both list bundles, coupons, landing pages and affiliate management; subscriptions/memberships, payment plans, tiered subscriptions and invoices sit on higher plans; Thinkific markets automated sales tax/VAT and B2B invoicing; both sell white-label mobile apps as paid add-ons. Vendor comparison pages. — [Thinkific comparison](https://thinkific.com/learnworlds-vs-thinkific); [LearnWorlds comparison](https://www.learnworlds.com/learnworlds-vs-thinkific-comparison)
- Stripe Connect handles marketplace collection and payouts to connected accounts; a platform may be a "marketplace facilitator" or "deemed seller" liable for sales tax/VAT/GST and must determine which; Stripe says tax calculation covers 100+ countries. — [Stripe: tax for marketplaces](https://docs.stripe.com/tax/tax-for-marketplaces); [Stripe Connect features](https://stripe.com/us/connect/features)
- SSLCommerz (Bangladesh): server-to-server session creation, payment notification (IPN) listener plus a mandatory validation call, TLS 1.2+, refund API with merchant-panel IP whitelisting; refunds reach customers in 5–7 working days. Official v4 docs page shows a 2019 update date. — [SSLCommerz developer docs](https://developer.sslcommerz.com/doc/v4/); [SSLCommerz FAQ](https://sslcommerz.com/faq/)
- bKash Tokenized Checkout supports customer "agreements" for later PIN-only payments and has refund calls, per community Laravel packages (unofficial). — [Packagist: bkash-pgw-laravel](https://packagist.org/packages/devrkb21/bkash-pgw-laravel)
- Docebo bills AI coaching by consumption credits and Instructure gates AI by plan tier, which are examples of usage-based and tiered tenant billing. — [Docebo community](https://community.docebo.com/product-q-a-7/q-a-january-2026-what-s-new-in-docebo-15369); [Instructure](https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase)

### Inferences
- Vocational providers in cash-heavy markets need manual payment recording (cash, bank deposit, mobile-money reference) and installment tracking more than card subscriptions. This should be a first-class flow, not an afterthought.
- A payment-provider abstraction (create payment, verify server-side, webhook, refund, reconcile) lets one core support Stripe/PayPal and regional gateways. Payment verification must always be server-side.
- A multi-instructor marketplace with revenue share brings KYC, payout, and tax-facilitator obligations. It should stay an explicit owner decision with its own phase.
- Suggested requirements:
  - **[TS] (if payments are in scope)** Priced courses/programs/batches with currency per organization; checkout creating an order and, on verified payment, an enrollment; idempotent webhook handling; server-side verification; failed/abandoned payment states; receipts.
  - **[TS]** Manual/offline payment recording by authorised staff with reference number, attachment, and audit; enrollment status tied to payment status under configurable rules (grace period, suspend access, block certificate).
  - **[TS]** Coupons (percent/fixed, expiry, usage caps, course scope), invoices with sequential numbering and organization tax details, configurable tax rate inclusive/exclusive, refund and partial-refund workflow with reason and approval, and financial reports/reconciliation export.
  - **[CD]** Installment plans with due dates, reminders, overdue handling; bundles; subscriptions/memberships; free trial or preview lessons; scholarships/fee waivers and sponsor-paid enrollments.
  - **[CD]** B2B seat purchases: an employer/sponsor buys N seats, assigns learners, receives one invoice, and sees those learners' progress within consent rules.
  - **[CD]** Pluggable gateways per organization (international card processor plus regional mobile money/wallets), with each organization using its own merchant account so funds do not pass through the platform.
  - **[EM / owner decision]** Marketplace with instructor revenue share and payouts; affiliates; gifting.
  - **[TS for SaaS model]** Tenant plans with limits (active learners, storage, video minutes, SMS, AI usage), usage metering, soft/hard limit behaviour, trial, upgrade/downgrade, dunning, and read-only grace rather than data loss on non-payment.
  - The LMS shall never store card numbers; store only gateway tokens/references.

### Gaps
- Razorpay (split payments, recurring UPI), GCash/PayMongo, PayPal, and official bKash documentation were not retrieved; gateway capabilities for refunds and recurring billing must be checked per provider.
- Teachable details and independent (non-vendor) comparisons were not found.
- Tax rules (VAT/GST on digital education services) differ by country and were not researched.
- No benchmark data on installment default rates or conversion effects of coupons in training businesses.

## 9. Social and collaborative learning

### Takeaway
Course discussion and Q&A are standard, and online activity correlates modestly with grades, but the evidence is mostly correlational. The requirement weight should go to moderation and safety controls, since the spec lists forum/DM as an owner decision.

### Cited Findings
- A three-level meta-analysis of log data found a pooled correlation of r = .25 between online activity and grades (general activity, not forum posting specifically). — [Zeitschrift für Psychologie meta-analysis](https://econtent.hogrefe.com/doi/10.1027/2151-2604/a000484)
- A single-institution study found forum participants more likely to achieve higher final marks, with a larger effect in blended than fully online units. — [Macquarie University](https://researchers.mq.edu.au/en/publications/improving-academic-outcomes-does-participating-in-online-discussi/)
- Canvas ships AI summaries, translation and "insights" for discussions, indicating that forum triage for instructors is where vendors are adding value. — [Instructure](https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase)

### Inferences
- Suggested requirements:
  - **[TS]** Per-course/batch discussion with threads, replies, teacher-pinned and announcement-only modes, and lesson-level Q&A with "accepted answer" and teacher-answered markers.
  - **[TS]** Moderation: report content, hide/remove with reason, lock thread, mute/suspend user, edit history, profanity/keyword filters, attachment scanning, moderator audit log, and configurable rules for minors (for example no private messaging, staff-visible messaging).
  - **[CD]** Group spaces for study groups/project teams; mentions and subscriptions with digest notifications; batch community persisting after course end (alumni) by organization choice.
  - **[CD]** Peer mentoring pairing and mentor notes.
  - **[EM]** AI thread summaries and unanswered-question surfacing for teachers.
  - Low-bandwidth: text-first, image compression, no auto-playing media.

### Gaps
- No evidence retrieved on cohort-based versus self-paced completion rates, peer mentoring outcomes, or forum-specific causal effects.
- Whether learners in the target markets would prefer WhatsApp groups over in-LMS forums is unknown; this affects whether to build or integrate.

## 10. Learner tools

### Takeaway
Bookmarks, notes, transcripts, playback speed, calendar and to-do lists are expected baseline conveniences; portfolios and career tools are differentiators that fit vocational providers particularly well. Little outcome evidence exists; these rest on market convention.

### Cited Findings
- Canvas Study Tools and D2L Study Support show vendors adding learner-side study aids (flashcards, practice quizzes, recommendations). — [Instructure](https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase); [Campus Technology](https://campustechnology.com/Articles/2025/08/14/D2L-Lumi-AI-Updates-Add-Personalized-Study-Supports.aspx)
- Coursera's AI dubbing: about half of surveyed learners said dubbing improved focus, understanding and enjoyment (vendor survey). — [Coursera blog](https://blog.coursera.org/new-ai-powered-innovations-on-coursera)
- Instructure's Canvas Career adds "Collections" with AI recommendations, and its Parchment learner dashboard is being redesigned, showing LMS vendors extending into career records. — [Instructure](https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase)

### Inferences
- Suggested requirements:
  - **[TS]** Resume position per lesson/video; playback speed; captions and searchable transcript where available; bookmarks; unified learner calendar and to-do list of due work across courses with calendar-feed export (spec has calendar; confirm to-do).
  - **[CD]** Private notes and highlights attached to a lesson/timestamp, exportable, never visible to staff unless shared.
  - **[CD]** Learner portfolio of selected submissions, practical evidence and credentials with a shareable, revocable public link.
  - **[CD]** Downloadable learner record (transcript of courses, results, competencies, attendance) honouring the spec's result-release rules.
  - **[EM]** CV builder populated from credentials/competencies; job/apprenticeship board with employer postings; placement tracking for vocational outcome reporting.

### Gaps
- No evidence retrieved on the learning effect of notes, bookmarks, or playback speed; no data on LMS job-board usage or placement outcomes.

## 11. White-labelling

### Takeaway
Custom domain, theme and logo are baseline for SaaS LMS; sending email from the tenant's own domain and a store-listed branded mobile app are usually top-tier or paid add-ons.

### Cited Findings
- Vendors position custom email sending from the customer's domain and branded mobile apps as enterprise-tier; one notes that white-labelling "often stops at a vendor subdomain". — [Disco](https://disco.co/platform/white-label-lms); [Teachfloor](https://www.teachfloor.com/product/white-label)
- Branded apps are published under the customer's name on the app stores by some vendors; pricing ranges from included in a plan to a separate monthly fee of several hundred dollars. Vendor/marketing sources. — [Thrive](https://www.thrivelearning.com/lms/features/white-label-lms); [Edmingle guide](https://www.edmingle.com/blog/white-label-lms/)
- Thinkific and LearnWorlds both sell white-label mobile apps as add-ons. — [LearnWorlds comparison](https://www.learnworlds.com/learnworlds-vs-thinkific-comparison)

### Inferences
- Suggested requirements:
  - **[TS]** Per-organization subdomain, logo, colours, favicon, login-page branding, branded certificates and email templates (spec lists branding; make these explicit).
  - **[CD]** Custom domain with automated TLS certificate issuance and domain-ownership verification; tenant resolution by host must not weaken tenant isolation.
  - **[CD]** Custom email sender domain with SPF/DKIM verification flow and fallback to the platform sender on failure; custom SMS sender ID where the provider allows.
  - **[CD]** Removal of platform branding by plan; custom terms/privacy pages; per-organization language defaults.
  - **[EM]** Branded mobile app build per organization (own name/icon in stores), with a shared multi-tenant app (enter organization code) as the default.

### Gaps
- No primary documentation retrieved for Moodle's Branded App, TalentLMS, or LearnDash; DKIM/SPF specifics are standard email practice, not sourced here.
- App-store review and maintenance cost of per-tenant apps not researched.

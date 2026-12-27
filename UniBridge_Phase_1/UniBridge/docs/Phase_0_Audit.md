# UniBridge — Phase 0 audit and implementation plan

**Status:** static source audit complete; no application or database changes applied.  
**Scope:** original Engineering Education Platform archive and supplied UniBridge development specification.  
**Date:** 27 December 2026.

## Executive assessment

The supplied PHP/PDO/MySQL and HTML/CSS/vanilla JS code is an appropriate starting point for a modular monolith. Preserve the academic catalog, identity, resource, review and administrative functionality; add distinct peer and professional domains. Do not use the legacy browser-only data layer as an authentication or database fallback.

The code archive contains 24 regular files (not including directories), 11 legacy tables, five API handlers, nine HTML pages, four standalone JavaScript files and one CSS file. No automated test suite or PHP dependency manifest is present. The original archive was not changed. A local baseline Git commit was created in the extracted copy (9e6659a); this is an audit checkpoint, not an upstream GitHub commit. Original archive SHA-256: `759a30f29aa33ec076cc2f1ed5151b0590e8e3af8853842c44d73d3d4c127492`.

## 1. Source inventory and reusable components

Paths below are relative to the original project root; frontend and backend directories reside under `muhendislik_platform/`.

| Source file | Responsibility | Preservation / action |
|---|---|---|
| README.md | Setup, API documentation, project summary | Update runtime versions, paths, security, migration steps and tested status. |
| backend/.htaccess | Apache CORS and preflight configuration | Restrict same-origin requests and protect private files; verify Apache modules. |
| backend/config/veritabani.php | PDO connection and constants | Keep PDO, move settings to environment variables; use least-privilege DB account. |
| backend/middleware/yardimci.php | JSON responses, bearer token lookup, session validation, admin check | Maintain response envelope and enhance validation, authentication and authorization. |
| backend/database.sql | Legacy schema and seeds | Preserve untouched as original; introduce versioned additive migrations and separate opt-in demo seed. |
| backend/api/auth.php | Login, registration, logout, profile | Preserve endpoints; hash session tokens at rest, add security controls and capabilities. |
| backend/api/universiteler.php | University, faculty and department CRUD (list/create/delete) | Reuse academic hierarchy; guard destructive deletion; admin-only writes. |
| backend/api/kurslar.php | Filtered catalog, detail, student submissions, merge, admin status/update/delete | Preserve course IDs and API mapping; correct authorization, hierarchy validation and My Courses. |
| backend/api/kaynaklar.php | Resource listing/create/update/delete and vote toggle | Preserve resource data; enforce approved scope, safe URLs, voter identity and transactional integrity. |
| backend/api/yorumlar.php | Public site reviews and summary statistics | Keep this distinct from course Q&A; add validation/moderation and honest metrics. |
| frontend/index.html | Landing page and statistics | Redesign with two separate domain entry points; retain navigation and legacy statistics if useful. |
| frontend/css/style.css | Shared components, theme, responsive styling | Reuse useful tokens/layout; expand with accessible components; test at desktop/mobile sizes. |
| frontend/js/api.js | Shared fetch wrappers, legacy response-to-UI mappings, auth and utility functions | Reuse contract adapters; fix same-origin URL, 401 handling, role/profile revalidation and errors. |
| frontend/js/main.js | Older, localStorage-only prototype | Not referenced by supplied HTML pages; keep recoverable, quarantine from production. |
| frontend/js/language.js | TR/EN static labels and dictionary | Extend centralized translations to dynamic content, errors and new pages. |
| frontend/js/theme.js | Persists light/dark mode | Retain as preference utility. |
| frontend/pages/admin.html | Legacy academic/content administrative dashboard | Retain and extend with academic, mentorship and reporting screens. |
| frontend/pages/ders-detay.html | Course overview, description, resources, votes | Retain and add offerings, term experiences, course Q&A and reporting. |
| frontend/pages/giris.html | Login form | Keep authentication workflow; improve form errors and server-confirmed role routing. |
| frontend/pages/kayit.html | Student registration | Maintain basic registration; add profile setup as separate stage. |
| frontend/pages/ogrenci.html | Course submissions and student dashboard | Retain contributions; fix student-edit contract and add separate mentorship navigation. |
| frontend/pages/universiteler.html | Academic hierarchy filters and course discovery | Reuse browsing; add offering filters, pagination and all-faculty data. |
| frontend/pages/yorumlar.html | Site-review list and submission | Preserve site reviews; escape displayed input and avoid fake data. |
| frontend/pages/iletisim.html | Contact form using mailto | Retain if real contact addresses confirmed; no server mail integration currently exists. |

## 2. Existing architecture and contracts

Browser pages call `frontend/js/api.js`, which issues HTTP JSON requests to PHP handlers with `Authorization: Bearer <token>` where available. PHP calls common middleware and PDO, then returns the envelope `{"basari":true|false,"mesaj":"...","veri":...}`. Legacy tables and request fields use Turkish naming. Maintain these names and response fields for old pages. New endpoints may add machine-readable error codes without removing the envelope.

| Handler | Existing actions |
|---|---|
| auth.php | POST giris, kayit, cikis; GET profil |
| universiteler.php | GET/POST/DELETE universities, fakulteler, bolumler |
| kurslar.php | GET list, id, bekleyen, tumu, benim; POST create/merge; PUT edit/status; DELETE |
| kaynaklar.php | GET by kurs_id; POST create and oy; PUT/DELETE by id |
| yorumlar.php | GET list / istatistik; POST review; DELETE review |

## 3. Existing database ER diagram

```mermaid
erDiagram
    KULLANICILAR ||--o{ OTURUMLAR : authenticates
    UNIVERSITELER ||--o{ FAKULTELER : contains
    FAKULTELER ||--o{ BOLUMLER : contains
    UNIVERSITELER ||--o{ KURSLAR : university
    FAKULTELER ||--o{ KURSLAR : faculty
    BOLUMLER ||--o{ KURSLAR : department
    KULLANICILAR o|--o{ KURSLAR : contributes
    KURSLAR ||--o{ DERS_ACIKLAMALARI : descriptions
    KULLANICILAR ||--o{ DERS_ACIKLAMALARI : authors
    KURSLAR ||--o{ KAYNAKLAR : resources
    KULLANICILAR o|--o{ KAYNAKLAR : contributes
    KAYNAKLAR ||--o{ KAYNAK_OYLARI : votes
    YORUMLAR { int id PK }
    SITE_AYARLARI { varchar anahtar PK }
```

Legacy vote identities are a free-form string, not a foreign key to a user. Site reviews also have no foreign key to authors. Core academic hierarchy is replicated in course records, so three valid foreign keys do not guarantee a coherent hierarchy. Existing dependency deletes often cascade; phase 1 must preserve records and prevent accidental loss.

## 4. Findings (static evidence; no live exploits attempted)

| Priority | Finding and evidence | Proposed remediation |
|---|---|---|
| Critical | Stored XSS risk: course descriptions, resources and reviews are placed directly in HTML templates and URLs (`ders-detay.html`, `admin.html`, `yorumlar.html`, `ogrenci.html` and other renderers). | Use textContent and safe DOM APIs, validate HTTP(S) links in all API write routes, reject unsafe schemes, use rel=noopener, move inline scripts/events toward CSP. |
| Critical | Demo default admin is inserted by database.sql; comments disagree with the test password, and default credentials are public. | Separate demo seed from production setup; require secure CLI first-admin creation, change/disable legacy test accounts after owner review. |
| High | `kaynaklar.php` trusts caller-supplied misafir_id without ensuring it is a genuine guest identity, permitting arbitrary vote identities, including impersonating existing user IDs. | Server-controlled guest identity or require student sign-in for votes; lock rows and keep unique per-user votes. Preserve read access. |
| High | Course detail and resource operations do not consistently restrict showing/adding/voting on unapproved courses. | Central approved-content guard; owner/admin-only draft visibility. |
| High | Resource and prior-vote reads occur before the vote transaction; concurrent vote toggles can produce inconsistent counters. Seed counts also have no corresponding vote records. | Transaction with resource row lock before reading/modifying votes; define migration treatment for existing aggregate counts, without silently changing data. |
| High | `ogrenci.html` student editing calls `updateCourse()` in api.js, but corresponding PUT requires admin in kurslar.php. | Owner-specific edit endpoints; editing an approved shared catalog course remains admin-only; owner may edit own submissions/resources and trigger review as necessary. |
| High | `kurslar.php?islem=benim` only includes courses with a resource submitted by the current user, omitting course/description-only contributions. | Union owner/contributor relations; include legacy pending submissions. |
| High | Course create/edit accepts independently valid university, faculty and department IDs that can belong to different hierarchies; merge uses name OR code and may conflate distinct courses. | Validate hierarchy through joined query, preserve stable course IDs, use department/course code identity after duplicates are audited. |
| High | `kurslar.sinif` has CHECK 1–4, excludes some longer degree programs. | Expand academic level safely for non-engineering programs, with preflight and explicit migration approval. |
| High | Bearer tokens are stored unencrypted in DB and localStorage; sliding expiration can be renewed indefinitely; no explicit throttling. | Hash token at rest, absolute and sliding expiry, rate-limit auth, revoke sessions, HTTPS, transition browser storage safely. |
| High | Root/empty default DB credentials, wildcard CORS and credentials header; conflicting CORS layers; no explicit server restrictions for SQL/config exposure. | Environment config, least-privilege DB user, same-origin by default, deny direct access to configuration/migrations/seeds and avoid exposing SQL. |
| Medium | `kullaniciDogrula()` exits via hataYanit; surrounding try/catch cannot treat invalid tokens as optional. | Separate required auth and optional identity; normalized header handling. |
| Medium | Unvalidated lengths, permissive guvenliInt sanitization, raw PDO exception messages on course/voting errors, no consistent malformed JSON rejection. | Strict typed validation, 4xx/5xx error envelopes, log details server-side only. |
| Medium | Legacy main.js stores plaintext prototype users/passwords in browser storage. It is not loaded by supplied pages. | Archive prototype clearly; never load it in real app; do not delete it without preservation. |
| Medium | Frontend role checks rely on cached currentUser; role is server-checked on protected existing API operations, but UI can show incorrect cached data. | Revalidate via server profile; UI is not authorization. |
| Medium | Hardcoded localhost API URL, failed list calls appear as empty lists, unused tokenGerekli parameter and partial language support. | Relative same-origin config or explicit environment override; distinct error/empty states and TR/EN catalog. |
| Medium | `database.sql` seed INSERTs are non-idempotent; original cascade deletes can cause collateral data loss. | Versioned migrations, clean demo seeds and backup, archive or reject deletes when referenced. |
| Medium | Course detail mapping expects ogrenci_id but descriptions query omits it; vote helper discards actual resulting vote state. | Align API contract and UI mapping; use server vote response as authoritative. |
| Medium | `yorumlar.php` public reviews trust supplied author name, allow unmoderated posting. | Preserve site-review module with moderation, rate limits, distinct non-verified label and safe output. |
| Low | README advertises PHP 7.4, yet middleware uses PHP 8 mixed types. MySQL 5.7 does not reliably enforce CHECK constraints. | Target PHP 8.2+ and a tested modern MariaDB/MySQL version; document actual validated versions. |
| Low | Contact form uses mailto and does not send mail server-side; demo resource links and counts are sample values. | Mark demos; do not claim delivery or real verified users. |

## 5. Target architecture

One application, one database, one canonical user identity, two independent domains. Maintain the existing academic catalog table IDs. Use common middleware and a shared API client, with discrete server modules and frontend routes:

- Shared core: config, validation, authorization, profiles, users/capabilities, notifications, verifications, audit.
- Peer: catalog, course offerings/experiences, resources, Q&A, community/moderation.
- Professional: profile eligibility, verified mentor profiles, applications, cycles, cohorts, memberships, periodic questions, responses, reviews.
- Industry extension: companies, company representatives, mentor affiliation, partnership approval. No automatic student question access.
- Proposed layout: `backend/api/{legacy endpoints,profile.php,peer.php,mentorship.php,industry.php,notifications.php}`; `backend/services/{Core,Peer,Mentorship,Industry}/` or equivalent PHP namespaces; `backend/migrations/`; `backend/tests/`; `frontend/js/{api.js,i18n.js,peer.js,mentorship.js,...}`; `frontend/pages/` with separate domain pages and legacy access preserved.

### Key model decisions (proposed for review)

- Peer access: every student, independent of department eligibility. Course discovery can remain public for approved catalog information; contributions use authenticated accounts.
- Mentorship eligibility: approved department plus reviewed student academic profile; select department by foreign key, never self-declare mentor/admin authority. Registration alone does not enroll anyone.
- One account can be a student and alumni/professional mentor, if separately verified; company representation is a linked capability, not blanket access.
- Academic affiliation derives from department through faculty and university. A single course ID can have many offerings; each offering records instructor, year and semester. One student experience per offering, with independently recorded completion verification.
- Course content moderation is separate from mentorship approval. Labels distinguish submitted, approved, unverified and verified.
- The cycle settings specify dates, question interval (default 14 days), max cohort size (initial default 6), and response target (default 5 business days). A student's active membership anchors question windows to the program start; database uniqueness locks one formal question per membership + index. No unused question carry-over by default. A clarification response is part of the existing question, not a new allowance.
- Private questions are visible only to author and assigned mentor; shared cohort questions only to active members of that cohort and mentor. Admin dashboards should expose metadata and aggregate status, not default access to private question text. Company reps see approved affiliated mentor capacity only.
- Assignment transaction locks the cohort, validates cycle, mentor verification, student approval/department, uniqueness and remaining capacity.
- Store UTC timestamps and compute response deadline using business weekdays; timezone/holiday calendar behavior must be documented. Freeze cycle terms once active (changes take effect in later cycles unless a deliberate migration/override is approved).
- Avoid file uploads in MVP: use validated links; add private evidence storage only after secure upload design. Avoid external AI/meeting/email integrations.

## 6. Proposed target ER diagram (important relationships)

```mermaid
erDiagram
    KULLANICILAR ||--o| STUDENT_PROFILES : academic_profile
    BOLUMLER ||--o{ STUDENT_PROFILES : studies_in
    KULLANICILAR ||--o{ USER_ROLES : capabilities
    KULLANICILAR ||--o{ NOTIFICATIONS : receives
    BOLUMLER ||--o| MENTORSHIP_ELIGIBILITY : governed_by
    KURSLAR ||--o{ COURSE_OFFERINGS : taught_in
    INSTRUCTORS ||--o{ COURSE_OFFERINGS : teaches
    COURSE_OFFERINGS ||--o{ COURSE_EXPERIENCES : receives
    KULLANICILAR ||--o{ COURSE_EXPERIENCES : contributes
    KURSLAR ||--o{ COURSE_QUESTIONS : discusses
    COURSE_QUESTIONS ||--o{ COURSE_ANSWERS : has
    KULLANICILAR ||--o{ COURSE_ANSWERS : authors
    KULLANICILAR ||--o{ COMMUNITY_POSTS : authors
    COMMUNITY_POSTS ||--o{ POST_COMMENTS : has
    KULLANICILAR ||--o| MENTOR_PROFILES : optional
    MENTOR_PROFILES ||--o{ MENTOR_VERIFICATIONS : reviewed
    STUDENT_PROFILES ||--o| PROFESSIONAL_PROFILES : optional
    PROFESSIONAL_PROFILES ||--o{ MENTORSHIP_APPLICATIONS : applies
    MENTORSHIP_CYCLES ||--o{ MENTORSHIP_APPLICATIONS : receives
    MENTORSHIP_CYCLES ||--o{ MENTORSHIP_COHORTS : organizes
    MENTOR_PROFILES ||--o{ MENTORSHIP_COHORTS : leads
    MENTORSHIP_COHORTS ||--o{ MENTORSHIP_COHORT_MEMBERS : contains
    MENTORSHIP_APPLICATIONS ||--o| MENTORSHIP_COHORT_MEMBERS : leads_to
    MENTORSHIP_COHORT_MEMBERS ||--o{ MENTORSHIP_QUESTIONS : submits
    MENTORSHIP_QUESTIONS ||--o{ MENTORSHIP_RESPONSES : receives
    MENTORSHIP_QUESTIONS ||--o| MENTORSHIP_REVIEWS : rated
    COMPANIES ||--o{ COMPANY_USERS : representatives
    KULLANICILAR ||--o{ COMPANY_USERS : represents
    COMPANIES ||--o{ COMPANY_MENTORS : affiliates
    MENTOR_PROFILES ||--o{ COMPANY_MENTORS : affiliates
```

Exact column definitions, indexes and data policies will be finalized in migration phase. Further reporting, reactions, tags and moderation tables should be introduced only when their workflow is implemented. Do not duplicate existing user/course/resource data.

## 7. Migration strategy and approvals

1. Keep original ZIP and baseline Git commit intact. Work in a separate branch or copy. Export and verify a live database backup before any production schema operation.
2. Run read-only preflight checks for inconsistent academic relationships, duplicate codes, invalid URLs, demo accounts, vote count discrepancies and pending content.
3. Add a migrations ledger and versioned SQL files; add new tables/nullable columns before any data backfill. Do not drop legacy tables or recreate the database.
4. Backfill legacy roles/profiles only when evidence is available; unknown academic data remains incomplete, not fabricated. Do not mark any mentor as verified without a real review.
5. Test on a copy and require review before changes that invalidate sessions, restrict guest votes, alter historical vote totals, modify legacy academic constraints or delete/archive live data. Keep migration and rollback/recovery instructions; MySQL DDL may auto-commit.
6. Maintain old request/response contracts where safe. Document meaningful intentional changes: unsafe guest-vote identities, visibility of unpublished contributions, default credential handling and stricter input.
7. Keep demo data opt-in and clearly labeled, e.g., two fictional student identities and a demo-approved mentor in a dedicated local demonstration DB; do not seed them as real users.

## 8. Roadmap and acceptance gates

| Phase | Work | Acceptance gate |
|---|---|---|
| 0 — Audit | Inventory, static issues, ER, preservation plan, Git checkpoint | Review architecture, risk decisions and test-environment blocker. |
| 1 — Core | Additive migrations, env template, central validators, student profiles, multiple capabilities, auth hardening, secure admin bootstrap | Registration/login/logout, authorization, invalid input, duplicate accounts, migration on legacy copy, preservation regression. |
| 2 — Peer | Catalog hierarchy fix, term/instructor offerings, experiences, resource voting/report, Q&A, then community/search/moderation | Literature student finds Mythology, views offerings/resources, asks and receives answers; engineering course remains working. |
| 3 — Professional | Profiles/verification, configurable cycles, applications, capacity-managed cohorts, question windows, responses and review | Eligible Software Engineering student completes lifecycle; ineligible student rejected, private scope and duplicates blocked. |
| 4 — Industry | Optional company and representative management, affiliation and approval | Company can manage its own affiliations/capacity without access to private questions; independent mentor still works. |
| 5 — UI | Responsive home and separate dashboards, TR/EN, navigation and notifications | Link and button checks, mobile/desktop rendering, loading/empty/error states, domain boundaries. |
| 6 — QA/deployment | Integration/security tests, production configuration, ER/API docs, README and guides, demo scripts and final packaging | Both demos complete end-to-end on supported stack; explicit fail/blocked test report, all acceptance criteria checked. |

MVP priority: complete Phase 1, then usable vertical slices of Phases 2 and 3 before community feed, advanced search, analytics and company extensions. Prefer end-to-end demonstrable behavior to breadth. No AI feature is required for the core value proposition.

## 9. Preservation checklist

- [ ] Existing student registration/login/logout and administrator authorization regression.
- [ ] Universities, faculties and departments + catalog filter/approval regression.
- [ ] Existing course IDs, description and resource records remain after migration.
- [ ] My Courses lists all attributable contributions and safe editing works.
- [ ] Like/dislike still works for permitted identities, accurate counts checked.
- [ ] Site reviews remain separate and functional.
- [ ] TR/EN and saved theme remain supported.
- [ ] No schema reset or unauthorized deletion; verified database copy and migration record.
- [ ] Existing API envelope and legacy routes remain usable except documented intentional fixes.

These boxes are future regression acceptance tests, not a claim of completed implementation.

## 10. Phase 0 test report

| Test | Expected | Actual | Result |
|---|---|---|---|
| ZIP extraction | Original source accessible | All 24 files found | PASS |
| Original archive preservation | Unmodified ZIP | SHA-256 recorded; extracted baseline committed | PASS |
| Standalone JS parse | 4 files parse | Node v24 syntax checks passed for api.js, main.js, language.js, theme.js | PASS |
| Inline JS parse | All scripts parse | 10 inline scripts checked; all passed | PASS |
| PHP syntax | All PHP files parse | PHP executable absent | BLOCKED |
| MySQL schema load | Legacy schema imports | MySQL/MariaDB executable absent | BLOCKED |
| HTTP auth, CRUD, approvals and voting | Legacy workflows execute | Cannot start PHP/MySQL stack in current environment | BLOCKED |
| Runtime security / browser integration | Permissions, XSS defense, concurrent transactions, mobile appearance verified | No runnable backend; static risks identified only | NOT RUN |
| New system A/B features | Complete workflows | Not implemented in Phase 0 | NOT RUN |

No original application files have been edited. No real database was changed. Proposed next milestone: approve the security-sensitive changes and confirm a PHP 8.2+ with PDO MySQL and modern MySQL/MariaDB test environment (XAMPP is suitable); implement Phase 1 on an isolated project copy and run its gates before advancing.

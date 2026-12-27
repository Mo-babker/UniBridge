# Phase 3 — Professional Mentorship Network

## Scope and preservation
The Phase 2 Git commit is unchanged. The third migration is additive; the original database.sql, 001_core.sql and 002_peer_knowledge.sql retain their checksums. No live database was migrated during development. Peer Knowledge remains independent and unrestricted by mentorship eligibility. PHP 8.2+, PDO, MySQL 8/MariaDB 10.6 and vanilla JS are retained. Students and mentors use the same account, but mentor participation requires independently approved evidence and role grant.

## ER diagram (new and reused relationships)

```mermaid
erDiagram
    kullanicilar ||--o| student_profiles : academic
    bolumler ||--o{ student_profiles : contains
    bolumler ||--o| mentorship_eligibility : configuration
    student_profiles ||--o| student_professional_profiles : professional
    kullanicilar ||--o| mentor_profiles : identity
    kullanicilar ||--o{ user_roles : capability
    mentor_profiles ||--o{ mentor_verifications : evidence
    mentor_profiles ||--o| mentor_experience : details
    mentorship_cycles ||--o{ mentorship_applications : receives
    student_professional_profiles ||--o{ mentorship_applications : applies
    mentorship_cycles ||--o{ mentorship_cohorts : organizes
    mentor_profiles ||--o{ mentorship_cohorts : mentors
    mentorship_applications ||--o| mentorship_assignments : membership
    mentorship_cohorts ||--o{ mentorship_assignments : groups
    mentorship_assignments ||--o{ mentorship_questions : submits
    mentorship_questions ||--o{ mentorship_responses : thread
    mentorship_questions ||--o| mentorship_reviews : rating
    mentorship_applications ||--o{ mentorship_reminders : deduplicates
    kullanicilar ||--o{ notifications : receives
```

10 new InnoDB tables, 47 tables total including the schema migration ledger. Membership and mentor assignment are consolidated in mentorship_assignments; the mentor is inherited from the cohort. Unique application (cycle_id,student_id) and unique question (application_id,period_number) are enforced in the DB. Previous phases' tables are preserved. Historical assignments, questions and response/review rows are not dropped or hard-deleted by the mentorship UI.

## Workflow and rules

- Academic eligibility is derived from the approved student profile and administrator's department setting. Professional profile is separate, and does not duplicate the academic hierarchy. A user can be an alumnus and/or professional, without requiring company affiliation.
- Mentor identity and professional experience are saved under Profile. Evidence is submitted separately, review requires explicit evidence confirmation. Editing a pending identity invalidates pending evidence. Approval grants only the declared mentor capabilities. Revocation disables mentor access and new question allowances until re-verification. Approved identity is locked; availability editable via dashboard. Evidence is not included in mentor search. Admin must verify evidence independently.
- Registered is the pre-application state; each application follows applied → accepted → matched → active → completed. Rejection/suspension are explicit. A cycle starts open, then active with at least one valid assignment and current UTC date in range, then completed or suspended. Accepting or registering does not automatically assign. Administrators choose the match using interests, skills, language and availability. They can reassign matched students before activation, not move existing question history between mentors. Active/open cohorts have a fixed capacity; suspended seats remain reserved. Late manual matching to an active cycle is allowed. Renewal = applying to a new cycle and receiving a new review. Cycle rules are set at creation and immutable to preserve allowance history. Default UI: 3 calendar months, 14 days per question, 6 members, 5 business days response. Start/end inclusive (UTC), period boundaries anchored to the program start, no rollover and no quota accumulation. A late match gets the current period only.
- Question submission, assignment, status changes and response writes are transactional, serialized on the cycle row; duplicate submissions return 409 and do not consume another allowance. DB unique keys are an additional invariant. The next date and remaining quota are computed from server time. Deadline skips Saturday/Sunday, not local public holidays. The response goal is informational. Admin can complete a cycle early by explicit confirmation, leaving unfinished questions read-only. End date blocks new questions; completion is a manual administrative action.
- A private question's body and thread are returned only to its author and approved assigned mentor. Shared questions also allow active/completed students of that cohort. The author selects visibility before submitting. Shared participants may read but cannot reply/rate another student's question. Mentor may request clarification, answer, or mark under review. Author may clarify, close and rate once (1–5); rating is not shown to other cohort students. Admin deadlines expose only status/ID/cohort/mentor/date, not private content. Company roles confer no mentorship visibility. Admins can view student professional profiles for matching; assigned mentors can view cohort member professional details, students see only names/status for applicable members. Eligibility is checked server-side on every student mentorship request. Completed program history remains available for eligible participants; suspended students retain their own history but not other shared threads.
- In-app events use existing notifications. Daily optional CLI job generates one reminder per available period and one ending reminder per application (within seven days), with idempotent DB keys. Links are safe HTTP(S) only; no uploads, video calls, automatic matching, company-partner workflow or email service. Frontend labels are TR/EN; API errors include both legacy Turkish and new English messages, fully localized error mapping deferred.

## API contracts

All routes require bearer authentication, response envelope `{basari,mesaj,veri,error?}`. GET returns data; POST creates; PUT makes state changes. Errors: 400 validation, 401 unauthenticated, 403 permissions, 404 invalid/missing IDs, 409 state conflict/duplicate, 429 rate limit, 500 unexpected server failure. Write rate budget 100 requests per 15-minute user window. Legacy `profile.php?islem=mentor` accepts optional `experience`; professionals need it before submitting evidence.

| mentorship.php?islem= | Method | Payload / return |
|---|---|---|
| verification | GET/POST | Own review history / evidence_description, optional evidence_url |
| availability | PUT | availability (approved mentor only) |
| professional | GET/PUT | Own profile / interests, skills, career_field, goals, language, availability, linkedin?, github? |
| student | GET | Approved eligible student's academic/profile, available cycles, applications, quota, members, allowed question summaries |
| discover | GET | q (name/expertise/title/industry), sayfa; paginated approved mentors only |
| apply | POST | cycle_id, motivation |
| mentor | GET | Verified mentor's cohorts, members/profiles and question summaries |
| question | GET/POST | id / application_id, category, visibility, title, body, project_url? |
| respond | POST | question_id, event (review/clarification_request/student_clarification/answer/close), body if applicable |
| rating | POST | question_id, rating (1–5), feedback? |

| mentorship_admin.php?islem= | Method | Payload / return |
|---|---|---|
| overview | GET | cycle summaries, mentor verification queue, workload, metrics |
| verify | PUT | id, status approved/rejected, checked_evidence true for approval |
| revoke | PUT | mentor_id |
| cycle | GET/POST | id / name, specialization, start_date, end_date, question_days, cohort_capacity, response_business_days, shared_enabled |
| application | PUT | id, status accepted/rejected/suspended |
| cohort | POST | cycle_id, mentor_id, name, specialization, capacity |
| assign | POST | application_id, cohort_id (eligible accepted, or pre-activation matched reassignment) |
| lifecycle | PUT | cycle_id, status active/completed/suspended |

The new frontend pages are mentorship.html, mentor-dashboard.html, mentorship-admin.html; teacher/mentor identity leverages profile.html. Shared safe DOM rendering uses textContent. API uses prepared queries, server permissions and transactions. No private questions in global search or admin metrics.

## File inventory
- backend/migrations/003_mentorship.sql
- backend/services/mentorship.php
- backend/api/mentorship.php, mentorship_admin.php; modified profile.php
- backend/cli/mentorship-reminders.php
- backend/tests/mentorship_integration.py, mentorship_unit.php, mentorship_ui.test.cjs
- frontend/pages/mentorship.html, mentor-dashboard.html, mentorship-admin.html
- frontend/js/mentorship-ui.js, mentorship.js, mentorship-admin.js; modified core-profile.js
- frontend/css/mentorship.css
- updated frontend/index.html and pages/ogrenci.html, admin.html, giris.html, profile.html
- README, Phase_3_Architecture.md, Phase_3_Demo.md and Test_Report.md; Phase_2_Test_Report.md preserved.

## Known limits
Live PHP/MySQL, browser rendering and integration tests were not executable in the development environment. No claim of production validation. Review role changes, backups, MySQL FK behavior and restricted paths on XAMPP. Current MVP keeps full per-user cycle history and admin cycle lists rather than paginating all dashboards; mentor discovery is paginated. Verified mentor evidence is a manual process, not automatic employment verification. No live jobs or cron installed by delivery. Phase 4 industry partnerships, Phase 5 full UX refinement and Phase 6 deployment remain separate.

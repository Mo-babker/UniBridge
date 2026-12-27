# Phase 4 — Industry Partnerships

## Scope and preservation
This optional domain builds on Phase 3. It reuses the Phase 1 tables `companies`, `company_users`, and `company_mentors`, the account system, the professional mentor verification and the existing cohort mechanism. It does not change the original database.sql or migrations 001–003. There is no live database migration or deployment in this delivery. Six new InnoDB tables bring the schema to 53 tables, including the migration ledger. The previous phase commits are retained in Git.

## Data model (new and reused)
```mermaid
erDiagram
    kullanicilar ||--o{ company_users : member
    companies ||--o{ company_users : scopes
    companies ||--o| company_profiles : identity
    kullanicilar ||--o{ company_profiles : owner
    companies ||--o{ company_partnerships : verification_history
    companies ||--o{ company_rep_invites : invites
    kullanicilar ||--o{ company_rep_invites : recipient
    companies ||--o{ company_mentors : affiliation
    mentor_profiles ||--o{ company_mentors : participates
    company_mentors ||--o| company_mentor_details : consent_capacity
    company_mentors ||--o{ company_cohort_sponsorships : sponsors
    mentorship_cohorts ||--o| company_cohort_sponsorships : optional
    companies ||--o{ company_audit_events : activity
```

- company_profiles identifies an owner and optional logo URL.
- company_partnerships stores independent review evidence, decisions, reviewer and dates, including administrative suspension history.
- company_rep_invites keeps invitations, consent and revocation; company_users is the current membership map.
- company_mentor_details extends the existing company_mentors relationship with mentor consent, evidence, capacity, review revision and decision.
- company_cohort_sponsorships is optional per cohort and stores the company association, mentor and historical name as of assignment.
- company_audit_events records partnership, representative, mentor and capacity actions (not question text or student identity).

All new tables use foreign keys. Relationship uniqueness is inherited from composite primary keys; sponsorship is one row per cohort. No destructive migration or database-wide overwrite. Previously hand-created company skeleton rows without company_profiles remain outside this module; Phase 1–3 supplied no company registration workflow. They are not automatically certified or deleted.

## Workflow and permissions
1. A non-admin account submits a company profile, public contact email, website, optional logo URL, and evidence of company identity/authority. This creates a pending partnership and owner membership for managing the application. Claiming an admin role or company status in submitted JSON has no effect. A company email is not treated as automatic proof.
2. Administrator independently checks evidence and explicitly confirms approval or rejection. Approved companies appear in the public directory and may manage company mentors. The company owner can update and resubmit an approved or rejected profile. Resubmission returns it to pending; no identity edits while a request is pending. Admin may suspend and later allow a fresh application; suspension is not automatic approval after reopening.
3. Only the approved company's owner may invite an existing non-admin account by exact email. The recipient explicitly accepts/declines. Accepted users receive the company_representative capability and a scoped company_users membership. Owners or administrators can revoke invitations/memberships; owner removal/transfer is not supported by this MVP. Representatives cannot invite other representatives or edit company identity. An account with membership in multiple companies is scoped separately. The global role is informational; endpoints always enforce the actual company membership and status.
4. Approved-company representatives find verified professional mentors by name/expertise/industry; the search is paginated and returns only mentor professional summaries. Independent alumni mentors remain available to Phase 3 and are not forced to join a company. A mentor nomination supplies an affiliation-evidence description, optional evidence URL, and proposed total student-seat capacity (0–100). The mentor must consent and the administrator must check evidence before approving the relationship. A pending invitation or a verified mentor alone is insufficient. Revision checks prevent stale approval/consent. Mentor or authorized company rep/admin can withdraw/remove affiliation; no history deletion.
5. Capacity is an offer of total reserved seats across the company's sponsored cohorts for that mentor. Count the full cohort capacity of all open/active cycles not past their UTC end date, including unfilled seats. Remaining = max(0, offered minus reserved). Company reps can reduce capacity only at or above existing reservations; increasing the offer requires renewed mentor consent and administrator review. The application serializes all sponsorship/capacity writes on the company row under transaction; cycle creation locks the cycle first. A cohort's sponsor is optional and selected in the existing mentorship administration form. The server verifies company approval, affiliation approval and consent, professional verification, and remaining capacity before reserving. Concurrent creation across different cycles cannot exceed offered capacity. Cohort's mentor and sponsorship are fixed until completion.
6. Company suspension, resubmission, affiliation withdrawal, or revoked mentor affiliation stops new sponsored cohort creation/assignments. Existing students still work with the independently verified mentor; there is no forced reassignment and their threads remain private. Historical sponsor label is the company name at assignment, not a claim of current employment. Completed/suspended/expired cycles release reservations. Independently verified mentor cohorts remain available without a sponsor. Revocation of the mentor's own verification is still subject to Phase 3 permission gates.

## Privacy boundary
Approved public directory exposes name, industry, description, public business contact and website/optional logo link only. Company detail APIs expose profile, approval history, representative names, professional mentor summary, consent and capacity totals. Company representatives have **no** access to student identity/profile/application, cohort membership, questions, responses, ratings, or mentor dashboard on the basis of the company role. Existing mentorship permissions are unchanged; if the same account separately qualifies as a verified assigned mentor or eligible student, it has only its own pre-existing participant permissions. Admin access to private question body is not granted. External logo links use HTTP(S) validation, explicit user action to display, no-referrer and text fallback; no upload or server-side fetch. Private evidence is not public. In-app notifications use the existing notification table and company IDs, not student data.

## API contracts
All endpoints use the original bearer token and JSON envelope. Public directory alone is unauthenticated.
Validation returns 400, invalid authentication 401, lack of scoped permission 403, missing resources 404, duplicate/state/capacity or stale revision conflicts 409, excessive writes 429.
| industry.php?islem= | Method | Request/response |
|---|---|---|
| directory | GET | q, sayfa; paginated approved companies |
| my | GET | Current memberships, incoming representative invitations, own mentor affiliations |
| register | POST | name, industry, description, website, contact_email, logo_url?, evidence_description, evidence_url? |
| company | GET / PUT | id for scoped details / company_id and full profile + evidence for owner resubmission |
| invite_representative | POST | company_id, email (owner only) |
| representative_response | PUT | company_id, decision accepted/declined (recipient) |
| remove_representative | PUT | company_id, user_id (owner/admin, owner protected) |
| mentor_search | GET | company_id, q, sayfa (approved scoped membership) |
| nominate | POST | company_id, mentor_id, offered_capacity, evidence_description, evidence_url? |
| mentor_response | PUT | company_id, revision, decision accepted/declined/withdrawn (mentor) |
| capacity | PUT | company_id, mentor_id, revision, offered_capacity |
| remove_mentor | PUT | company_id, mentor_id (company member/admin) |

| industry_admin.php?islem= | Method | Request/response |
|---|---|---|
| overview | GET | companies, pending partnership requests, accepted-consent affiliation requests, sponsor capacities |
| company | GET | id, profile, representatives, mentors, history, audit |
| review_partnership | PUT | id, status approved/rejected, checked_evidence true on approval, review_note? |
| partnership_status | PUT | company_id, event suspend/reopen, review_note? |
| review_affiliation | PUT | company_id, mentor_id, revision, status approved/rejected, checked_evidence true on approval, review_note? |

Phase 3 mentorship_admin.php cohort POST now accepts optional company_id. Omitted/null preserves independent cohorts; company and mentor must match an approved relationship. Overview adds sponsor_options. Cycle detail adds sponsor_name; participant dashboards display the historical sponsor and approved professional company affiliations. No company question visibility is added.

## File inventory
- New backend: migrations/004_industry_partnerships.sql, services/industry.php, api/industry.php, api/industry_admin.php.
- Modified backend: api/mentorship.php, api/mentorship_admin.php, services/mentorship.php.
- New frontend: pages/industry.html, company-dashboard.html, industry-admin.html; js/industry-ui.js, industry.js, industry-admin.js; css/industry.css.
- Modified frontend: index.html; pages/ogrenci.html, admin.html, giris.html, mentorship.html, mentor-dashboard.html, mentorship-admin.html; js/mentorship.js, mentorship-ui.js, mentorship-admin.js, core-profile.js.
- Tests: industry_integration.py, industry_unit.php, industry_ui.test.cjs.
- Docs: updated README and Test_Report; Phase_3_Test_Report preserved; Phase_4_Architecture.md, Phase_4_Demo.md.

## Limits and future extensions
Manual evidence review; no automatic company registry lookup, verified-email proof, ownership transfer, logo file upload, automated partner matching, internships, events, challenges, project reviews or financial sponsorship processing. Company/admin detail dashboards are not fully paginated; public directory and mentor discovery are. UI labels are Turkish/English; API messages are mixed legacy Turkish/English. An initial approved affiliation's capacity increase temporarily pauses new sponsorship until new review; existing active mentorship is retained. PHP/MySQL and actual browser runtime not available in the development environment. Run all acceptance suites and verify migration on a backup before production. Phase 5 UX integration and Phase 6 deployment remain separate.

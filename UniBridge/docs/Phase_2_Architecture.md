# UniBridge — Phase 2: Peer Knowledge Network

## Status and scope

This source milestone implements the academic knowledge domain independently of professional mentorship. It builds on Phase 1 and preserves the original PHP/PDO/MySQL/HTML/CSS/vanilla-JS stack. No application framework or external service was introduced. **PHP/MySQL runtime execution and real browser rendering remain unverified in the development environment.** See Test_Report.md.

### New workflow

1. An administrator creates a university/faculty/department and approves course submissions through the existing catalog management.
2. The administrator creates an instructor record associated with the university and a course offering for one academic year/semester/instructor.
3. Students browse every approved course, regardless of their own academic profile or mentorship eligibility.
4. A previous student self-attests course completion and contributes a detailed experience for a specific offering. It remains pending until reviewed. Only an administrator who has independently verified completion may mark it verified.
5. Current students see approved experiences, resources, and course questions; they may add a question, resource or experience. A student with an approved experience for that same course may answer questions. Helpful answer toggles are unique per user. New contributions require moderation.
6. Students can post to a separate academic feed, choose category/university/department, add tags/link, comment, react, and report. The feed prioritizes newest approved information, rather than popularity ranking.
7. Admin moderates pending items and reports, can hide offending content without removing its contribution history. Students see their own contribution states.

## Additive database migration

`backend/migrations/002_peer_knowledge.sql` adds 15 tables, taking total count from 22 to 37 (including migrations ledger). Original SQL and Phase 1 migration remain unchanged. No DROP or live data edits. Existing catalog/course/resource/vote data remains the source of truth. Category seed rows are structural labels, not user activity.

| New table | Purpose |
|---|---|
| course_levels | Actual academic level 1–8. Old rows fallback to legacy sinif. API exposes actual level; new legacy sinif is min(4,level) to stay within original CHECK constraint. |
| instructors | University-associated instructor identity; same name does not imply same instructor. |
| course_offerings | Unique course_id/instructor_id/year/semester; references stable course ID. |
| course_experiences | One self-attested experience per author/offering, difficulty/content fields, completion verification and review revision. |
| peer_resource_details | Extra title/kind/review state for canonical legacy resource row, preserving existing resource IDs and voting. |
| peer_description_reviews | Review state of new legacy course descriptions. Existing rows without metadata remain visible as legacy descriptions. |
| course_questions | Course-scoped question/request and review state. |
| course_answers | One answer per author/question, with separate review. |
| course_answer_votes | One helpful vote per answer/user. |
| post_categories | Six bilingual academic categories. |
| community_posts | University/optional department scope, text, optional link and review state. |
| post_tags | Up to 5 tags per post. |
| post_comments | Comments reviewed before publication. |
| post_reactions | One helpful reaction per user/post. |
| content_reports | Target type/ID validated against public content, unique reporter/type/target, decision audit history. Polymorphic target IDs deliberately retain report history if old content is later removed. |

## Important ER relationships

```mermaid
erDiagram
    UNIVERSITELER ||--o{ FAKULTELER : contains
    FAKULTELER ||--o{ BOLUMLER : contains
    BOLUMLER ||--o{ KURSLAR : catalog
    KURSLAR ||--o| COURSE_LEVELS : actual_level
    UNIVERSITELER ||--o{ INSTRUCTORS : employs
    INSTRUCTORS ||--o{ COURSE_OFFERINGS : teaches
    KURSLAR ||--o{ COURSE_OFFERINGS : offered_as
    COURSE_OFFERINGS ||--o{ COURSE_EXPERIENCES : receives
    KULLANICILAR ||--o{ COURSE_EXPERIENCES : authors
    KURSLAR ||--o{ DERS_ACIKLAMALARI : legacy_descriptions
    DERS_ACIKLAMALARI ||--o| PEER_DESCRIPTION_REVIEWS : reviewed
    KURSLAR ||--o{ KAYNAKLAR : learning_resources
    KAYNAKLAR ||--o| PEER_RESOURCE_DETAILS : extends
    KAYNAKLAR ||--o{ KAYNAK_OYLARI : votes
    KURSLAR ||--o{ COURSE_QUESTIONS : questions
    KULLANICILAR ||--o{ COURSE_QUESTIONS : authors
    COURSE_QUESTIONS ||--o{ COURSE_ANSWERS : answers
    KULLANICILAR ||--o{ COURSE_ANSWERS : authors
    COURSE_ANSWERS ||--o{ COURSE_ANSWER_VOTES : helpful
    KULLANICILAR ||--o{ COURSE_ANSWER_VOTES : votes
    POST_CATEGORIES ||--o{ COMMUNITY_POSTS : categorizes
    KULLANICILAR ||--o{ COMMUNITY_POSTS : authors
    UNIVERSITELER ||--o{ COMMUNITY_POSTS : scope
    BOLUMLER o|--o{ COMMUNITY_POSTS : department
    COMMUNITY_POSTS ||--o{ POST_TAGS : tags
    COMMUNITY_POSTS ||--o{ POST_COMMENTS : comments
    COMMUNITY_POSTS ||--o{ POST_REACTIONS : reactions
    KULLANICILAR ||--o{ CONTENT_REPORTS : reports
    KULLANICILAR ||--o{ NOTIFICATIONS : receives
```

## Implementation decisions and compatibility

- Course identity: new submissions use department + course code and lock the department row before matching, so similar names no longer merge erroneously. Existing duplicate codes are not deleted or silently merged. When a match is ambiguous an administrator must review. A course with historical offerings cannot move to a different department. Existing unstructured descriptions remain distinct from term-specific experiences.
- Academic level 1–8 is supported with additive metadata rather than dropping/modifying legacy CHECK constraints. Use the API's returned actual level or COALESCE(course_levels.academic_level,kurslar.sinif) for reporting. Direct SQL against kurslar.sinif alone remains capped at 4 deliberately.
- Offerings are created by an admin using an existing approved course and instructor from its university. Academic year means the starting calendar year, e.g. 2024–25. Students must select an offering and attest that they completed the course. The system does not infer completion from an academic term date alone; no university-record integration exists. Approved self-reported experience is enough for answer eligibility; verification is clearly distinguished.
- Moderation: new experiences, resources, legacy merged descriptions, questions, answers, posts and comments are pending. Old resources/descriptions without metadata are preserved as published legacy content. Removing a resource now hides it instead of deleting votes. New resources posted through legacy API also require review. Existing user-level site-review module remains separate. Hidden/pending content is excluded from public discovery, question answers and vote visibility. The contributor can view their own history. Admin decisions use revision comparison and transactions. Admin review and approval are manual.
- Course resource types: video maps to legacy Media, other types map to Article; peer UI displays the exact extended kind. Document/PDF resources are HTTP(S) links, not uploaded files. Resource voting reuses the existing endpoint and user vote rows. Historical seeded vote totals were not silently rewritten.
- Search: SQL partial matching over approved course, instructor, experiences, resources and Q&A, with academic hierarchy/level/term filters and pagination (20 rows). Related matched content is returned as its course, not as a separate universal result type. Feed search by text/category/university/department/tags is independent.
- Peer users are checked via the shared authenticated student capability, not through mentorship eligibility or department restrictions. Public read of approved academic records is preserved; mutation requires sign-in. Report type and target are validated server-side. Peer writes use a per-user fixed-window budget of 80 operations/15 minutes.
- The separate professional mentorship workflow and company verification remain future phases. No fake professional verification or company partnership was created.
- The new UI uses centralized TR/EN label helpers and existing language/theme preference. Full translation of legacy pages and backend error messages is deferred to Phase 5. No automated toxicity classifier is implied. Resource and comment edits, and restoration of hidden items, are not implemented via the dedicated student interface; students can edit their own experiences/questions/answers, and post edits are supported by the API. Replies in Q&A are modeled as answers; academic-feed comments are supported separately.

## API documentation (new routes)

All use the existing JSON response envelope; list responses typically return `{items,page,has_more}`. HTTP status: 200 success, 201 creation, 400 invalid field, 401 missing token, 403 role/eligibility, 404 inaccessible target, 409 duplicate/stale, 429 write budget. For POST/PUT use JSON and bearer token.

### peer.php

| Method / islem | Request / purpose |
|---|---|
| GET search | q, university_id, faculty_id, department_id, level, instructor, academic_year, semester, sayfa |
| GET course | id → overview, counts, offerings, can_answer |
| GET experiences | course_id, optional offering_id, sayfa |
| POST experience | offering_id, completed=true, difficulty 1–5, general_experience, exam_experience, recommended_resources, advice; optional topics/common_mistakes/preparation_hours/additional_comments |
| PUT experience | id+revision and same content fields; offering remains immutable; resets verification/review |
| GET resources | course_id, sayfa; published resources and own vote |
| POST resource | course_id, kind, title, url, description; pending |
| GET questions | course_id, sayfa |
| POST question | course_id, title, body; pending |
| PUT question | id, revision, title, body (author only) |
| GET answers | question_id, sayfa |
| POST answer | question_id, body; approved previous course experience required |
| PUT answer | id, revision, body |
| POST helpful | answer_id; toggle and count |
| POST report | target_type (experience/resource/description/question/answer/post/comment), target_id, reason, optional details |
| GET mine | type experience/resource/question/answer/post/comment + sayfa, only own rows |

### peer_community.php

| Method / islem | Request / purpose |
|---|---|
| GET categories | Bilingual category labels |
| GET feed | q, category_id, university_id, department_id, sayfa; approved posts only |
| POST post | category_id, university_id, optional department_id, title, body, optional HTTP(S) link, tags array (0–5) |
| PUT post | id, revision, same fields; resets review |
| GET comments | post_id, sayfa (approved comments of approved post) |
| POST comment | post_id, body |
| POST reaction | post_id; toggle helpful reaction |

### peer_admin.php (admin only)

| Method / islem | Request / purpose |
|---|---|
| GET instructors | university_id, sayfa |
| POST instructors | university_id, name |
| GET offerings | course_id, sayfa |
| POST offerings | course_id, instructor_id, academic_year, semester fall/spring/summer |
| GET queue | type experience/resource/description/question/answer/post/comment, sayfa |
| PUT review | type, id, revision, status approved/rejected, optional completion_verified (experience only after independent review) |
| GET reports | pending reports + target details, sayfa |
| PUT report_review | id, decision dismiss/hide |

### Reused routes

- `kurslar.php`: preserves GET/POST/PUT/DELETE routes; handles stable course code identity, extended academic levels and contribution visibility.
- `kaynaklar.php`: canonical resource CRUD and authenticated like/dislike; new resources require review, DELETE becomes hide to preserve history.
- `universiteler.php`: university/faculty/department discovery and management.
- `auth.php`, `profile.php`, `notifications.php`: shared users, credentials, profile, notifications. New academic notifications are rendered by profile UI.

## File and UI map

- `backend/migrations/002_peer_knowledge.sql`, `backend/services/peer.php`
- `backend/api/peer.php`, `peer_community.php`, `peer_admin.php`
- `frontend/pages/peer.html` (discovery), `peer-course.html` (term experiences/resources/Q&A), `peer-community.html` (feed), `peer-my.html` (own contributions), `peer-admin.html` (instructors/offerings/moderation).
- `frontend/css/peer.css` and `frontend/js/peer-*.js` modular safe DOM rendering.
- `frontend/index.html`, existing student/admin dashboard links, legacy course detail navigation, login return URL allowlist, 1–8 year selectors, language labels and notification display integrated.
- CLI `demo-peer.php` optional fictional demo seeder. Integration tests `peer_integration.py`, `peer_unit.test.cjs`, `peer_browser_mock.cjs`; Phase 1 suite updated for resource moderation.
- `docs/Phase_2_Demo.md` contains a manual walkthrough. `docs/Test_Report.md` records actual and blocked tests.

The Phase 2 branch is based on Phase 1 commit cbbe8e4. Install and validate against a disposable XAMPP environment and a restored legacy database copy before production.

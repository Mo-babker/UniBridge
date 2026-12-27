# UniBridge Phase 1 — Database and Core Architecture

## Scope and implementation status
Phase 1 extends the original PHP/MySQL/vanilla-JS application, not a replacement framework.
The original `muhendislik_platform/backend/database.sql` is byte-for-byte unchanged. The source checkout starts from baseline commit `9e6659a`. All new database tables are additive. PHP 8.2+ and MySQL 8.0+ or MariaDB 10.6+ are the intended deployment stack; no runtime certification is made until the included tests run against an actual server.

## ER diagram – existing and added core tables

```mermaid
erDiagram
    KULLANICILAR ||--o{ OTURUMLAR : sessions
    UNIVERSITELER ||--o{ FAKULTELER : contains
    FAKULTELER ||--o{ BOLUMLER : contains
    UNIVERSITELER ||--o{ KURSLAR : has
    FAKULTELER ||--o{ KURSLAR : has
    BOLUMLER ||--o{ KURSLAR : has
    KULLANICILAR o|--o{ KURSLAR : contributes
    KURSLAR ||--o{ DERS_ACIKLAMALARI : describes
    KULLANICILAR ||--o{ DERS_ACIKLAMALARI : writes
    KURSLAR ||--o{ KAYNAKLAR : contains
    KULLANICILAR o|--o{ KAYNAKLAR : contributes
    KAYNAKLAR ||--o{ KAYNAK_OYLARI : receives
    KULLANICILAR ||--o{ USER_ROLES : extra_capabilities
    KULLANICILAR ||--o| STUDENT_PROFILES : academic_profile
    BOLUMLER ||--o{ STUDENT_PROFILES : department
    BOLUMLER ||--o| MENTORSHIP_ELIGIBILITY : eligibility
    KULLANICILAR ||--o| MENTOR_PROFILES : identity
    BOLUMLER o|--o{ MENTOR_PROFILES : graduated_department
    MENTOR_PROFILES ||--o{ MENTOR_VERIFICATIONS : evidence
    COMPANIES ||--o{ COMPANY_USERS : representatives
    KULLANICILAR ||--o{ COMPANY_USERS : represents
    COMPANIES ||--o{ COMPANY_MENTORS : participates
    MENTOR_PROFILES ||--o{ COMPANY_MENTORS : affiliates
    KULLANICILAR ||--o{ NOTIFICATIONS : receives
    YORUMLAR { int id PK }
    SITE_AYARLARI { varchar anahtar PK }
    AUTH_RATE_LIMITS { char scope_key PK }
    SCHEMA_MIGRATIONS { varchar version PK }
```

## Schema additions

| Table | Purpose and keys |
|---|---|
| schema_migrations | Version and checksum ledger. |
| user_roles | PK user_id + role; separately granted capabilities. Existing admin/student role in kullanicilar stays authoritative. |
| student_profiles | One per user, department FK, academic year, review state, revision for stale-review prevention. |
| mentorship_eligibility | One row per department; default absent/off. |
| mentor_profiles | One per user; alumni and professional signals can coexist; no client-controlled verification. |
| mentor_verifications | Evidence/reference and reviewer metadata structure, used in Phase 3. |
| companies | Company identity and partnership status structure for Phase 4. |
| company_users | Scoped company membership relation. |
| company_mentors | Scoped mentor/company affiliation. |
| notifications | Per-user JSON event and read state. |
| auth_rate_limits | Fixed 15-minute counters indexed by hashed scope and window. |

All added tables use InnoDB and utf8mb4. The 11 original tables plus 10 extension tables and migration ledger give 22 tables after migration. The new student academic year supports 1–8; the original course-year constraint remains 1–4 until the catalog migration in Phase 2.

## API contracts

All endpoints retain the legacy JSON envelope `basari`, `mesaj`, `veri`; errors additionally include `error`. Authenticated calls use `Authorization: Bearer TOKEN`. New tokens are 32 random bytes represented as hex, hashed at rest. Legacy unexpired tokens upgrade on valid use; absolute 30-day max age and sliding 7-day expiry apply. The old seeded admin hash is blocked; rotate the account explicitly using the CLI.

| Method | Endpoint | Authorization and behavior |
|---|---|---|
| POST | auth.php?islem=kayit | Public; validates registration, ignores role claims, 10–72 byte password for new accounts, returns token/account. |
| POST | auth.php?islem=giris | Public; accepts email or student number, rate-limits, returns token/account. |
| POST | auth.php?islem=cikis | Revokes token; idempotent. |
| GET | auth.php?islem=profil | Authenticated; legacy user shape + roles, academic_profile, mentor_approved. |
| GET | profile.php?islem=me | Same as auth profile. |
| PUT | profile.php?islem=academic | Student; {department_id, academic_year}; changing affiliation/year resets review. |
| GET | profile.php?islem=pending&sayfa=1 | Admin; 50 pending profile records, revision, department hierarchy. |
| PUT | profile.php?islem=review | Admin; {user_id, revision, status: approved/rejected}; rejects stale decisions with 409, writes notification transactionally. |
| GET | profile.php?islem=eligibility | Admin; all departments and configured eligibility. |
| PUT | profile.php?islem=eligibility | Admin; {department_id, enabled: boolean}. |
| GET | profile.php?islem=mentor | Authenticated user; own mentor identity (or null). |
| PUT | profile.php?islem=mentor | Authenticated user; claims/evidence-free draft; alumni/professional flags, alumni department/year if alumni, job title/industry if professional, employer optional, expertise, languages, availability, interests optional. Verification remains pending. |
| GET | notifications.php?sayfa=1 | Authenticated user's own notifications, 50 per page. |
| PUT | notifications.php | {id}; mark own notification read, cross-account access 404. |
| PUT | kurslar.php?id=X&islem=own | Student's own unpublished course draft only; resubmits to review. |
| POST | kaynaklar.php?islem=oy&id=X | Auth required; vote identity server-derived; legacy guest identities no longer accepted. |

## Permissions
- Catalog of approved courses remains public; student contribution APIs are authenticated. Pending/rejected course detail and resources are visible to owner/admin only.
- Students never get an admin role through registration or profile update. For mentorship, `ubRequireEligible` requires a student role, an approved academic profile and a department explicitly enabled by an admin. Both literature/technical students can still contribute to the academic catalog.
- `ubMentorApproved` requires approved verification status and the matching administrator-granted mentor capability. Draft profile never grants such capability. Full mentor verification and capability-grant workflow is Phase 3, not presented as complete in Phase 1.
- Company structure is schema-only in Phase 1; no public company-management endpoints or implicit student access.
- Administrator profile approval requires external enrollment verification by the person using the admin screen; there is no automatic registrar integration.

## Compatibility and intentional changes
- Keep all original application files, routes, database table/ID identities, API response envelope, theme, and existing course/resource/feedback operations.
- New passwords are at least 10 bytes. Existing valid passwords continue to authenticate, unless a known unsafe default admin password is used.
- Newly written tokens are hashed; browser tokens are tab-scoped sessionStorage rather than persistent localStorage, and legacy stored tokens migrate once. XSS defenses were improved by escaping displayed legacy fields and validating URLs; sessionStorage is not an HttpOnly cookie and does not itself prevent script-based theft. A full CSP/production security review is still needed.
- Guest voting removed by approved design; authenticated vote toggle remains. Historical counts and old guest vote rows are retained to avoid silent historical data alteration. Preflight reports discrepancies; reconciliation requires a separate data decision.
- Existing course owner-only draft editing is now supported, shared published catalog updates remain admin-only. Course hierarchy checked; owner/contributor My Courses query improved. Full deduplication/long academic level migration is deferred to Phase 2.
- Academic parent deletion is blocked if known dependent records exist; database FKs protect additional profile dependencies. No destructive migration executed.
- PHP includes use prepared statements; response messages are generic for unhandled server errors. Legacy language coverage is still partial and dynamic server error messages remain Turkish.
- App URL is automatically derived from loaded api.js so the project folder can be renamed. Same-origin is default, explicit frontend origin can be configured. No fake verified mentor/company/real user created.

## Files
New: `backend/.env.example`, `backend/migrations/001_core.sql`, `backend/services/core.php`, `backend/api/profile.php`, `backend/api/notifications.php`, `backend/cli/{migrate,preflight,create-admin,cleanup}.php`, protected-directory .htaccess files, `backend/tests/{frontend.test.cjs,integration.py,static_check.py}`, `frontend/pages/{profile,core-admin}.html`, `frontend/js/{core-profile,core-admin}.js`, `frontend/css/core.css`, root .gitignore and docs.

Modified: `backend/{.htaccess,config/veritabani.php,middleware/yardimci.php,api/auth.php,api/kurslar.php,api/kaynaklar.php,api/universiteler.php}`; `frontend/js/api.js`; `frontend/pages/{admin,ogrenci,ders-detay,kayit,giris,universiteler,yorumlar}.html and frontend/index.html`; root README.

## Phase acceptance
Code and static checks completed. Database migration, PHP lint, live API and browser end-to-end tests are blocked in the development environment (PHP/MySQL binaries absent and package install not permitted). Run the provided integration suite on a disposable XAMPP database and validate migration on a copy of the original database before approving Phase 2. See Test_Report.md and README.md.

# UniBridge — Phase 5: Frontend Integration & UX
Modular university knowledge and mentorship platform, evolved from the Engineering Education Platform. Phase 5 adds shared responsive navigation, an integrated role-aware dashboard, cross-module search, and a notification inbox over the existing independent academic, mentorship, and industry systems. PHP/MySQL and actual browser runtime validation are still required.

## Requirements
- XAMPP or Apache 2.4, PHP 8.2+ with PDO MySQL and preferably mbstring, MySQL 8.0+ or MariaDB 10.6+.
- Python 3 and Node.js for the optional integration/frontend test suite.
- Apache must honor .htaccess (AllowOverride All or corresponding FileInfo/AuthConfig/Options permissions); ensure Authorization is forwarded to PHP and direct web requests to backend configuration/CLI/tests/migrations and SQL files return 403. Use HTTPS in production.
- No Composer or Node build is necessary.

## Fresh installation (Windows XAMPP)
1. Extract the archive. Copy **muhendislik_platform** into `C:\xampp\htdocs\` (or the configured document root). Start Apache and MySQL. Do not import the old database.sql for a fresh install; it contains demo credentials and fictional data.
2. Open phpMyAdmin or MySQL CLI, and create a fresh database and application account. Replace the example password with a unique password. Match the user host to your installation.

```sql
CREATE DATABASE muhendislik_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'unibridge'@'localhost' IDENTIFIED BY 'replace-with-a-strong-password';
GRANT ALL PRIVILEGES ON muhendislik_platform.* TO 'unibridge'@'localhost';
```

3. Copy `backend/.env.example` to `backend/.env` (not .env.txt). Set DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS. Local XAMPP default root/empty password can be used for a disposable development setup only, but a dedicated user is recommended. For production, separate the migration/admin CLI DB credentials from the web runtime account, granting only necessary CRUD rights after schema setup. .env is git-ignored. Keep APP_ALLOWED_ORIGIN blank for same-origin requests.
4. In PowerShell:

```powershell
cd C:\xampp\htdocs\muhendislik_platform\backend
C:\xampp\php\php.exe cli\migrate.php
C:\xampp\php\php.exe cli\create-admin.php admin@your-university.example "UniBridge Administrator"
```

The administrator password is generated securely and displayed once. Save it in a password manager. Do not reuse admin123/password. Do not commit credentials.
5. Open http://localhost/muhendislik_platform/frontend/ in a browser. Sign in with the admin created above, use the existing admin dashboard to create your university, faculties and departments. Then visit **Profiles & Eligibility** from the sidebar to approve eligible technical departments.
6. Register a student using the existing registration page. Visit **Academic Profile** from the student dashboard and select the department and academic year. Admin verifies the student and approves the profile; engineering eligibility only becomes true when both checks pass. Nontechnical students still have academic catalog access. Mentor identity requires independent verification via Mentor Dashboard and Mentorship Administration.
7. Open Peer Knowledge from the homepage or student dashboard. Use the admin sidebar Peer Knowledge Administration to add instructors and course offerings, review submitted experiences/questions/answers/resources, community posts/comments, and reports. New resources from either frontend require approval.
8. For a separate runnable demo dataset, see docs/Phase_2_Demo.md (disposable database only, name must contain demo).
9. For Phase 3, see docs/Phase_3_Demo.md. Register a mentor, save identity with experience, request verification, and review in Mentorship Administration. Create a cycle, accept student applications, assign cohorts, activate, and test the periodic question workflow.
10. For Phase 4, use Company Dashboard to register a company with evidence, then admin Industry Partnerships to review. Invite a verified professional mentor, obtain their consent, verify affiliation, and reserve capacity in the existing Mentorship Administration cohort form. See docs/Phase_4_Demo.md.

## Upgrade an existing installation
For a working Phase 4 installation, back up the project and DB; extract this version over a test copy, preserve your existing backend/.env, and keep migrations 001–004 unchanged. Phase 5 does not require a new migration. Sign in to the new dashboard at frontend/pages/dashboard.html. See docs/Phase_5_Demo.md.

Do not import database.sql over your current database. Back up the existing database and entire project directory, and restore a copy under a separate test DB name first.

Example backup using the XAMPP MySQL utility (PowerShell: use --result-file instead of shell redirection, which may change encoding):
```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction --routines --triggers --result-file=C:\backup\legacy-before-phase1.sql muhendislik_platform
```
Configure .env for the restored test copy; then run `php cli/preflight.php` (read-only) and `php cli/migrate.php`. Run it twice: the second run must show 001_core.sql, 002_peer_knowledge.sql, 003_mentorship.sql and 004_industry_partnerships.sql as already applied. Compare the number and sample rows of all legacy tables with the backup. Do not enable production until tested. MySQL DDL auto-commits, so rollback is restore from the verified backup, not a blanket DROP statement. The migration checks for partial legacy schemas and changed applied migration checksums, uses a database advisory lock and does not drop existing tables. Preflight flags hierarchy, duplicate code, vote-count and legacy token issues rather than automatically changing historical records.

If previously using the legacy demo admin, rotate the existing account explicitly (revokes its sessions and sets a generated password):
```powershell
C:\xampp\php\php.exe cli\create-admin.php admin@platform.com "Administrator" --rotate-existing-admin
```

## Tests and verification
See docs/Test_Report.md for what was actually executed in the development environment. The PHP/MySQL runtime was not available here; the application has not been certified live.

On a **disposable** test database only, configure the app to that database, migrate, create an admin, and run:
```powershell
cd C:\xampp\htdocs\muhendislik_platform\backend
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
node tests/frontend.test.cjs
node tests/peer_unit.test.cjs
node tests/mentorship_ui.test.cjs
node tests/industry_ui.test.cjs
node tests/phase5_ui.test.cjs
python tests/static_check.py
C:\xampp\php\php.exe tests\industry_unit.php
C:\xampp\php\php.exe tests\mentorship_unit.php
$env:UNIBRIDGE_TEST_API="http://localhost/muhendislik_platform/backend/api"
$env:UNIBRIDGE_TEST_ADMIN_EMAIL="admin@your-university.example"
$env:UNIBRIDGE_TEST_ADMIN_PASSWORD="YOUR_TEST_PASSWORD"
$env:UNIBRIDGE_TEST_CONFIRM="disposable"
python tests/integration.py
python tests/peer_integration.py
python tests/mentorship_integration.py
python tests/industry_integration.py
Remove-Item Env:UNIBRIDGE_TEST_ADMIN_PASSWORD
```
A Python integration run writes labeled fixture users, courses, profiles, departments; do not run on production. It exercises authentication, permissions, academic profiles, eligibility, notifications, mentor draft, course approvals and voting. Visual/manual checks: verify all two new dashboard entry links, TR/EN labels, profile save, admin review, notification read, responsive layouts and safe output of a course description containing HTML. Ensure visiting backend/database.sql or .env returns 403. Repeat with a legacy DB copy, compare row counts, and verify existing login and courses before Phase 3.

### Troubleshooting
- 500 / database connection: confirm MySQL running, credentials, PDO MySQL enabled and migration completed. Read local Apache PHP logs; no debug exceptions exposed to clients.
- 401: sign in again; tokens are tab-scoped and sessions are revoked on logout. Absolute lifetime is 30 days.
- 403 on vote: sign-in required; guest voting intentionally removed.
- Cannot approve a student: admin must verify enrollment, profile must be pending; refresh the queue if revision changed. Department enablement alone cannot enroll a student.
- Database foreign key errors: avoid deleting in-use academic records; review dependencies.
- 429: authentication budget resets at the next 15-minute window.
- Configure a daily cron/Task Scheduler run for `php cli/cleanup.php` to remove expired sessions and old auth-rate rows; run `php cli/mentorship-reminders.php` daily for idempotent period/ending reminders.
- Production deployment: enforce HTTPS, deny direct backend private file paths and directory listing, use least privilege, keep demo accounts out, secure backup retention, restrict CORS, and run the actual tests. Do not expose PHP errors in production.

## Documentation
- docs/Phase_0_Audit.md — original audit.
- docs/Phase_1_Architecture.md — updated ER, API contracts, core permissions and changes.
- docs/Test_Report.md — Phase 5 actual and blocked testing.
- docs/Phase_5_Architecture.md — navigation, dashboard, search, inbox and integration contracts.
- docs/Phase_5_Demo.md — XAMPP upgrade and desktop/mobile acceptance checklist.
- docs/Phase_4_Test_Report.md — preserved Phase 4 test report.
- docs/Phase_4_Architecture.md — company hierarchy, review, permissions, sponsorship, API and inventory.
- docs/Phase_4_Demo.md — fictional company partnership demonstration.
- docs/Phase_3_Test_Report.md — preserved Phase 3 testing report.
- docs/Phase_3_Architecture.md — mentorship ER, API, access permissions, scope and file inventory.
- docs/Phase_3_Demo.md — complete fictional mentorship demonstration.
- docs/Phase_2_Test_Report.md — previous milestone test report.
- docs/Phase_2_Architecture.md — updated ER, schema, API, permissions.
- docs/Phase_2_Demo.md — fictional demo dataset and walkthrough.
- docs/Phase_1_Test_Report.md — previous milestone report.
- docs/Legacy_README.md — preserved original project documentation.

## Next phases
Phase 5: full frontend integration and bilingual UX. Phase 6: live QA and deployment.

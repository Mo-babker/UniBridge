# Phase 6 release notes

## Verified functionality

- University-wide discovery, filters, historic course offerings and instructor-linked experiences, study links, moderated questions and answers, community posts, reactions and reports.
- Academic profile approval and technical eligibility, mentor identity verification, professional profile, applications, cohort assignment and capacity, periodic private or shared questions, replies, student ratings and program completion.
- Company approvals, scoped representative invitations, mentor consent, affiliation review, optional sponsorship and seat accounting.
- Shared login, dashboard counts, notification inbox and links, integrated search, theme and language switching. The release includes a six-account disposable demonstration.

## Architecture and performance

The frontend still calls PHP endpoints directly. The backend continues to use PDO and the same schema. Mentor discovery now fetches the eligible profiles and public affiliations in at most two data queries per page. The original implementation fetched each mentor separately. Community tags are fetched in one batch per nonempty page. The sponsor options query aggregates reserved seats by company and mentor together. Transactional capacity enforcement continues to use its original checks. These are changes in query count, with no latency or throughput claims.

The API rejects multipart uploads with 415. Resource submissions and evidence still use HTTP(S) links. The course selector now fits the available mobile width. Search, dashboard and inbox retry paths clear obsolete error notices. The original migration scripts are included unchanged. There is no phase-specific schema upgrade.

## Limits and follow-up work

- No production host, public domain or certificate was configured. Validate the target OS and database engine, TLS, backups, log handling and capacity before rollout.
- The tests cover local Chromium. Real devices, Safari, Firefox, Windows XAMPP, Oracle MySQL, production-sized loads and a formal accessibility audit remain unverified.
- Some legacy controls and API messages mix Turkish and English. Switching language reloads the current page and can discard unsaved entries. The contact form opens a local mail client.
- Verification is manual. No institutional enrollment feed, external identity verification or automatic company registry check is connected. File storage and outbound email delivery are outside this release.
- Review old installations for seeded accounts and inconsistent vote totals. The installer intentionally preserves historical data. Plan reconciliation with the data owner.
- Some dashboard detail lists still load all matching records. Profile larger installations before adding indexes or changing pagination. Review real-device navigation and complete the remaining translations first.
- Further product options include institutional sign-in, opt-in reminders by email, internship listings and additional mentor matching criteria. The current matching decision belongs to the administrator.

## File inventory relative to Phase 5

Under muhendislik_platform, the release changes backend/api/mentorship.php, backend/api/peer_community.php, backend/services/industry.php, backend/middleware/yardimci.php, backend/cli/demo-peer.php, frontend/css/unibridge.css and frontend/js/{search,workspace,inbox}.js. It adds backend/cli/demo-program.php. Tests under backend/tests add demo_browser.cjs and release_checks.py and update peer_integration.py, industry_integration.py and phase5_browser_mock.cjs.

README.md and docs/Test_Report.md are updated. Added docs include Installation.md, Deployment.md, Admin.md, Demo.md, API.md, Testing.md, Database.html, Release.md, Phase_5_README.md and Phase_5_Test_Report.md.

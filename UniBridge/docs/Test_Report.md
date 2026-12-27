# Phase 6 test report

The release was exercised on isolated Linux loopback services with Apache 2.4.71, PHP 8.4.27 and PDO MySQL, MariaDB 11.8.9 and headless Chromium 156. All accounts and databases were disposable. No external deployment was performed.

## Final results

The last HTTP run passed 380 checks. The four main suites logged 362 requests and the local release suite checked 18 additional responses. Expected denials are successful test outcomes. Counts exclude browser activity, previous reruns and extra response field assertions.

| Test | Expected | Observed | Result |
|---|---|---|---|
| Core HTTP | Registration, login/logout, invalid credentials, duplicate accounts, authenticated dashboard, eligibility, notification isolation, legacy courses and voting | 60 HTTP checks and associated assertions passed | Pass |
| Peer HTTP | Faculty-independent discovery, instructor offerings, author-only edits, moderation, resources, Q&A, approved post filtering and tags | 86 HTTP checks passed, including cross-account edit denial | Pass |
| Mentorship HTTP | Eligibility gates, both mentor types, verification, application, assignment, cohort capacity, private/shared visibility, duplicate period, responses and completion | 110 HTTP checks passed, including concurrent submissions | Pass |
| Industry HTTP | Partner approval, scoped roles, mentor consent, seat limit, admin sponsor totals, suspension and continuity | 106 HTTP checks passed, including concurrent reservations | Pass |
| Apache and JSON contract | Protect internal paths, require sign-in, reject invalid IDs, malformed or oversized input and uploads, return empty results | 8 private paths returned 403, 2 anonymous requests returned 401, 3 bad requests returned 400, 1 oversized request returned 413, 1 multipart request returned 415 and 3 searches returned empty lists | Pass |
| Fresh database | Load clean schema and run migrations twice | First pass installed 001–004. Second pass skipped all four. 53 tables present | Pass |
| Legacy database | Upgrade a disposable copy of the bundled original schema and preserve records | Before/after ordered row digests matched for all 11 legacy tables. Repeat migration skipped all four. Earlier API regression suite also passed on this copy | Pass |
| PHP and JS syntax | Parse all runtime files | 30 PHP files linted. 23 standalone and 10 inline JS scripts parsed | Pass |
| Unit checks | Period boundaries, business days, seat arithmetic, browser helpers and route selection | 15 PHP checks and 67 JavaScript assertions passed | Pass |
| Mocked browser workflows | Empty search, submission, moderation, theme, language, inbox, search error and recovery | Both Playwright suites passed. Temporary 503 displayed a retry control and successful retry cleared the error | Pass |
| Live browser story A | Literature reader compares terms and resources and submits a question | Two guidance panels, earlier answer and resource visible. New submission entered review. Mentorship eligibility restriction displayed | Pass |
| Live browser story B | Engineering student applies, administrator assigns, mentor answers and student rates | Five independent logins, sponsored cohort activation, private question, inbox links, review, answer, 5/5 rating and cycle completion succeeded | Pass |
| Layout audit | No document-wide horizontal overflow or unexpected redirects at two widths | 26 routes checked at 390 and 1280 CSS pixels, no uncaught page errors | Pass |
| Seed restrictions | Avoid duplicate data and production-mode seeding | Full seed produced six credential pairs. Duplicate and production-mode attempts refused | Pass |
| Scheduled CLI | Execute cleanup and repeat reminders without errors | Both completed. No due reminders were present, so creation of due notifications was not exercised by this check | Pass for idle run |
| DB reference | Open the offline reference and match live schema | Chromium found six diagrams, 53 table sections, 87 foreign key edges and no broken HTML fragment links | Pass |

## Findings and fixes

- The original bundled sample produced three resource vote counter mismatches and one legacy default administrator warning before migration. The migration preserved the data. A new installation excludes the old seed. The final fresh test database returned zero on all five preflight checks.
- The mobile course page exceeded the viewport by five pixels. Constraining the term filter and grid fixed the overflow in the rerun.
- The mock language setup overwrote the selected language at reload. It now initializes only when no selection exists. The live test also waits for course content to settle and opens both disclosure panels before checking the text.
- Discovery and feed queries were batched, and sponsor seat totals were grouped. The regression suite verifies returned content and capacity values. No production performance benchmark was performed.

## Scope

These tests establish the recorded behavior on the listed stack. The layout test measures document width, URL destination and script errors. It does not verify every visual detail or every interaction. The defensive checks cover authorization, isolation, request validation, prepared-query handling of apostrophes and private path denial. They do not establish resistance to all attacks or constitute an independent penetration test. No dedicated injection attack suite was run. Windows XAMPP, Oracle MySQL, other browsers and production hosting remain unverified. See Testing.md for repeatable commands and Release.md for remaining limitations.

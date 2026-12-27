# Phase 1 — test report

**Status:** source implementation and frontend/static checks finished; live database/PHP validation blocked. Do not treat the milestone as production-ready.

## Executed results

| Test | Expected | Actual | Result |
|---|---|---|---|
| Original SQL preservation | No change to original database.sql | git diff against baseline returned no difference | PASS |
| Original ZIP preservation | Original archive stays unchanged | Original uploaded ZIP untouched; copied baseline was branched | PASS |
| JS syntax | All standalone and inline scripts parse | 6 standalone and 9 inline scripts after redundant home session script removal parsed with Node | PASS |
| Local script/style references | Referenced local files exist | All found by static checker | PASS |
| Frontend unit checks | Relative API path, escaped HTML, unsafe URLs, session migration/cleanup | 11 assertions passed | PASS |
| Integration harness syntax | Valid Python | py_compile finished | PASS |
| Whitespace patch audit | No git diff check problems | git diff --check returned 0 | PASS |

## Blocked/not executed

| Live test | Expected | Actual | Result |
|---|---|---|---|
| PHP syntax lint | All PHP files lint | PHP not installed | BLOCKED |
| Fresh migration | Empty DB receives original schema without demo seeds + 001_core | MySQL/MariaDB not installed | BLOCKED |
| Legacy migration, repeatability | Original records retained, version ledger skips applied migration, no duplicate rows | No database server available | BLOCKED |
| Auth HTTP | Register, login, profile, logout, duplicate and malformed requests, rate limits, default admin reset | Integration harness provided, not executed | BLOCKED |
| Student/profile authorization | Role injection fails, profile approval only admin, stale revision rejected | Harness provided, not executed | BLOCKED |
| Eligibility | Technical student approved/enabled true; literature false; peer catalog accessible | Harness provided, not executed | BLOCKED |
| Mentor identity | Draft saved; spoofed verification ignored; verified capability absent | Harness provided, not executed | BLOCKED |
| Notifications | Own read allowed; cross-user read denied | Harness provided, not executed | BLOCKED |
| Legacy course approval and voting | Pending visibility, owner edit, approved discovery, resource CRUD and vote toggle | Harness provided, not executed | BLOCKED |
| Concurrent voting and account races | No duplicated votes, accurate counter delta; review optimistic concurrency | Requires live database concurrency testing | NOT RUN |
| Full browser visual test, mobile/accessibility | Both new profile pages and legacy flows operate | No live backend to render meaningful authenticated state | NOT RUN |
| Company approvals, mentor verification and cycles, course experiences/Q&A | Later-phase features | Only Phase 1 identity foundations present | NOT APPLICABLE |

An attempt to install PHP/MySQL packages failed because the environment is non-root and has no package-manager lock access. No privileged workaround was attempted. Use the commands in README.md on your XAMPP test database. Backend implementation and migration should be treated as **unverified until live tests pass**. Historical vote counts may not match old vote rows and remain intentionally unchanged until an agreed reconciliation.

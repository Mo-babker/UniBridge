# Phase 2 test report

**Status: source implemented, static/unit checks passed; runtime acceptance blocked in this environment.** The Phase 1 report is preserved as Phase_1_Test_Report.md.

| Test | Expected | Actual | Result |
|---|---|---|---|
| Legacy storage/schema preservation | Original database.sql and 001_core.sql unchanged | git diff against Phase 1 finds no difference | PASS |
| New frontend script syntax | All standalone JS and inline scripts parse | Node checked 12 standalone and 9 inline scripts | PASS |
| Static frontend references | Local stylesheet and script paths exist | static_check.py passed | PASS |
| Shared frontend helper regression | Relative URL, HTML escaping, safe URLs, session token | 11 assertions passed | PASS |
| Peer frontend helpers | TR/EN/term/status labels, safe link, literal DOM text, hierarchy filters | 12 assertions passed using small fake DOM | PASS |
| Integration test Python syntax | Both standard-library HTTP harnesses compile | py_compile passed | PASS |
| PHP lexical delimiter sanity | No lexer error or unbalanced delimiters outside strings/comments | PHP files statically lexed using Pygments; not a PHP parser or executable lint | PASS (limited) |
| Git whitespace checks | No malformed whitespace patch | git diff --check returned 0 | PASS |
| Mock browser test | Discover, empty state, Mythology, submit payload, tabs, votes, Q&A, community, admin, mobile | Playwright installed, but system Chromium points to missing /usr/lib/chromium/chromium and bundled Chromium cache is absent | BLOCKED |
| PHP executable lint | All PHP files accepted by php -l | PHP not installed | BLOCKED |
| Fresh and legacy migrations | Existing database retained; 001/002 applied with checksums; repeat is safe | MySQL/MariaDB not installed | BLOCKED |
| Phase 1 auth/courses/resource regression | All live HTTP tests pass, with new pending-resource approval | Harness adapted, no server | BLOCKED |
| Peer course search and cross-faculty scenario | Mythology and Data Structures, same name separated by university, 1–8 levels, instructor/term filters | tests/peer_integration.py provided, not run | BLOCKED |
| Experience/QA scope | Pending not public, completion self-attestation, no impersonation, answer eligibility, helpful vote uniqueness | HTTP harness provided, not run | BLOCKED |
| Resource and community | Pending/published resources, safe URLs, report/hide, post/reaction/comment, owner visibility | HTTP harness provided, not run | BLOCKED |
| Demo seeding and full manual scenario | Fictional isolated dataset, student/administrator complete flow | Demo script and instructions provided, not run | BLOCKED |
| Concurrency/security/production visual tests | Transactions, correct permissions, no UI overlap and accessibility problems | Live stack unavailable; no claim of actual rendering or production certification | NOT RUN |

Runtime blockers: Phase 1 package installation failed for non-root package-manager lock access. Phase 2 local Chromium startup failed because the executable was absent. No fake backend execution or screenshots are represented as tested. Use a disposable XAMPP database, run both HTTP suites, and inspect the manual demo and mobile layout before any production or hackathon claim.

## Commands run

```
python backend/tests/static_check.py
node backend/tests/frontend.test.cjs
node backend/tests/peer_unit.test.cjs
python -m py_compile backend/tests/integration.py backend/tests/peer_integration.py
git diff --check
```

The browser harness is optional and uses explicitly mocked API responses; even a future pass does not validate PHP/MySQL. On a machine with Playwright + Chromium, run `node backend/tests/peer_browser_mock.cjs`; optionally set `CHROMIUM_PATH` to an installed compatible browser executable. A real visual check requires a running server.

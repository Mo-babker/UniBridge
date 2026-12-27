# Phase 4 demo — fictional industry partnership

Use a disposable DB and clearly label fictional companies, mentors and evidence. No real company or professional has been automatically registered or verified.

1. Back up your project and migrated Phase 3 database. Preserve backend/.env while replacing project source. Start XAMPP Apache/MySQL. In backend run:
   ```powershell
   C:\xampp\php\php.exe cli\migrate.php
   ```
   001–003 should be already applied; 004_industry_partnerships.sql is additive. Repeat to confirm all four are already applied.
2. Create a fictional DEMO Company Owner account and log into Company Dashboard. Register "DEMO AI Industry Partner" in Technology, public fictional contact email, `https://example.test` website, optional logo URL, and fictional authority-evidence description. It should be pending and absent from Industry Partners directory.
3. Admin account → Industry Partnerships → Partnership review queue. Independently check the fictional test evidence (real companies need genuine evidence), confirm review and approve. Directory now shows this company. It can manage company mentors.
4. Optional: register a DEMO Representative account. The company owner enters that account's exact email in Company Dashboard and invites. Representative logs in, opens Company Dashboard, accepts. Confirm they can access the company panel but not another company or Mentorship Administration. Owner can revoke later.
5. Use a separately verified professional mentor from Phase 3 (or create one according to Phase_3_Demo.md). Approved company owner/representative searches for the professional mentor, nominates them with affiliation evidence and total offered capacity of 6. Verify the mentor sees the invitation in Company Dashboard → My mentor affiliations; they consent. Admin → Industry Partnerships → Mentor affiliation review queue, independently checks and approves. Capacity becomes 6 offered, 0 reserved.
6. Admin → Mentorship Administration, select a cycle, create a cohort by choosing "DEMO AI Industry Partner / DEMO Mentor" from Mentor and sponsorship, with capacity 5. Remaining capacity should be 1; another 2-seat sponsored cohort should fail. Choosing the independent mentor option does not reserve company capacity.
7. Eligible engineering student applies, admin accepts and assigns to the sponsored cohort. Activate the cycle. Student and mentor see a historical sponsor label. Student submits a private question. Company owner/representative should never see student identities, private questions, answers, reviews, or profile information in their Company Dashboard.
8. Mentor answers normally. Admin suspends partnership. It disappears from public directory and new sponsored cohorts/assignments are blocked, but existing assigned mentor and student can continue their existing conversations. Admin can allow reapplication and owner submits fresh profile/evidence. Independent cohorts continue as normal.
9. Complete the cycle, verify sponsored capacity reservations are released, and try the consent withdrawal / representative revocation flows. Test nontechnical student Peer Knowledge and previous Phase 3 independent cohort workflow.
10. Run `python tests/industry_integration.py` with disposable test variables from README. It creates labeled fictional accounts, tests scopes, concurrent capacity reservations across cycles, mentor consent, company review, suspension continuity and question privacy. Do not run it on production.
